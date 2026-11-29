<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Models\AttendanceCorrectionRequest;
class AttendanceApplicationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $applications = $user->correctionRequests()
            ->with('attendanceRecord')
            ->orderByDesc('created_at')
            ->get();

        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->id,
                'approval_status' => match ($application->status) {
                    'pending' => '承認待ち',
                    'approved' => '承認済み',
                    default => $application->status,
                },
                'date' => Carbon::parse($application->attendanceRecord->date)->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => $application->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', compact(
            'user',
            'formattedApplications'
        ));
    }

    public function show(AttendanceCorrectionRequest $application)
    {
        $user = auth()->user();

        abort_unless($application->user_id === $user->id, 403);

        return redirect()->route(
            'attendance.show',
            $application->attendance_record_id
        );
    }
}