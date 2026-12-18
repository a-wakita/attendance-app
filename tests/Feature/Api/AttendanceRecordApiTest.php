<?php

namespace Tests\Feature\Api;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRecordApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠一覧を取得できる
     */
    public function test_can_get_attendance_records(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records'
        );

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'user_name',
                        'date',
                        'clock_in',
                        'clock_out',
                        'total_time',
                        'total_break_time',
                        'comment',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('data.0.user_id', $user->id)
            ->assertJsonPath('data.0.total_time', '09:00')
            ->assertJsonPath('meta.total', 1);
    }

    /**
     * 勤怠詳細を取得できる
     */
    public function test_can_get_attendance_record_detail(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->getJson(
            "/api/v1/attendance-records/{$attendance->id}"
        );

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'user' => [
                        'id',
                        'name',
                    ],
                    'date',
                    'clock_in',
                    'clock_out',
                    'breaks' => [
                        '*' => [
                            'id',
                            'break_in',
                            'break_out',
                        ],
                    ],
                    'applications',
                    'comment',
                ],
            ])
            ->assertJsonPath('data.id', $attendance->id)
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonCount(1, 'data.breaks')
            ->assertJsonPath(
                'data.breaks.0.break_in',
                '12:00:00'
            )
            ->assertJsonPath(
                'data.breaks.0.break_out',
                '13:00:00'
            )
            ->assertJsonCount(0, 'data.applications');
    }

    /**
     * 存在しない勤怠IDの場合は404を返す
     */
    public function test_returns_404_for_nonexistent_record(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records/999999'
        );

        $response->assertStatus(404)
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }
}