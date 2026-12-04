<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $otherStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // 管理者
        $this->admin = User::factory()->create([
            'name' => '管理者',
            'role' => 'admin',
        ]);

        // 一般ユーザー
        $this->staff = User::factory()->create([
            'name' => '山田太郎',
            'email' => 'yamada@example.com',
            'role' => 'user',
        ]);

        $this->otherStaff = User::factory()->create([
            'name' => '田中花子',
            'email' => 'tanaka@example.com',
            'role' => 'user',
        ]);

        $this->actingAs($this->admin);
    }

    // 勤怠テストデータを作成する
    private function createAttendance(
        User $user,
        string $date
    ): AttendanceRecord {
        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        return $attendance;
    }

    // 1. 全一般ユーザーの氏名・メールアドレスが表示される
    public function test_staff_list_displays_all_general_users(): void
    {
        $response = $this->get('/admin/staff/list');

        $response->assertOk();
        $response->assertSee($this->staff->name);
        $response->assertSee($this->staff->email);
        $response->assertSee($this->otherStaff->name);
        $response->assertSee($this->otherStaff->email);
        $response->assertDontSee($this->admin->email);
    }

    // 2. 選択したユーザーの勤怠情報が正しく表示される
    public function test_staff_attendance_is_displayed_correctly(): void
    {
        $attendance = $this->createAttendance(
            $this->staff,
            '2026-11-06'
        );

        $otherAttendance = $this->createAttendance(
            $this->otherStaff,
            '2026-11-07'
        );

        $response = $this->get(
            '/admin/attendance/staff/'
            . $this->staff->id
            . '?date=2026-11'
        );

        $response->assertOk();
        $response->assertSee('山田太郎');
        $response->assertSee('11/06');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('1:00');
        $response->assertSee('8:00');

        $records = $response->viewData(
            'formattedAttendanceRecords'
        );

        $this->assertCount(1, $records);
        $this->assertEquals(
            $attendance->id,
            $records->first()['id']
        );
        $this->assertNotEquals(
            $otherAttendance->id,
            $records->first()['id']
        );
        $this->assertEquals(
            '01:00:00',
            $records->first()['total_break_time']
        );
        $this->assertEquals(
            '08:00:00',
            $records->first()['total_time']
        );
    }

    // 3. 前月の勤怠情報が表示される
    public function test_previous_month_attendance_is_displayed(): void
    {
        $this->createAttendance($this->staff, '2026-10-15');
        $this->createAttendance($this->staff, '2026-11-06');

        $url = '/admin/attendance/staff/' . $this->staff->id;

        $response = $this->get($url . '?date=2026-11');

        $response->assertOk();
        $response->assertSee('?date=2026-10');

        $response = $this->get($url . '?date=2026-10');

        $response->assertOk();
        $response->assertSee('2026/10');
        $response->assertSee('10/15');
        $response->assertDontSee('11/06');
    }

    // 4. 翌月の勤怠情報が表示される
    public function test_next_month_attendance_is_displayed(): void
    {
        $this->createAttendance($this->staff, '2026-11-06');
        $this->createAttendance($this->staff, '2026-12-15');

        $url = '/admin/attendance/staff/' . $this->staff->id;

        $response = $this->get($url . '?date=2026-11');

        $response->assertOk();
        $response->assertSee('?date=2026-12');

        $response = $this->get($url . '?date=2026-12');

        $response->assertOk();
        $response->assertSee('2026/12');
        $response->assertSee('12/15');
        $response->assertDontSee('11/06');
    }

    // 5. 詳細ボタンから勤怠詳細画面に遷移する
    public function test_staff_attendance_detail_link(): void
    {
        $attendance = $this->createAttendance(
            $this->staff,
            '2026-11-06'
        );

        $response = $this->get(
            '/admin/attendance/staff/'
            . $this->staff->id
            . '?date=2026-11'
        );

        $response->assertOk();
        $response->assertSee(
            url('/attendance/' . $attendance->id)
        );

        $response = $this->get(
            '/attendance/' . $attendance->id
        );

        $response->assertRedirect(
            '/admin/attendance/' . $attendance->id
        );

        $response = $this->get(
            '/admin/attendance/' . $attendance->id
        );

        $response->assertOk();
        $response->assertViewIs('admin.admin-detail');
        $response->assertSee('山田太郎');
        $response->assertSee('11月6日');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }
}