<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttendanceRecord;
use Carbon\Carbon;

class AttendanceListController extends Controller
{
    public function index(Request $request)
    {
        //ログイン中のユーザーを取得

        $user = auth()->user();

        //表示する月を取得指定がなければ当月

        $month = $request->query('date', now()->format('Y-m'));

        //不正な年月が指定されたら、404、年月形式確認

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            abort(404);
        }

        $date = Carbon::createFromFormat('!Y-m', $month);

        //前月

        $previousMonth = $date->copy()->subMonth()->format('Y-m');

        //翌月

        $nextMonth = $date->copy()->addMonth()->format('Y-m');


        //ログインユーザーの指定月の勤怠記録を取得

        $attendances = AttendanceRecord::where('user_id', $user->id)
            ->whereBetween('date',[
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->with('breakTimes')
            ->orderBy('date')
            ->get();

        //Bladeに変換

        $formattedAttendanceRecords = $attendances->map(function ($attendance) {

            $totalBreakSeconds = 0;

            foreach ($attendance->breakTimes as $break) {
                if($break->break_start && $break->break_end) {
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
                        -$totalBreakSeconds
                );
            }

            return [
                'id' => $attendance->id,
                'date' => Carbon::parse($attendance->date)->format('m/d'),
                'clock_in' => $attendance->clock_in
                    ? Carbon::parse($attendance->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendance->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i')
                    : '',
                'total_break_time' => $totalBreakSeconds > 0
                ? gmdate('H:i:s', $totalBreakSeconds)
                : null,
            'total_time' => $totalWorkSeconds !==null
                ? gmdate('H:i:s', $totalWorkSeconds)
                : null,
            ];
        });

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));

    }
}
