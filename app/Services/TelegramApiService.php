<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramApiService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = 'https://api-tg-app.apexfusion.org';
    }

    /**
     * Get user snapshot data from Telegram API
     *
     * @param int $tgId Telegram user ID
     * @return array|null
     */
    public function getUserSnapshot(int $tgId): ?array
    {
        try {
            $response = Http::timeout(10)->withOptions([
                'verify' => false, // Disable SSL verification for Docker environment
            ])->get("{$this->baseUrl}/snapshot/user", [
                'tgId' => $tgId
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['success'] ?? false) {
                    return $data['user'] ?? null;
                }
            }

            Log::warning('Telegram API request failed', [
                'tgId' => $tgId,
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Telegram API service error', [
                'tgId' => $tgId,
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Convert TG points to Rep System points using the formula
     * points = 5000*(1-exp(-tgpoints/25000))
     *
     * @param int $tgPoints
     * @return int
     */
    public function convertTgPointsToRepPoints(int $tgPoints): int
    {
        if ($tgPoints <= 0) {
            return 0;
        }

        // Apply the conversion formula: points = 5000*(1-exp(-tgpoints/25000))
        $convertedPoints = 5000 * (1 - exp(-$tgPoints / 25000));
        
        return (int) round($convertedPoints);
    }

    /**
     * Check if user has TG points
     *
     * @param int $tgPoints
     * @return bool
     */
    public function hasTgPoints(int $tgPoints): bool
    {
        return $tgPoints > 0;
    }
}
