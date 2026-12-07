<?php

namespace App\Services\Verification;

interface VerificationDriver
{
    /**
     * Nama unik metode verifikasi (disimpan di kolom verification_method).
     */
    public function name(): string;

    /**
     * Jalankan verifikasi terhadap payload scan.
     *
     * @param  array<string, mixed>  $context
     */
    public function verify(array $context): VerificationResult;
}
