<?php

namespace App\RepScore\Verification\Factories;

use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Handlers\LocalActionVerificationHandler;
use App\RepScore\Verification\Handlers\ApiActionVerificationHandler;
use Illuminate\Support\Facades\Auth;

class SocialUserVerificationHandlerFactory
{
    /**
     * Creates appropriate handler based on whether user has wallet_address
     */
    public function make(string $scriptPath): ActionVerificationHandlerInterface
    {
        $user = Auth::user();
        
        // If user doesn't have wallet_address, use local handler
        if (!$user || !$user->wallet_address) {
            return new LocalActionVerificationHandler();
        }
        
        // Otherwise use existing API handler  
        return new ApiActionVerificationHandler();
    }
} 