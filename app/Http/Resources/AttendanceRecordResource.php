<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isDetail = $this->relationLoaded('correctionRequests');

        $totalBreakSeconds = 0;

        foreach ($this->breakTimes as $break) {
            if ($break->break_start && $break->break_end) {
                $totalBreakSeconds += Carbon::parse($break->break_start)
                    ->diffInSeconds(Carbon::parse($break->break_end));
            }
        }

        $totalWorkSeconds = null;

        if ($this->clock_in && $this->clock_out) {
            $totalWorkSeconds = max(
                0,
                Carbon::parse($this->clock_in)
                    ->diffInSeconds(Carbon::parse($this->clock_out))
                    - $totalBreakSeconds
            );
        }

        return [
            'id' => $this->id,
            'user_id' => $this->when(!$isDetail, $this->user_id),
            'user_name' => $this->when(
                !$isDetail,
                fn () => $this->user->name
            ),
            'user' => $this->when(
                $isDetail,
                fn () => new UserResource($this->whenLoaded('user'))
            ),
            'date' => $this->date,
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,
            'total_time' => $this->when(
                !$isDetail,
                $totalWorkSeconds !== null
                    ? gmdate('H:i', $totalWorkSeconds)
                    : null
            ),
            'total_break_time' => $this->when(
                !$isDetail,
                gmdate('H:i', $totalBreakSeconds)
            ),
            'breaks' => $this->when(
                $isDetail,
                fn () => AttendanceBreakResource::collection(
                    $this->whenLoaded('breakTimes')
                )
            ),
            'applications' => ApplicationResource::collection(
                $this->whenLoaded('correctionRequests')
            ),
            'comment' => $this->comment,
        ];
    }
}