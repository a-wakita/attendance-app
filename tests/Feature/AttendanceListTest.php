<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_own_attendance_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $otherAttendance = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '08:00:00',
            'clock_out' => '17:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/list');

        $response->assertStatus(200);

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($attendance, $otherAttendance) {
                return $records->contains('id', $attendance->id)
                    && !$records->contains('id', $otherAttendance->id);
            }
        );
    }

    public function test_current_month_attendance_is_displayed(): void
    {
        $user = User::factory()->create();

        $currentAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $previousAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->subMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/list');

        $response->assertStatus(200);

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === now()->format('Y-m');
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($currentAttendance, $previousAttendance) {
                return $records->contains('id', $currentAttendance->id)
                    && !$records->contains('id', $previousAttendance->id);
            }
        );
    }

    public function test_previous_month_attendance_is_displayed(): void
    {
        $user = User::factory()->create();

        $currentAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $previousAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->subMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $previousMonth = now()->startOfMonth()->subMonth()->format('Y-m');

        $response = $this->actingAs($user)
            ->get('/attendance/list?date=' . $previousMonth);

        $response->assertStatus(200);

        $response->assertViewHas('date', function ($date) use ($previousMonth) {
            return $date->format('Y-m') === $previousMonth;
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($currentAttendance, $previousAttendance) {
                return $records->contains('id', $previousAttendance->id)
                    && !$records->contains('id', $currentAttendance->id);
            }
        );
    }  
    //翌月
     public function test_next_month_attendance_is_displayed(): void
    {
        $user = User::factory()->create();

        $currentAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $nextAttendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->addMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $nextMonth = now()->startOfMonth()->addMonth()->format('Y-m');

        $response = $this->actingAs($user)
            ->get('/attendance/list?date=' . $nextMonth);

        $response->assertStatus(200);

        $response->assertViewHas('date', function ($date) use ($nextMonth) {
            return $date->format('Y-m') === $nextMonth;
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($currentAttendance, $nextAttendance) {
                return $records->contains('id', $nextAttendance->id)
                    && !$records->contains('id', $currentAttendance->id);
            }
        );
    }
    //勤怠詳細へ遷移
    public function test_user_can_navigate_to_attendance_detail(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $detailUrl = url('/attendance/' . $attendance->id);

        $response = $this->actingAs($user)
            ->get('/attendance/list');

        $response->assertStatus(200);

        $response->assertSee('href="' . $detailUrl . '"', false);

        $detailResponse = $this->get($detailUrl);

        $detailResponse->assertStatus(200);

        $detailResponse->assertViewIs('user.user-detail');

        $detailResponse->assertViewHas('data', function ($data) use ($attendance) {
            return $data['id'] === $attendance->id;
        });
    }
}