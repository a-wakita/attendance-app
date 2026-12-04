<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceApplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $otherStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'name' => '管理者',
            'role' => 'admin',
        ]);

        $this->staff = User::factory()->create([
            'name' => '山田太郎',
            'role' => 'user',
        ]);

        $this->otherStaff = User::factory()->create([
            'name' => '田中花子',
            'role' => 'user',
        ]);

        $this->actingAs($this->admin);
    }

    // 修正申請のテストデータを作成
    private function createCorrectionApplication(
        User $user,
        string $date,
        string $status = 'pending'
    ): AttendanceCorrectionRequest {
        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '修正前の備考',
        ]);

        $attendance->breakTimes()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $application = AttendanceCorrectionRequest::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'requested_clock_in' => '08:30:00',
            'requested_clock_out' => '18:30:00',
            'comment' => '打刻時間の修正',
            'status' => $status,
            'approved_by' => $status === 'approved'
                ? $this->admin->id : null,
            'approved_at' => $status === 'approved'
                ? now() : null,
        ]);

        $application->correctionBreaks()->create([
            'break_start' => '12:30:00',
            'break_end' => '13:00:00',
        ]);

        return $application;
    }

    // 1. 全ユーザーの承認待ち申請が表示される
    public function test_all_pending_applications_are_displayed(): void
    {
        $first = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-06'
        );

        $second = $this->createCorrectionApplication(
            $this->otherStaff,
            '2026-11-07'
        );

        $approved = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-08',
            'approved'
        );

        $response = $this->get(
            '/stamp_correction_request/list'
        );

        $response->assertOk();
        $response->assertViewIs(
            'admin.admin-application-list'
        );

        $response->assertSee('承認待ち');
        $response->assertSee('山田太郎');
        $response->assertSee('田中花子');
        $response->assertSee('2026/11/06');
        $response->assertSee('2026/11/07');

        $applications = $response->viewData('applications');

        $pending = $applications->where(
            'approval_status',
            '承認待ち'
        );

        $this->assertCount(2, $pending);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $pending->pluck('id')->all()
        );

        $this->assertFalse(
            $pending->contains('id', $approved->id)
        );
    }

    // 2. 全ユーザーの承認済み申請が表示される
    public function test_all_approved_applications_are_displayed(): void
    {
        $first = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-06',
            'approved'
        );

        $second = $this->createCorrectionApplication(
            $this->otherStaff,
            '2026-11-07',
            'approved'
        );

        $pending = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-08'
        );

        $response = $this->get(
            '/stamp_correction_request/list'
        );

        $response->assertOk();
        $response->assertSee('承認済み');
        $response->assertSee('山田太郎');
        $response->assertSee('田中花子');
        $response->assertSee('2026/11/06');
        $response->assertSee('2026/11/07');

        $applications = $response->viewData('applications');

        $approved = $applications->where(
            'approval_status',
            '承認済み'
        );

        $this->assertCount(2, $approved);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $approved->pluck('id')->all()
        );

        $this->assertFalse(
            $approved->contains('id', $pending->id)
        );
    }

    // 3. 修正申請の詳細内容が正しく表示される
    public function test_application_detail_is_displayed_correctly(): void
    {
        $application = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-06'
        );

        $url = '/stamp_correction_request/approve/'
            . $application->id;

        // 申請一覧に詳細リンクが存在する
        $this->get('/stamp_correction_request/list')
            ->assertOk()
            ->assertSee(url($url));

        // 申請詳細画面
        $response = $this->get($url);

        $response->assertOk();

        $response->assertViewIs(
            'admin.admin-application-detail'
        );

        $response->assertSee('山田太郎');
        $response->assertSee('2026年');
        $response->assertSee('11月6日');
        $response->assertSee('08:30');
        $response->assertSee('18:30');
        $response->assertSee('12:30');
        $response->assertSee('13:00');
        $response->assertSee('打刻時間の修正');
        $response->assertSee('承認');

        $this->assertEquals(
            '承認待ち',
            $response->viewData('application')->approval_status
        );
    }

    // 4. 承認処理と勤怠情報の更新
    public function test_application_can_be_approved(): void
    {
        $application = $this->createCorrectionApplication(
            $this->staff,
            '2026-11-06'
        );

        $attendanceId = $application->attendance_record_id;

        $url = '/stamp_correction_request/approve/'
            . $application->id;

        // 管理者が承認する
        $response = $this->post($url);

        $response->assertRedirect($url);

        // 修正申請が承認済みになっている
        $this->assertDatabaseHas(
            'attendance_correction_requests',
            [
                'id' => $application->id,
                'status' => 'approved',
                'approved_by' => $this->admin->id,
            ]
        );

        $this->assertNotNull(
            $application->fresh()->approved_at
        );

        // 実際の勤怠情報が更新されている
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceId,
            'clock_in' => '08:30:00',
            'clock_out' => '18:30:00',
            'comment' => '打刻時間の修正',
        ]);

        // 修正後の休憩時間
        $this->assertDatabaseHas('break_times', [
            'attendance_record_id' => $attendanceId,
            'break_start' => '12:30:00',
            'break_end' => '13:00:00',
        ]);

        // 修正前の休憩時間が残っていない
        $this->assertDatabaseMissing('break_times', [
            'attendance_record_id' => $attendanceId,
            'break_start' => '12:00:00',
        ]);

        // 承認画面が承認済みに変わる
        $this->get($url)
            ->assertOk()
            ->assertSee('承認済み');

        // 管理者の申請一覧で承認済みになる
        $response = $this->get(
            '/stamp_correction_request/list'
        );

        $response->assertOk();

        $applications = $response->viewData('applications');

        $this->assertEquals(
            '承認済み',
            $applications->firstWhere(
                'id',
                $application->id
            )->approval_status
        );

        // 一般ユーザーに切り替える
        $this->actingAs($this->staff);

        // 一般ユーザーの勤怠詳細に反映される
        $this->get('/attendance/' . $attendanceId)
            ->assertOk()
            ->assertSee('08:30')
            ->assertSee('18:30')
            ->assertSee('12:30')
            ->assertSee('13:00')
            ->assertSee('打刻時間の修正');

        // 一般ユーザーの申請一覧でも承認済みになる
        $response = $this->get(
            '/stamp_correction_request/list'
        );

        $response->assertOk();
        $response->assertViewIs(
            'user.user-application-list'
        );

        $applications = collect(
            $response->viewData('formattedApplications')
        );

        $this->assertEquals(
            '承認済み',
            $applications->firstWhere(
                'id',
                $application->id
            )['approval_status']
        );
    }
}
