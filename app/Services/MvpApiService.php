<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\QuestActivityLog;
use App\Models\User;

class MvpApiService
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.mvp.api_key');
        $this->baseUrl = config('services.mvp.base_url');

        if (!$this->apiKey || !$this->baseUrl) {
            Log::error('MVP API Service is not configured properly. Missing key or base URL.');
            // Optionally throw an exception if configuration is critical
            // throw new \Exception('MVP API Service not configured.');
        }
    }

    /**
     * Sends a single score update to the MVP API.
     *
     * @param string $walletAddress
     * @param string $activityIdentifier
     * @param float $score
     * @param int|null $logId Optional Log ID for better error tracing
     * @return bool True on success, false on failure.
     */
    public function sendScore(string $walletAddress, string $activityIdentifier, float $score, ?int $logId = null): bool
    {
        if (!$this->apiKey || !$this->baseUrl) {
            Log::error('MVP API Send Score failed: Service not configured.', ['log_id' => $logId]);
            return false;
        }

        $payload = [
            'scores' => [
                [
                    'walletAddress' => $walletAddress,
                    'activityId' => $activityIdentifier,
                    'score' => $score,
                ]
            ]
        ];

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/score', $payload);

            if ($response->successful()) {
                // Log::info("MVP API: Successfully posted score.", [
                //     'log_id' => $logId,
                //     'wallet' => $walletAddress,
                //     'activity' => $activityIdentifier
                // ]);
                return true;
            } else {
                Log::error("MVP API: Failed to post score.", [
                    'log_id' => $logId,
                    'wallet' => $walletAddress,
                    'activity' => $activityIdentifier,
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'payload_sent' => $payload // Be cautious logging full payload if sensitive
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error("MVP API: Exception during score post.", [
                'log_id' => $logId,
                'wallet' => $walletAddress,
                'activity' => $activityIdentifier,
                'error' => $e->getMessage(),
                'payload_sent' => $payload // Be cautious logging full payload if sensitive
             ]);
            return false;
        }
    }

    /**
     * Marks a QuestActivityLog as sent.
     *
     * @param QuestActivityLog $logEntry
     * @return void
     */
    public function markLogAsSent(QuestActivityLog $logEntry): void
    {
         $logEntry->sent_to_api_at = now();
         $logEntry->save();
    }
} 