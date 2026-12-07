<?php

namespace App\Jobs;

use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class MarkAbsentStudentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly ?string $date = null,
    ) {}

    public function handle(AttendanceService $attendanceService): void
    {
        $targetDate = $this->date ? Carbon::parse($this->date) : Carbon::today();
        $attendanceService->markAbsentForDate($targetDate, sendEmail: true);
    }
}
