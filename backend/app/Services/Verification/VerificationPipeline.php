<?php

namespace App\Services\Verification;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class VerificationPipeline
{
    /** @var VerificationDriver[] */
    private array $drivers = [];

    public function __construct(Container $container)
    {
        $driverClasses = config('attendance.verification_drivers', [QrPhotoDriver::class]);

        foreach ($driverClasses as $driverClass) {
            $driver = $container->make($driverClass);

            if (! $driver instanceof VerificationDriver) {
                throw new InvalidArgumentException("{$driverClass} harus mengimplementasikan VerificationDriver.");
            }

            $this->drivers[] = $driver;
        }
    }

    /**
     * Jalankan semua driver secara berurutan. Berhenti seketika bila ada yang gagal.
     *
     * @param  array<string, mixed>  $context
     */
    public function run(array $context): VerificationResult
    {
        $lastResult = null;
        $methodsUsed = [];
        $mergedMetadata = [];

        foreach ($this->drivers as $driver) {
            $result = $driver->verify($context);
            $methodsUsed[] = $driver->name();
            $mergedMetadata = array_merge($mergedMetadata, $result->metadata);

            if ($result->isFailed()) {
                return $result;
            }

            // Teruskan student yang teridentifikasi ke driver berikutnya (mis. FaceDriver)
            if ($result->student && ! isset($context['student'])) {
                $context['student'] = $result->student;
            }

            $lastResult = $result;
        }

        if (! $lastResult || ! $lastResult->student) {
            return VerificationResult::failed('pipeline', 'Tidak ada driver verifikasi yang berhasil mengidentifikasi siswa.');
        }

        return new VerificationResult(
            status: $lastResult->status,
            method: implode('+', $methodsUsed),
            reason: $lastResult->reason,
            score: $lastResult->score,
            student: $lastResult->student,
            metadata: $mergedMetadata,
        );
    }
}
