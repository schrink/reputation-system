<?php
namespace App\RepScore\Verification\Contracts;
use App\RepScore\Verification\VerificationResult;

interface Verifier
{
    public function verify(int $stepId, array $inputs): VerificationResult;
}
