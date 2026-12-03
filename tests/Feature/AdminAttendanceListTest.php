<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    // 当日の勤怠情報の表示
    public function test_admin_can_view_daily_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'name' => '山田太郎',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    // 初期表示の日付確認
    public function test_current_date_is_displayed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertStatus(200);
        $response->assertSee(today()->format('Y/m/d'));
    }

    // 前日の勤怠情報の表示
public function test_previous_day_attendance_is_displayed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'name' => '山田太郎',
            'role' => 'user',
        ]);

        $previousDay = today()->subDay();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $previousDay->toDateString(),
            'clock_in' => '08:30:00',
            'clock_out' => '17:30:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=' . $previousDay->toDateString());

        $response->assertStatus(200);
        $response->assertSee($previousDay->format('Y/m/d'));
        $response->assertSee('山田太郎');
        $response->assertSee('08:30');
        $response->assertSee('17:30');
    }

    // 翌日の勤怠情報の表示
public function test_next_day_attendance_is_displayed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'name' => '山田太郎',
            'role' => 'user',
        ]);

        $nextDay = today()->addDay();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $nextDay->toDateString(),
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=' . $nextDay->toDateString());

        $response->assertStatus(200);
        $response->assertSee($nextDay->format('Y/m/d'));
        $response->assertSee('山田太郎');
        $response->assertSee('09:30');
        $response->assertSee('18:30');
    }

    // 複数ユーザーの勤怠情報の表示
public function test_admin_can_view_multiple_users_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $firstUser = User::factory()->create([
            'role' => 'user',
            'name' => '山田太郎',
        ]);

        $secondUser = User::factory()->create([
            'role' => 'user',
            'name' => '田中花子',
        ]);

        AttendanceRecord::create([
            'user_id' => $firstUser->id,
            'date' => today()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $secondUser->id,
            'date' => today()->toDateString(),
            'clock_in' => '08:30:00',
            'clock_out' => '17:30:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('田中花子');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('08:30');
        $response->assertSee('17:30');
    }

    // 休憩時間と実勤務時間の計算
public function test_attendance_total_times_are_calculated_correctly(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'name' => '山田太郎',
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '15:00:00',
            'break_end' => '15:15:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertStatus(200);

        $response->assertViewHas('attendanceRecords', function ($records) {
            $record = $records->first();

            return $record
                && $record->total_break_time === '01:15:00'
                && $record->total_time === '07:45:00';
        });

        $response->assertSee('1:15');
        $response->assertSee('7:45');
    }

    // 未打刻項目の確認
public function test_unrecorded_attendance_times_are_empty(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'name' => '山田太郎',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('09:00');

        $response->assertViewHas('attendanceRecords', function ($records) {
            $record = $records->first();

            return $record
                && $record->clock_out === null
                && $record->total_break_time === null
                && $record->total_time === null;
        });
    }

    // 一般ユーザーは管理者用勤怠一覧にアクセスできない
public function test_general_user_cannot_access_admin_attendance_list(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin/attendance/list');

        $response->assertStatus(403);
    }

    // 未ログイン時は管理者ログイン画面へ遷移
public function test_guest_is_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertRedirect('/admin/login');
    }
}
