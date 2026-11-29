<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_applications_are_displayed(): void
    {
        $user = User::factory()->create();

        $applicationIds = [];

        foreach (['2026-11-02', '2026-11-04', '2026-11-05'] as $date) {
            $attendance = AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => $date,
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);

            $application = AttendanceCorrectionRequest::create([
                'attendance_record_id' => $attendance->id,
                'user_id' => $user->id,
                'requested_clock_in' => '08:30:00',
                'requested_clock_out' => '18:00:00',
                'comment' => '出勤時間の修正',
                'status' => 'pending',
            ]);

            $applicationIds[] = $application->id;
        }

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($applicationIds) {
                $pendingApplications = $applications
                    ->where('approval_status', '承認待ち');

                return $pendingApplications->count() === 3
                    && $pendingApplications->pluck('id')->sort()->values()->all()
                        === collect($applicationIds)->sort()->values()->all();
            }
        );

        $response->assertSee('出勤時間の修正');
    }
    //承認済みの複数件テストへの拡充
    public function test_approved_applications_are_displayed(): void
    {
        $user = User::factory()->create();

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $applicationIds = [];

        foreach (['2026-11-02', '2026-11-04', '2026-11-05'] as $date) {
            $attendance = AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => $date,
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);

            $application = AttendanceCorrectionRequest::create([
                'attendance_record_id' => $attendance->id,
                'user_id' => $user->id,
                'requested_clock_in' => '08:30:00',
                'requested_clock_out' => '18:00:00',
                'comment' => '承認済みの修正申請',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            $applicationIds[] = $application->id;
        }

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($applicationIds) {
                $approvedApplications = $applications
                    ->where('approval_status', '承認済み');

                return $approvedApplications->count() === 3
                    && $approvedApplications->pluck('id')->sort()->values()->all()
                        === collect($applicationIds)->sort()->values()->all();
            }
        );

        $response->assertSee('承認済みの修正申請');
    }
    //詳細画面への遷移テスト
    public function test_user_can_navigate_to_attendance_detail(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'requested_clock_in' => '08:30:00',
            'requested_clock_out' => '18:00:00',
            'comment' => '出勤時間の修正',
            'status' => 'pending',
        ]);

        $detailUrl = url('/application/' . $application->id);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);

        $response->assertSee('href="' . $detailUrl . '"', false);

        $response = $this->get($detailUrl);

        $response->assertRedirect(
            route('attendance.show', $attendance->id)
        );

        $response = $this->get(
            route('attendance.show', $attendance->id)
        );

        $response->assertStatus(200);
        $response->assertViewIs('user.user-detail');
    }

    //他人の申請が一覧に表示されないことのテスト
    public function test_other_users_applications_are_not_displayed(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $otherAttendance = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'requested_clock_in' => '08:30:00',
            'requested_clock_out' => '18:00:00',
            'comment' => '自分の修正申請',
            'status' => 'pending',
        ]);

        $otherApplication = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $otherAttendance->id,
            'user_id' => $otherUser->id,
            'requested_clock_in' => '08:00:00',
            'requested_clock_out' => '18:00:00',
            'comment' => '他人の修正申請',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($application, $otherApplication) {
                return $applications->contains('id', $application->id)
                    && !$applications->contains('id', $otherApplication->id);
            }
        );

        $response->assertSee('自分の修正申請');
        $response->assertDontSee('他人の修正申請');
    }
    //他人の申請詳細へのアクセス制限テスト
    public function test_user_cannot_access_other_users_application(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $otherUser->id,
            'requested_clock_in' => '08:30:00',
            'requested_clock_out' => '18:00:00',
            'comment' => '他人の修正申請',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get('/application/' . $application->id);

        $response->assertForbidden();
    }
    //承認待ちの詳細画面の修正制限テスト
    public function test_pending_application_cannot_be_edited(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'requested_clock_in' => '08:30:00',
            'requested_clock_out' => '18:00:00',
            'comment' => '出勤時間の修正',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get('/application/' . $application->id);

        $response->assertRedirect(
            route('attendance.show', $attendance->id)
        );

        $response = $this->get(
            route('attendance.show', $attendance->id)
        );

        $response->assertStatus(200);
        $response->assertSee('承認待ちのため修正できません');

        $response = $this->post(
            route('attendance.correction.store', $attendance->id),
            [
                'new_clock_in' => '08:00',
                'new_clock_out' => '18:00',
                'comment' => '再修正申請',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseCount(
            'attendance_correction_requests', 1
        );
    }
    //複数件の申請表示テストへの拡充

}