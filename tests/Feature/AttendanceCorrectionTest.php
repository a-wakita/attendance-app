<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;
//出勤時間が退勤時間より後になっている
    public function test_invalid_clock_times_are_rejected(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->from('/attendance/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '19:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '打刻時間の修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);
        $response->assertSessionHasErrors([
            'new_clock_in' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    //休憩開始時間が退勤時間より後になっている
    public function test_invalid_break_start_is_rejected(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->from('/attendance/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['19:00'],
                'new_break_out' => ['20:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);
        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    //休憩終了時間が退勤時間よりと後になっている
    public function test_invalid_break_end_is_rejected(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->from('/attendance/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['19:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);
        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    //備考欄が未入力のとき
    public function test_empty_comment_is_rejected(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->from('/attendance/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);
        $response->assertSessionHasErrors([
            'comment' => '備考を記入してください',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    //正常な修正申請の保存
    public function test_valid_correction_request_is_saved(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($user)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '08:30',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '出勤時間打刻間違いの為',
            ]);

        $response->assertRedirect('/stamp_correction_request/list');


        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_correction_requests', [
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'requested_clock_in' => '08:30',
            'requested_clock_out' => '18:00',
            'comment' => '出勤時間打刻間違いの為',
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $application = $attendance->correctionRequests()->firstOrFail();

        $this->assertDatabaseHas('attendance_correction_breaks', [
            'attendance_correction_request_id' => $application->id,
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->assertDatabaseHas('break_times', [
            'attendance_record_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $detailResponse = $this->get('/attendance/' . $attendance->id);

        $detailResponse->assertStatus(200);

        $detailResponse->assertSee('承認待ちのため修正できません');
                // 管理者ユーザーを作成
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // 管理者に切り替える
        $this->actingAs($admin);

        // 管理者の申請一覧を表示
        $adminResponse = $this->get('/stamp_correction_request/list');

        $adminResponse->assertStatus(200);
        $adminResponse->assertViewIs('admin.admin-application-list');
        $adminResponse->assertSee($user->name);
        $adminResponse->assertSee('出勤時間打刻間違いの為');

        $adminResponse->assertViewHas('applications', function ($applications) use ($application) {
            return $applications
                ->where('approval_status', '承認待ち')
                ->contains('id', $application->id);
        });
    }
}