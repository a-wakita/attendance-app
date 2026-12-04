<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Http\Requests\User\StoreAttendanceCorrectionRequest;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceDetailController extends Controller
{
    public function show(AttendanceRecord $attendanceRecord)
    {
        // 管理者権限の確認
        abort_unless(auth()->user()->role === 'admin', 403);

        // 勤怠情報と関連データを取得
        $attendanceRecord->load(['user', 'breakTimes']);

        // 修正対象のユーザー
        $user = $attendanceRecord->user;

        // Bladeに渡す勤怠情報
        $attendanceRecord = [
            'id' => $attendanceRecord->id,
            'year' => Carbon::parse($attendanceRecord->date)->format('Y年'),
            'date' => Carbon::parse($attendanceRecord->date)->format('n月j日'),
            'clock_in' => $attendanceRecord->clock_in
                ? Carbon::parse($attendanceRecord->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendanceRecord->clock_out
                ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
                : '',
            'breaks' => $attendanceRecord->breakTimes->map(function ($break) {
                return [
                    'break_in' => $break->break_start
                        ? Carbon::parse($break->break_start)->format('H:i')
                        : '',
                    'break_out' => $break->break_end
                        ? Carbon::parse($break->break_end)->format('H:i')
                        : '',
                ];
            })->toArray(),
            'comment' => $attendanceRecord->comment ?? '',
        ];

        return view('admin.admin-detail', compact('user', 'attendanceRecord'));
    }

    // 管理者による勤怠情報の直接修正
    public function update(
        StoreAttendanceCorrectionRequest $request,
        AttendanceRecord $attendanceRecord
    ) {
        // 管理者権限の確認
        abort_unless(auth()->user()->role === 'admin', 403);

        // バリデーション済みのデータを取得
        $validated = $request->validated();

        DB::transaction(function () use ($attendanceRecord, $validated) {

            // 更新対象の勤怠記録をロック
            $attendanceRecord = AttendanceRecord::whereKey($attendanceRecord->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 勤怠情報を直接更新
            $attendanceRecord->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
            ]);

            // 既存の休憩情報を削除
            $attendanceRecord->breakTimes()->delete();

            // 修正後の休憩情報を登録
            foreach ($validated['new_break_in'] ?? [] as $index => $breakIn) {
                $breakOut = $validated['new_break_out'][$index] ?? null;

                if ($breakIn === null || $breakOut === null) {
                    continue;
                }

                $attendanceRecord->breakTimes()->create([
                    'break_start' => $breakIn,
                    'break_end' => $breakOut,
                ]);
            }
        });

        return redirect()->route('admin.attendance.show', [
            'attendanceRecord' => $attendanceRecord->id,
        ]);
    }
}