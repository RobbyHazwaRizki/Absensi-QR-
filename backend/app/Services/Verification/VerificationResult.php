<?php

namespace App\Services\Verification;

use App\Models\Student;

class VerificationResult
{
    public const STATUS_PASSED = 'passed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_NEEDS_REVIEW = 'needs_review';

    public function __construct(
        public readonly string $status,
        public readonly string $method,
        public readonly string $reason = '',
        public readonly ?float $score = null,
        public readonly ?Student $student = null,
        public readonly array $metadata = [],
    ) {}

    public static function passed(
        string $method,
        Student $student,
        string $reason = 'Verifikasi berhasil',
        ?float $score = 1.0,
        array $metadata = []
    ): self {
        return new self(
            status: self::STATUS_PASSED,
            method: $method,
            reason: $reason,
            score: $score,
            student: $student,
            metadata: $metadata,
        );
    }

    public static function failed(string $method, string $reason, array $metadata = []): self
    {
        return new self(
            status: self::STATUS_FAILED,
            method: $method,
            reason: $reason,
            metadata: $metadata,
        );
    }

    public static function needsReview(
        string $method,
        Student $student,
        string $reason,
        ?float $score = null,
        array $metadata = []
    ): self {
        return new self(
            status: self::STATUS_NEEDS_REVIEW,
            method: $method,
            reason: $reason,
            score: $score,
            student: $student,
            metadata: $metadata,
        );
    }

    public function isPassed(): bool
    {
        return $this->status === self::STATUS_PASSED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
}
