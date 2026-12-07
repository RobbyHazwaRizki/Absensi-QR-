<?php

namespace App\Services\Verification;

use App\Models\Consent;
use App\Models\Student;
use App\Models\StudentBiometric;

/**
 * PoC Driver v2: Face Scan (faktor kedua, opt-in dengan persetujuan eksplisit).
 */
class FaceDriver implements VerificationDriver
{
    public function name(): string
    {
        return 'face_scan';
    }

    public function verify(array $context): VerificationResult
    {
        /** @var Student|null $student */
        $student = $context['student'] ?? null;

        if (! $student) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Data siswa belum teridentifikasi sebelum verifikasi wajah.'
            );
        }

        $consent = Consent::where('student_id', $student->id)
            ->where('type', 'face')
            ->whereNull('revoked_at')
            ->first();

        // Jalur alternatif (PRD §12): bila belum opt-in, tidak memblokir absensi, tandai perlu tinjauan / fallback QR+foto.
        if (! $consent) {
            return VerificationResult::needsReview(
                method: $this->name(),
                student: $student,
                reason: 'Siswa belum memberikan persetujuan face scan; gunakan verifikasi foto manual.'
            );
        }

        $biometric = StudentBiometric::where('student_id', $student->id)
            ->where('type', 'face')
            ->whereNull('revoked_at')
            ->first();

        $score = isset($context['face_score']) ? (float) $context['face_score'] : null;
        $livenessOk = (bool) ($context['liveness_passed'] ?? false);

        if (! $biometric || ! $livenessOk || $score === null || $score < 0.75) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Verifikasi wajah / liveness gagal.',
                score: $score
            );
        }

        return VerificationResult::passed(
            method: $this->name(),
            student: $student,
            reason: 'Wajah dan liveness terverifikasi.',
            score: $score
        );
    }
}
