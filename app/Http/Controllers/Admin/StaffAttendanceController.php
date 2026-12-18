<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportAttendanceRequest;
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

        // 月次勤怠情報を取得
        $formattedAttendanceRecords = $this->getMonthlyAttendanceRecords(
            $user,
            $date
        );

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    /**
     * スタッフ別月次勤怠情報をCSV出力する
     */
    public function export(ExportAttendanceRequest $request)
    {
        $validated = $request->validated();

        $user = User::findOrFail($validated['user_id']);

        $date = Carbon::createFromFormat(
            '!Y-m',
            $validated['year_month']
        );

        $attendanceRecords = $this->getMonthlyAttendanceRecords(
            $user,
            $date
        );

        $fileName = 'attendance_' . $user->id . '_'
            . $date->format('Y-m') . '.csv';

        return response()->streamDownload(
            function () use ($attendanceRecords) {
                $stream = fopen('php://output', 'w');

                // Excelでの文字化けを防止する
                fwrite($stream, "\xEF\xBB\xBF");

                // CSVのヘッダー
                fputcsv($stream, [
                    '日付',
                    '出勤',
                    '退勤',
                    '休憩',
                    '合計',
                ], ',', '"', '');

                // 勤怠情報を書き込む
                foreach ($attendanceRecords as $attendance) {
                    fputcsv($stream, [
                        $attendance['date'],
                        $attendance['clock_in'],
                        $attendance['clock_out'],
                        $attendance['total_break_time'],
                        $attendance['total_time'],
                    ], ',', '"', '');
                }

                fclose($stream);
            },
            $fileName,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /**
     * スタッフの月次勤怠情報を取得・整形する
     */
    private function getMonthlyAttendanceRecords(User $user, Carbon $date)
    {
        $attendanceRecords = $user->attendanceRecords()
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->with('breakTimes')
            ->orderBy('date')
            ->get();

        return $attendanceRecords->map(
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
    }
}