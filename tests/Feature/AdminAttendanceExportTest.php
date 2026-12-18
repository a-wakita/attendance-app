<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $otherStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'user',
        ]);

        $this->otherStaff = User::factory()->create([
            'role' => 'user',
        ]);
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

    // 管理者がCSVをダウンロードできる
    public function test_admin_can_export_attendance(): void
    {
        $this->createAttendance($this->staff, '2026-11-06');

        $response = $this->actingAs($this->admin)
            ->post('/export', [
                'user_id' => $this->staff->id,
                'year_month' => '2026-11',
            ]);

        $response->assertOk();

        $response->assertDownload(
            'attendance_' . $this->staff->id . '_2026-11.csv'
        );
    }

    // 指定したスタッフ・年月の勤怠のみ正しく出力される
    public function test_csv_contains_correct_attendance(): void
    {
        $this->createAttendance($this->staff, '2026-11-06');
        $this->createAttendance($this->staff, '2026-10-15');
        $this->createAttendance($this->otherStaff, '2026-11-07');

        $response = $this->actingAs($this->admin)
            ->post('/export', [
                'user_id' => $this->staff->id,
                'year_month' => '2026-11',
            ]);

        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringStartsWith(
            "\xEF\xBB\xBF",
            $content
        );

        $this->assertStringContainsString(
            '日付,出勤,退勤,休憩,合計',
            $content
        );

        $this->assertStringContainsString(
            '11/06,09:00,18:00,01:00:00,08:00:00',
            $content
        );

        $this->assertStringNotContainsString(
            '10/15',
            $content
        );

        $this->assertStringNotContainsString(
            '11/07',
            $content
        );
    }

    // 一般ユーザーはCSV出力できない
    public function test_general_user_cannot_export(): void
    {
        $response = $this->actingAs($this->staff)
            ->post('/export', [
                'user_id' => $this->staff->id,
                'year_month' => '2026-11',
            ]);

        $response->assertForbidden();
    }

    // 不正な年月はバリデーションエラーになる
    public function test_invalid_month_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/export', [
                'user_id' => $this->staff->id,
                'year_month' => '2026-13',
            ]);

        $response->assertSessionHasErrors('year_month');
    }

    // 存在しないスタッフIDは拒否される
    public function test_invalid_staff_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/export', [
                'user_id' => 999999,
                'year_month' => '2026-11',
            ]);

        $response->assertSessionHasErrors('user_id');
    }

    // 管理者自身の勤怠は出力対象にできない
    public function test_admin_is_not_an_export_target(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/export', [
                'user_id' => $this->admin->id,
                'year_month' => '2026-11',
            ]);

        $response->assertSessionHasErrors('user_id');
    }
}