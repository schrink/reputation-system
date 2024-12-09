<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class ApifyService
{
    protected $apiUrl = 'https://api.apify.com/v2/acts/';
    protected $datasetUrl = "https://api.apify.com/v2/datasets/";

    public function runActor($actorId, $input)
    {
        $token = env('APIFY_TOKEN');
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->apiUrl . $actorId . '/runs?token=' . $token, $input);

        return $response->json();
    }

    public function getActorRunResults($datasetId)
    {
        $response = Http::get($this->datasetUrl . $datasetId . '/items?clean=true&format=json');

        return $response->json();
    }
}
