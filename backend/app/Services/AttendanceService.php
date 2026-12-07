<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Mail\ParentAbsentNotificationMail;
use App\Models\Attendance;
use App\Models\AttendanceRule;
use App\Models\Holiday;
use App\Models\Student;
use App\Services\Verification\VerificationPipeline;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AttendanceService
{
    public function __construct(
        private readonly VerificationPipeline $pipeline,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * Proses scan QR (atau fallback manual NIS) melalui pipeline verifikasi.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, message: string, attendance?: Attendance, student?: Student, verification_status?: string}
     */
    public function processScan(array $payload, int $operatorUserId, ?CarbonInterface $now = null): array
    {
        $now = $now ? Carbon::instance($now) : Carbon::now();
        $result = $this->pipeline->run($payload);

        if ($result->isFailed() || ! $result->student) {
            app(AnomalyDetectionService::class)->recordFailedScan(
                $result->metadata['device_id'] ?? $payload['device_id'] ?? null,
                $operatorUserId,
                $result->reason ?: 'Verifikasi gagal.'
            );

            return [
                'success' => false,
                'message' => $result->reason ?: 'Verifikasi gagal.',
            ];
        }

        $student = $result->student;
        $today = $now->toDateString();

        // Aturan bisnis: Satu siswa hanya punya satu catatan per hari.
        $existing = Attendance::where('student_id', $student->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing) {
            return [
                'success' => false,
                'message' => "Siswa {$student->name} sudah tercatat {$existing->status->label()} hari ini"
                    .($existing->scan_time ? " (pukul {$existing->scan_time})." : '.'),
                'student' => $student,
                'attendance' => $existing,
            ];
        }

        $rule = AttendanceRule::resolveForClass($student->class_id);
        $scanTime = $now->format('H:i:s');
        $status = $scanTime > $rule->late_after
            ? AttendanceStatus::Terlambat
            : AttendanceStatus::Hadir;

        $deviceId = $result->metadata['device_id'] ?? $payload['device_id'] ?? null;

        $attendance = Attendance::create([
            'student_id'          => $student->id,
            'date'                => $today,
            'scan_time'           => $scanTime,
            'status'              => $status,
            'verification_method' => $result->method,
            'source'              => 'scan',
            'device_id'           => $deviceId,
            'notes'               => $result->metadata['input_mode'] ?? null,
            'created_by'          => $operatorUserId,
        ]);

        app(AnomalyDetectionService::class)->inspectScan($attendance, $deviceId);

        return [
            'success'             => true,
            'message'             => "Absensi {$student->name} berhasil dicatat sebagai {$status->label()}.",
            'attendance'          => $attendance->load('student.schoolClass'),
            'student'             => $student,
            'verification_status' => $result->status,
        ];
    }

    /**
     * Input manual izin/sakit/hadir/alpa atau koreksi catatan absensi oleh Wali Kelas / Admin.
     */
    public function recordOrUpdateManual(
        Student $student,
        string $date,
        AttendanceStatus $status,
        ?string $notes,
        int $actorUserId
    ): Attendance {
        return DB::transaction(function () use ($student, $date, $status, $notes, $actorUserId) {
            $existing = Attendance::where('student_id', $student->id)
                ->whereDate('date', $date)
                ->first();

            if ($existing) {
                $before = [
                    'status' => $existing->status->value,
                    'notes'  => $existing->notes,
                ];

                $existing->update([
                    'status' => $status,
                    'notes'  => $notes,
                ]);

                $this->auditLog->log(
                    userId: $actorUserId,
                    action: 'attendance.corrected',
                    entity: $existing,
                    before: $before,
                    after: [
                        'status' => $existing->status->value,
                        'notes'  => $existing->notes,
                    ]
                );

                return $existing->fresh(['student.schoolClass', 'creator']);
            }

            $attendance = Attendance::create([
                'student_id'          => $student->id,
                'date'                => $date,
                'scan_time'           => null,
                'status'              => $status,
                'verification_method' => 'manual',
                'source'              => 'manual',
                'notes'               => $notes,
                'created_by'          => $actorUserId,
            ]);

            $this->auditLog->log(
                userId: $actorUserId,
                action: 'attendance.manual_created',
                entity: $attendance,
                before: null,
                after: [
                    'status' => $attendance->status->value,
                    'notes'  => $attendance->notes,
                ]
            );

            return $attendance->load(['student.schoolClass', 'creator']);
        });
    }

    /**
     * Job akhir hari: tandai siswa aktif yang belum punya catatan sebagai Alpa
     * (kecuali akhir pekan atau hari libur) dan kirim email ke orang tua.
     */
    public function markAbsentForDate(?CarbonInterface $date = null, bool $sendEmail = true): int
    {
        $date = $date ? Carbon::instance($date) : Carbon::today();

        if ($date->isWeekend() || Holiday::isHoliday($date)) {
            return 0;
        }

        $dateStr = $date->toDateString();

        $absentStudents = Student::with('schoolClass')
            ->active()
            ->whereDoesntHave('attendances', function ($query) use ($dateStr) {
                $query->whereDate('date', $dateStr);
            })
            ->get();

        $count = 0;

        foreach ($absentStudents as $student) {
            Attendance::create([
                'student_id'          => $student->id,
                'date'                => $dateStr,
                'scan_time'           => null,
                'status'              => AttendanceStatus::Alpa,
                'verification_method' => 'auto',
                'source'              => 'auto',
                'notes'               => 'Ditandai alpa otomatis di akhir hari',
                'created_by'          => null,
            ]);

            $count++;

            if ($sendEmail && ! empty($student->parent_email)) {
                Mail::to($student->parent_email)
                    ->queue(new ParentAbsentNotificationMail($student, $date));
            }
        }

        return $count;
    }
}
