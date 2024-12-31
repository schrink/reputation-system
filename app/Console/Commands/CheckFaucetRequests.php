<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class CheckFaucetRequests extends Command
{
    protected $signature = 'app:check-faucet-requests';
    protected $description = 'Check if there are more than 20 requests per day from the same IP and send a notification email and block the IP if necessary';

    public function handle()
    {
        $threshold = 20;
        $blockedIps = [];

        $requests = DB::table('faucet_requests')
            ->select('ip', DB::raw('count(*) as request_count'))
            ->where('created_at', '>', now()->subDay())
            ->where('ip', '!=', NULL)
            ->groupBy('ip')
            ->having('request_count', '>', $threshold)
            ->get();

        foreach ($requests as $request) {
            // Check if the IP is already blocked
            $isBlocked = DB::table('blocked_ips')->where('ip', $request->ip)->exists();

            if (!$isBlocked) {
                $blockedIps[] = $request->ip;

                // Send notification email
                Mail::raw("IP {$request->ip} has exceeded the request limit with {$request->request_count} requests.", function ($message) use ($request) {
                    $message->to(env('ADMIN_EMAIL'))
                        ->subject('IP Block Notification');
                });

                Log::info("IP {$request->ip} has been blocked due to exceeding the request limit.");
            }
        }

        // Block the IPs
        DB::table('blocked_ips')->insert(array_map(function ($ip) {
            return ['ip' => $ip, 'created_at' => now(), 'updated_at' => now()];
        }, $blockedIps));

        $this->info('Check completed and notifications sent.');
    }
}
