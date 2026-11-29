<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_detail_displays_user_name(): void
    {
        $user = User::factory()->create([
            'name' => '山田太郎',
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/' . $attendance->id);

        $response->assertStatus(200);

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->id === $user->id
                && $viewUser->name === $user->name;
        });

        $response->assertSee($user->name);
    }
    //日付が選択した勤怠の日付と一致します。
    public function test_attendance_detail_displays_correct_date(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/' . $attendance->id);

        $response->assertStatus(200);

        $response->assertViewHas('data', function ($data) {
            return $data['year'] === '2026年'
                && $data['date'] === '11月2日';
        });

        $response->assertSee('2026年');
        $response->assertSee('11月2日');
    }
    //出勤・退勤時間が打刻情報と一致します
    public function test_attendance_detail_displays_correct_clock_times(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/' . $attendance->id);

        $response->assertStatus(200);

        $response->assertViewHas('data', function ($data) {
            return $data['clock_in'] === '09:00'
                && $data['clock_out'] === '18:00';
        });

        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }
    //休憩時間情報が打刻情報と一致します
    public function test_attendance_detail_displays_correct_break_times(): void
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

        $attendance->breakTimes()->create([
            'break_start' => '15:00:00',
            'break_end' => '15:15:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/' . $attendance->id);

        $response->assertStatus(200);

        $response->assertViewHas('data', function ($data) {
            return count($data['breaks']) === 2
                && $data['breaks'][0]['break_in'] === '12:00'
                && $data['breaks'][0]['break_out'] === '13:00'
                && $data['breaks'][1]['break_in'] === '15:00'
                && $data['breaks'][1]['break_out'] === '15:15';
        });

        $response->assertSee('12:00');
        $response->assertSee('13:00');
        $response->assertSee('15:00');
        $response->assertSee('15:15');
    }
}