<?php
namespace App\Nova\Dashboards;

use Laravel\Nova\Dashboard;
use App\Nova\Metrics\TotalRegisteredUsers;
use App\Nova\Metrics\NewUsersLast30Days;
use App\Nova\Metrics\ActiveSessions;
use App\Nova\Metrics\CompletedQuests;
use App\Nova\Metrics\ActiveQuests;
use App\Nova\Metrics\TotalBridgeTransactions;
use App\Nova\Metrics\PendingBridgeTransactions;
use App\Nova\Metrics\TotalVolumeTransferred;
use App\Nova\Metrics\TotalFaucetRequests;

class ApexFusionDashboard extends Dashboard
{
    public function cards()
    {
        return [
            new TotalRegisteredUsers(),
            new NewUsersLast30Days(),
            new ActiveSessions(),
            new CompletedQuests(),
            new ActiveQuests(),
            new TotalBridgeTransactions(),
            new PendingBridgeTransactions(),
            new TotalVolumeTransferred(),
            new TotalFaucetRequests(),
            // Add any other metrics you need here
        ];
    }
}
