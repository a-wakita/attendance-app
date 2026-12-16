<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠一覧を取得する
     */
    public function index(
        IndexAttendanceRecordRequest $request
    ): AnonymousResourceCollection {
        $validated = $request->validated();

        $perPage = $validated['per_page'] ?? 20;

        $attendanceRecords = AttendanceRecord::with([
            'user',
            'breakTimes',
        ])
            ->when(
                $validated['user_id'] ?? null,
                fn ($query, $userId) =>
                    $query->where('user_id', $userId)
            )
            ->when(
                $validated['date'] ?? null,
                fn ($query, $date) =>
                    $query->whereDate('date', $date)
            )
            ->when(
                $validated['month'] ?? null,
                fn ($query, $month) =>
                    $query->where('date', 'like', $month . '%')
            )
            ->latest('date')
            ->paginate($perPage)
            ->withQueryString();

        return AttendanceRecordResource::collection(
            $attendanceRecords
        );
    }

    /**
     * 勤怠詳細を取得する
     */
    public function show(
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $attendanceRecord->load([
            'user',
            'breakTimes',
            'correctionRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }
}