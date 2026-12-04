<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class StaffAttendanceController extends Controller
{
    public function index(Request $request, User $user)
    {
        // 一般ユーザーのみを対象とする
        abort_unless($user->role === 'user', 404);

        // 表示対象の年月を取得
        $month = $request->query('date', now()->format('Y-m'));

        // 年月の形式を確認
        if (!is_string($month) ||
            !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            abort(404);
        }

        $date = Carbon::createFromFormat('!Y-m', $month);

        // 前月・翌月を取得
        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        // 選択したスタッフの月次勤怠を取得
        $attendanceRecords = $user->attendanceRecords()
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->with('breakTimes')
            ->orderBy('date')
            ->get();

        // 勤怠情報を画面表示用に整形
        $formattedAttendanceRecords = $attendanceRecords->map(
            function ($attendance) {
                $totalBreakSeconds = 0;

                // 合計休憩時間を計算
                foreach ($attendance->breakTimes as $break) {
                    if ($break->break_start && $break->break_end) {
                        $totalBreakSeconds += Carbon::parse(
                            $break->break_start
                        )->diffInSeconds(
                            Carbon::parse($break->break_end)
                        );
                    }
                }

                // 合計勤務時間を計算
                $totalWorkSeconds = null;

                if ($attendance->clock_in && $attendance->clock_out) {
                    $totalWorkSeconds = max(
                        0,
                        Carbon::parse($attendance->clock_in)
                            ->diffInSeconds(
                                Carbon::parse($attendance->clock_out)
                            ) - $totalBreakSeconds
                    );
                }

                return [
                    'id' => $attendance->id,
                    'date' => Carbon::parse($attendance->date)
                        ->format('m/d'),
                    'clock_in' => $attendance->clock_in
                        ? Carbon::parse($attendance->clock_in)->format('H:i')
                        : '',
                    'clock_out' => $attendance->clock_out
                        ? Carbon::parse($attendance->clock_out)->format('H:i')
                        : '',
                    'total_break_time' => $totalBreakSeconds > 0
                        ? gmdate('H:i:s', $totalBreakSeconds)
                        : null,
                    'total_time' => $totalWorkSeconds !== null
                        ? gmdate('H:i:s', $totalWorkSeconds)
                        : null,
                ];
            }
        );

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }
}