<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $users = DB::table('users')
            ->whereIn('email', [
                'user1@example.com',
                'user2@example.com',
                'user3@example.com',
            ])
            ->get();

        foreach ($users as $user) {
            for ($month = 5; $month >= 0; $month--) {
                $date = Carbon::now()
                    ->startOfMonth()
                    ->subMonths($month);

                $count = 0;
                $limit = $month === 0 ? 17 : 15;

                while ($count < $limit) {
                    if ($date->isWeekday()) {
                        $clockIn = '09:00:00';
                        $clockOut = '18:00:00';

                        if ($month === 0 && $user->email === 'user1@example.com') {
                            if ($count >= 10 && $count <= 12) {
                                $clockOut = '20:00:00';
                            } elseif ($count >= 13 && $count <= 14) {
                                $clockIn = '09:30:00';
                            } elseif ($count === 15) {
                                $clockOut = '17:00:00';
                            } elseif ($count === 16) {
                                $clockIn = '08:00:00';
                                $clockOut = '21:00:00';
                            }
                        }

                        DB::table('attendance_records')->updateOrInsert(
                            [
                                'user_id' => $user->id,
                                'date' => $date->toDateString(),
                            ],
                            [
                                'clock_in' => $clockIn,
                                'clock_out' => $clockOut,
                                'comment' => null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );

                        
                        $attendanceRecordId = DB::table('attendance_records')
                            ->where('user_id', $user->id)
                            ->where('date', $date->toDateString())
                            ->value('id');

                        DB::table('break_times')->updateOrInsert(
                            [
                                'attendance_record_id' => $attendanceRecordId,
                                'break_start' => '12:00:00',
                            ],
                            [
                                'break_end' => '13:00:00',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                        
                        $count++;


                    }

                    $date->addDay();
                }
            }
        }
    }
}