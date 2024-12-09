<?php

namespace App\Console\Commands;

use App\Services\ApifyService;
use Illuminate\Console\Command;

class ApiFetchTwitter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:api-fetch-twitter';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apify fetch Twitter data';


    protected $apifyService;

    public function __construct(ApifyService $apifyService)
    {
        parent::__construct();
        $this->apifyService = $apifyService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
