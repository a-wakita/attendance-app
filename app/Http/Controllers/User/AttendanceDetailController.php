<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
//use Illuminate\Http\Request;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use App\Http\Requests\User\StoreAttendanceCorrectionRequest;
use Illuminate\Support\Facades\DB;

class AttendanceDetailController extends Controller
{
    public function show(AttendanceRecord $attendanceRecord)
    {
        // ここに勤怠詳細の取得・表示処理を書く
        $user = auth()->user();

            //本人のだけ表示。ほかの人の勤怠は見れません

            abort_unless($attendanceRecord->user_id === $user->id, 403);

            //休憩データを取得します

            $attendanceRecord->load('breakTimes');
//承認待ちの修正申請を取得
            $application = $attendanceRecord->correctionRequests()
                ->where('status', 'pending')
                ->with('correctionBreaks')
                ->first();
            
                //承認待ちの場合は申請内容を使用

            if ($application) {
                $clockIn = $application->requested_clock_in;
                $clockOut = $application->requested_clock_out;
                $breaks = $application->correctionBreaks;
                $comment = $application->comment;

            } else {
                $clockIn =$attendanceRecord->clock_in;
                $clockOut = $attendanceRecord->clock_out;
                $breaks = $attendanceRecord->breakTimes;
                $comment = $attendanceRecord->comment;

            }
//Bladeに渡すデータを作成

            $data = [
                'id' => $attendanceRecord->id,
                'year' => Carbon::parse($attendanceRecord->date)->format('Y年'),
                'date' => Carbon::parse($attendanceRecord->date)->format('n月j日'),
                'clock_in' => $clockIn
                    ? Carbon::parse($clockIn)->format('H:i')
                    : '',
                'clock_out' => $clockOut
                    ? Carbon::parse($clockOut)->format('H:i')
                    : '',
                'breaks' => $breaks->map(function ($break) {
                    return [
                        'break_in' => $break->break_start
                            ? Carbon::parse($break->break_start)->format('H:i')
                            : '',
                        'break_out' => $break->break_end
                            ? Carbon::parse($break->break_end)->format('H:i')
                            : '',

                    ];

                })->toArray(),
                'comment' => $comment ?? '',
                //仮置き　修正申請テーブルと連携
//                'application' => null, これを書き換える
                'application' => $application,
            ];

            return view('user.user-detail', compact('user', 'data'));
        }
    public function store(
        StoreAttendanceCorrectionRequest $request,
        AttendanceRecord $attendanceRecord
    ) {
        $user = auth()->user();

        // 本人以外の修正申請を禁止
        abort_unless($attendanceRecord->user_id === $user->id, 403);

        // バリデーション済みのデータを取得
        $validated = $request->validated();

        DB::transaction(function () use ($attendanceRecord, $user, $validated) {

            // 同時申請を防ぐために勤怠記録をロック
            $attendanceRecord = AttendanceRecord::whereKey($attendanceRecord->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 承認待ちの申請がある場合は修正不可
            abort_if(
                $attendanceRecord->correctionRequests()
                    ->where('status', 'pending')
                    ->exists(),
                403,
                '承認待ちのため修正できません'
            );

            // 修正申請を保存
            $application = $attendanceRecord->correctionRequests()->create([
                'user_id' => $user->id,
                'requested_clock_in' => $validated['new_clock_in'],
                'requested_clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
                'status' => 'pending',
            ]);

            // 休憩の修正内容を保存
            foreach ($validated['new_break_in'] ?? [] as $index => $breakIn) {
                $breakOut = $validated['new_break_out'][$index] ?? null;

                if ($breakIn === null || $breakOut === null) {
                    continue;
                }

                $application->correctionBreaks()->create([
                    'break_start' => $breakIn,
                    'break_end' => $breakOut,
                ]);
            }
        });

        return redirect()->route('attendance.show', $attendanceRecord->id);
    }    
    }



    