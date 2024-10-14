<?php

namespace App\Nova\Dashboards;

use App\Nova\Metrics\TotalFaucetRequestsNo;
use App\Nova\Metrics\UsersPerDay;
use Laravel\Nova\Cards\Help;
use Laravel\Nova\Dashboards\Main as Dashboard;
use App\Nova\Metrics\TotalRegisteredUsers;
use App\Nova\Metrics\NewUsersLast30Days;
use App\Nova\Metrics\ActiveSessions;
use App\Nova\Metrics\CompletedQuests;
use App\Nova\Metrics\ActiveQuests;
use App\Nova\Metrics\TotalBridgeTransactions;
use App\Nova\Metrics\PendingBridgeTransactions;
use App\Nova\Metrics\TotalVolumeTransferred;
use App\Nova\Metrics\TotalFaucetRequests;

class Main extends Dashboard
{
    /**
     * Get the cards for the dashboard.
     *
     * @return array
     */
    public function cards()
    {
        return [
            new TotalRegisteredUsers(),
            new UsersPerDay(),
            //new ActiveSessions(),
            new CompletedQuests(),
            new ActiveQuests(),
            new TotalBridgeTransactions(),
            new PendingBridgeTransactions(),
            new TotalVolumeTransferred(),
            new TotalFaucetRequests(),
            new TotalFaucetRequestsNo()
        ];
    }
}
