<?php

namespace App\Services\Verification;

use App\Models\Student;

class QrPhotoDriver implements VerificationDriver
{
    public function name(): string
    {
        return 'qr_foto';
    }

    public function verify(array $context): VerificationResult
    {
        $qrToken = trim((string) ($context['qr_token'] ?? ''));
        $nis = trim((string) ($context['nis'] ?? ''));

        $student = null;

        if ($qrToken !== '') {
            $student = Student::with('schoolClass')
                ->where('qr_token', $qrToken)
                ->first();
        } elseif ($nis !== '') {
            // Cadangan manual input NIS bila kamera bermasalah
            $student = Student::with('schoolClass')
                ->where('nis', $nis)
                ->first();
        }

        if (! $student) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'QR Code atau NIS tidak ditemukan dalam sistem.'
            );
        }

        if (! $student->is_active) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: "Siswa {$student->name} berstatus tidak aktif."
            );
        }

        return VerificationResult::passed(
            method: $this->name(),
            student: $student,
            reason: 'QR valid. Cocokkan foto siswa dengan orang yang hadir.',
            metadata: [
                'input_mode' => $qrToken !== '' ? 'qr_scan' : 'manual_nis',
            ]
        );
    }
}
