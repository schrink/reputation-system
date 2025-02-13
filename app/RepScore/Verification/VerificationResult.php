<?php

namespace App\RepScore\Verification;

use Carbon\Carbon;

class VerificationResult
{
    public function __construct(
        public bool    $success,
        public string  $status = 'pending',  // completed, failed, pending
        public ?array  $proof = null,
        public ?string $message = null,
        public ?Carbon $cooldownUntil = null
    )
    {
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'status' => $this->status,
            'proof' => $this->proof,
            'message' => $this->message,
            'cooldown_until' => $this->cooldownUntil
                ? $this->cooldownUntil->toDateTimeString()
                : null,
        ];
    }
}
