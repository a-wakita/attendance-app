<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private AttendanceRecord $attendance;

    protected function setUp(): void
    {
        parent::setUp();

        // 管理者ユーザーを作成
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // 一般ユーザーを作成
        $this->user = User::factory()->create([
            'name' => '山田太郎',
            'role' => 'user',
        ]);

        // テスト用の勤怠情報を作成
        $this->attendance = AttendanceRecord::create([
            'user_id' => $this->user->id,
            'date' => '2026-11-06',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => '修正前の備考',
        ]);

        // テスト用の休憩情報を作成
        $this->attendance->breakTimes()->create([
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);
    }

    // 正常な修正データ
    private function validData(): array
    {
        return [
            'new_clock_in' => '08:30',
            'new_clock_out' => '18:30',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '管理者による修正テスト',
        ];
    }

    // 1. 勤怠詳細が正しく表示される
    public function test_admin_can_view_attendance_detail(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/attendance/' . $this->attendance->id);

        $response->assertOk()
            ->assertViewIs('admin.admin-detail')
            ->assertSee('山田太郎')
            ->assertSee('2026年')
            ->assertSee('11月6日')
            ->assertSee('09:00')
            ->assertSee('18:00')
            ->assertSee('12:00')
            ->assertSee('13:00')
            ->assertSee('修正前の備考');
    }

    // 2. 出勤時間が退勤時間より後の場合
    public function test_clock_in_after_clock_out(): void
    {
        $data = $this->validData();
        $data['new_clock_in'] = '19:00';

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasErrors([
                'new_clock_in' =>
                    '出勤時間もしくは退勤時間が不適切な値です',
            ]);
    }

    // 3. 休憩開始時間が退勤時間より後の場合
    public function test_break_start_after_clock_out(): void
    {
        $data = $this->validData();
        $data['new_break_in'] = ['19:00'];
        $data['new_break_out'] = ['19:30'];

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasErrors([
                'new_break_in.0' =>
                    '休憩時間が不適切な値です',
            ]);
    }

    // 4. 休憩終了時間が退勤時間より後の場合
    public function test_break_end_after_clock_out(): void
    {
        $data = $this->validData();
        $data['new_break_out'] = ['19:00'];

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasErrors([
                'new_break_out.0' =>
                    '休憩時間もしくは退勤時間が不適切な値です',
            ]);
    }

    // 5. 備考が未入力の場合
    public function test_comment_is_required(): void
    {
        $data = $this->validData();
        $data['comment'] = '';

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasErrors([
                'comment' => '備考を記入してください',
            ]);
    }

    // 6. 休憩開始時間が出勤時間より前の場合
    public function test_break_start_before_clock_in(): void
    {
        $data = $this->validData();
        $data['new_break_in'] = ['08:00'];

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasErrors([
                'new_break_in.0' =>
                    '休憩時間が不適切な値です',
            ]);
    }

    // 7. 管理者が勤怠情報を直接修正できる
    public function test_admin_can_update_attendance(): void
    {
        $data = $this->validData();
        $data['new_break_in'] = ['12:30', '15:00'];
        $data['new_break_out'] = ['13:00', '15:15'];

        $response = $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(
                route('admin.attendance.show', $this->attendance->id)
            );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $this->attendance->id,
            'clock_in' => '08:30',
            'clock_out' => '18:30',
            'comment' => '管理者による修正テスト',
        ]);

        $this->assertDatabaseHas('break_times', [
            'attendance_record_id' => $this->attendance->id,
            'break_start' => '12:30',
            'break_end' => '13:00',
        ]);

        $this->assertDatabaseHas('break_times', [
            'attendance_record_id' => $this->attendance->id,
            'break_start' => '15:00',
            'break_end' => '15:15',
        ]);

        $this->assertDatabaseMissing('break_times', [
            'attendance_record_id' => $this->attendance->id,
            'break_start' => '12:00',
        ]);

        $this->assertEquals(
            2,
            $this->attendance->breakTimes()->count()
        );

        $this->assertDatabaseCount(
            'attendance_correction_requests',
            0
        );
    }

    // 8. 修正内容が一般ユーザー側にも反映される
    public function test_updated_attendance_is_visible_to_user(): void
    {
        $data = $this->validData();
        $data['new_break_in'] = ['12:30'];

        $this->actingAs($this->admin)
            ->post('/attendance/' . $this->attendance->id, $data)
            ->assertSessionHasNoErrors();

        $response = $this->actingAs($this->user)
            ->get('/attendance/' . $this->attendance->id);

        $response->assertOk()
            ->assertViewIs('user.user-detail')
            ->assertSee('08:30')
            ->assertSee('18:30')
            ->assertSee('12:30')
            ->assertSee('13:00')
            ->assertSee('管理者による修正テスト');
    }

    // 9. 一般ユーザーは管理者用詳細画面にアクセスできない
    public function test_user_cannot_access_admin_detail(): void
    {
        $this->actingAs($this->user)
            ->get('/admin/attendance/' . $this->attendance->id)
            ->assertForbidden();
    }

    // 10. 一般ユーザーは勤怠を直接修正できない
    public function test_user_cannot_directly_update_attendance(): void
    {
        $this->actingAs($this->user)
            ->post(
                '/admin/attendance/' . $this->attendance->id,
                $this->validData()
            )
            ->assertForbidden();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $this->attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => '修正前の備考',
        ]);
    }
}