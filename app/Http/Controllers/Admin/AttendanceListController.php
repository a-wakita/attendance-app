<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;

class AttendanceListController extends Controller
{
    public function index(Request $request)
    {
        // 表示する日付を取得、指定がなければ当日
        $day = $request->query('date', now()->format('Y-m-d'));

        // 不正な日付が指定された場合は404
        if (!is_string($day) || !Carbon::canBeCreatedFromFormat($day, 'Y-m-d')) {
            abort(404);
        }

        $date = Carbon::createFromFormat('!Y-m-d', $day);

        if ($date->format('Y-m-d') !== $day) {
            abort(404);
        }

        // 前日
        $previousDay = $date->copy()->subDay()->format('Y-m-d');

        // 翌日
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        // 一般ユーザーの一覧を取得
        $users = User::where('role', 'user')
            ->orderBy('id')
            ->get();

                // 指定日の一般ユーザーの勤怠記録を取得
        $attendanceRecords = AttendanceRecord::whereDate('date', $date->toDateString())
            ->whereIn('user_id', $users->pluck('id'))
            ->with('breakTimes')
            ->get();

            // 指定日の一般ユーザーの勤怠記録を取得
        $attendanceRecords = AttendanceRecord::whereDate('date', $date->toDateString())
            ->whereIn('user_id', $users->pluck('id'))
            ->with('breakTimes')
            ->get();

                    // 休憩時間と実勤務時間を計算
        $attendanceRecords->each(function ($attendance) {

            $totalBreakSeconds = 0;

            foreach ($attendance->breakTimes as $break) {
                if ($break->break_start && $break->break_end) {
                    $totalBreakSeconds += Carbon::parse($break->break_start)
                        ->diffInSeconds(Carbon::parse($break->break_end));
                }
            }

            $totalWorkSeconds = null;

            if ($attendance->clock_in && $attendance->clock_out) {
                $totalWorkSeconds = max(
                    0,
                    Carbon::parse($attendance->clock_in)
                        ->diffInSeconds(Carbon::parse($attendance->clock_out))
                        - $totalBreakSeconds
                );
            }

            $attendance->total_break_time = $totalBreakSeconds > 0
                ? gmdate('H:i:s', $totalBreakSeconds)
                : null;

            $attendance->total_time = $totalWorkSeconds !== null
                ? gmdate('H:i:s', $totalWorkSeconds)
                : null;
        });

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }
}