<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceFlag;
use Carbon\Carbon;

class AnomalyDetectionService
{
    public function inspectScan(Attendance $attendance, ?int $deviceId = null): void
    {
        $now = Carbon::now();

        // 1. Scan di luar jam normal sekolah (sebelum 05:30 atau sesudah 15:00)
        $time = $attendance->scan_time ?? $now->format('H:i:s');
        if ($time < '05:30:00' || $time > '15:00:00') {
            AttendanceFlag::create([
                'attendance_id' => $attendance->id,
                'device_id'     => $deviceId,
                'type'          => 'outside_hours',
                'detail'        => "Scan dilakukan di luar jam normal ({$time}).",
                'review_status' => 'pending',
            ]);
        }

        // 2. Banyak scan dalam jeda sangat singkat dari satu perangkat (>5 scan dalam 10 detik)
        if ($deviceId !== null) {
            $recentCount = Attendance::where('device_id', $deviceId)
                ->where('created_at', '>=', $now->copy()->subSeconds(10))
                ->count();

            if ($recentCount > 5) {
                AttendanceFlag::create([
                    'attendance_id' => $attendance->id,
                    'device_id'     => $deviceId,
                    'type'          => 'rapid_scans',
                    'detail'        => "Terdeteksi {$recentCount} scan dalam 10 detik pada perangkat #{$deviceId}.",
                    'review_status' => 'pending',
                ]);
            }
        }
    }

    public function recordFailedScan(?int $deviceId, int $operatorUserId, string $reason): void
    {
        $key = 'scan_failures:'.($deviceId ? "dev:{$deviceId}" : "user:{$operatorUserId}");
        $count = (int) \Illuminate\Support\Facades\Cache::get($key, 0) + 1;
        \Illuminate\Support\Facades\Cache::put($key, $count, now()->addSeconds(60));

        if ($count === 5) {
            AttendanceFlag::create([
                'attendance_id' => null,
                'device_id'     => $deviceId,
                'type'          => 'repeated_failures',
                'detail'        => "Terdeteksi {$count} kali scan ditolak dalam 1 menit (terakhir: {$reason}).",
                'review_status' => 'pending',
            ]);
        }
    }
}
