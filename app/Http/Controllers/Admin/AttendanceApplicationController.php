<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceApplicationController extends Controller
{
    // 管理者用修正申請一覧
    public function index()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $applications = AttendanceCorrectionRequest::with([
            'user',
            'attendanceRecord',
        ])
            ->whereIn('status', ['pending', 'approved'])
            ->orderByDesc('created_at')
            ->get();

        // Bladeが使用する項目名に合わせる
        foreach ($applications as $application) {
            $application->approval_status =
                $application->status === 'pending'
                    ? '承認待ち'
                    : '承認済み';

            $application->application_date =
                $application->created_at;

            $application->setRelation(
                'AttendanceRecord',
                $application->attendanceRecord
            );
        }

        return view(
            'admin.admin-application-list',
            compact('applications')
        );
    }

    // 管理者用修正申請詳細
    public function show(
        AttendanceCorrectionRequest $application
    ) {
        abort_unless(auth()->user()->role === 'admin', 403);

        $application->load([
            'user',
            'attendanceRecord',
            'correctionBreaks',
        ]);

        $user = $application->user;

        // Bladeが使用する項目名に合わせる
        $application->approval_status =
            $application->status === 'pending'
                ? '承認待ち'
                : '承認済み';

        $application->new_date = Carbon::parse(
            $application->attendanceRecord->date
        );

        $application->new_clock_in = Carbon::parse(
            $application->requested_clock_in
        )->format('H:i');

        $application->new_clock_out = Carbon::parse(
            $application->requested_clock_out
        )->format('H:i');

        // 申請された休憩時間をBlade用に変換
        $application->proposalBreaks =
            $application->correctionBreaks->map(
                function ($break) {
                    return (object) [
                        'break_in' => $break->break_start,
                        'break_out' => $break->break_end,
                    ];
                }
            );

        return view(
            'admin.admin-application-detail',
            compact('user', 'application')
        );
    }

    // 修正申請の承認
    public function approve(
        AttendanceCorrectionRequest $application
    ) {
        abort_unless(auth()->user()->role === 'admin', 403);

        DB::transaction(function () use ($application) {

            // 対象の勤怠データをロック
            $attendanceRecord = AttendanceRecord::whereKey(
                $application->attendance_record_id
            )->lockForUpdate()->firstOrFail();

            // 最新の申請情報を取得してロック
            $application = AttendanceCorrectionRequest::whereKey(
                $application->id
            )->lockForUpdate()->firstOrFail();

            // 二重承認を防止
            abort_unless(
                $application->status === 'pending',
                403,
                'すでに処理された申請です。'
            );

            // 出勤・退勤時間・備考を更新
            $attendanceRecord->update([
                'clock_in' => $application->requested_clock_in,
                'clock_out' => $application->requested_clock_out,
                'comment' => $application->comment,
            ]);

            // 修正前の休憩データを削除
            $attendanceRecord->breakTimes()->delete();

            // 申請された休憩データを登録
            foreach ($application->correctionBreaks as $break) {
                $attendanceRecord->breakTimes()->create([
                    'break_start' => $break->break_start,
                    'break_end' => $break->break_end,
                ]);
            }

            // 申請を承認済みに更新
            $application->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        });

        return redirect()->route(
            'admin.application.show',
            ['application' => $application->id]
        );
    }
}