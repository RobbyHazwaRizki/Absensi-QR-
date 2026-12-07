<?php

namespace App\Services\Verification;

use App\Models\ScanDevice;

class DeviceDriver implements VerificationDriver
{
    public function name(): string
    {
        return 'device_registered';
    }

    public function verify(array $context): VerificationResult
    {
        $deviceToken = trim((string) ($context['device_token'] ?? ''));

        if ($deviceToken === '') {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Token perangkat scan tidak ditemukan.'
            );
        }

        $device = ScanDevice::where('device_token', $deviceToken)->first();

        if (! $device || ! $device->is_active) {
            return VerificationResult::failed(
                method: $this->name(),
                reason: 'Perangkat scan tidak terdaftar atau nonaktif.'
            );
        }

        $device->update(['last_used_at' => now()]);

        return VerificationResult::passed(
            method: $this->name(),
            student: $context['student'] ?? null,
            reason: "Perangkat {$device->name} terverifikasi.",
            metadata: ['device_id' => $device->id]
        );
    }
}
