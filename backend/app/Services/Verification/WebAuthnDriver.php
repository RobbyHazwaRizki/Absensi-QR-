<?php

namespace App\Services\Verification;

use App\Models\Consent;
use App\Models\Student;
use App\Models\StudentBiometric;

/**
 * PoC Driver v2: WebAuthn / Passkey perangkat siswa.
 */
class WebAuthnDriver implements VerificationDriver
{
    public function name(): string
    {
        return 'webauthn';
    }

    public function verify(array $context): VerificationResult
    {
        /** @var Student|null $student */
        $student = $context['student'] ?? null;

        if (! $student) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Data siswa belum teridentifikasi.'
            );
        }

        $consent = Consent::where('student_id', $student->id)
            ->where('type', 'webauthn')
            ->whereNull('revoked_at')
            ->first();

        if (! $consent) {
            return VerificationResult::needsReview(
                method: $this->name(),
                student: $student,
                reason: 'Siswa belum mengaktifkan passkey/WebAuthn; gunakan verifikasi foto manual.'
            );
        }

        $biometric = StudentBiometric::where('student_id', $student->id)
            ->where('type', 'webauthn')
            ->whereNull('revoked_at')
            ->first();

        $assertionValid = (bool) ($context['webauthn_verified'] ?? false);

        if (! $biometric || ! $assertionValid) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Verifikasi passkey/WebAuthn gagal.'
            );
        }

        return VerificationResult::passed(
            method: $this->name(),
            student: $student,
            reason: 'Passkey/WebAuthn terverifikasi.'
        );
    }
}
