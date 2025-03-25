<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Storage;

class GetStakePoolLocations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:get-stake-pool-locations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Will fetch geographic locations of stake pools - actually relays';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $baseURL = 'http://spo.charlie-vitaly.top:3033/';
        $client = new Client();

        try {
            // Fetch all stake pool IDs with pagination
            $poolIDs = [];
            $page = 1;
            do {
                $this->info("Fetching stake pool IDs from page {$page}");
                $response = $client->get($baseURL . 'pools', ['query' => ['page' => $page]]);
                $pools = json_decode($response->getBody(), true);
                if (!empty($pools)) {
                    $poolIDs = array_merge($poolIDs, $pools);
                }
                $page++;
            } while (!empty($pools));

            if (empty($poolIDs)) {
                $this->error('No stake pools found.');
                return;
            }

            $totalPools = count($poolIDs);
            $this->info("{$totalPools} pools fetched");

            $ipAddresses = [];

            // Iterate over each pool ID to get relay details
            foreach ($poolIDs as $poolID) {
                $this->info("Fetching relays for pool ID: {$poolID}");
                try {
                    $url = $baseURL . 'pools/' . $poolID . '/relays';
                    $response = $client->get($url);
                    $relays = json_decode($response->getBody(), true);
                    $this->info("Found " . count($relays) . " relays for pool ID: {$poolID}");

                    foreach ($relays as $relay) {
                        if (!empty($relay['ipv4'])) {
                            $ipAddresses[] = $relay['ipv4'];
                        } elseif (!empty($relay['dns'])) {
                            $this->info("Resolving DNS for relay: {$relay['dns']}");
                            $resolvedIPs = $this->resolveDNS($relay['dns']);
                            $ipAddresses = array_merge($ipAddresses, $resolvedIPs);
                        }
                    }
                } catch (RequestException $e) {
                    $this->warn("Failed to fetch relays for pool {$poolID}: " . $e->getMessage());
                }
            }

            // Remove duplicates and write to file
            $ipAddresses = array_unique($ipAddresses);
            $this->info("Total unique IP addresses: " . count($ipAddresses));
            Storage::disk('local')->put('stake_pool_ips.json', json_encode($ipAddresses));
            $this->info("IP addresses written to /storage/stake_pool_ips.json");

            // Geolocate each IP and track country counts
            $countryCounts = [];
            foreach ($ipAddresses as $ip) {
                $this->info("Geolocating IP: {$ip}");
                try {
                    $response = $client->get("https://freeipapi.com/api/json/{$ip}");
                    $geoData = json_decode($response->getBody(), true);

                    $this->line("IP: {$ip}");
                    $country = $geoData['countryName'] ?? 'N/A';
                    $this->line("Country: " . $country);
                    $this->line("City: " . ($geoData['cityName'] ?? 'N/A'));
                    $this->line("Latitude: " . ($geoData['latitude'] ?? 'N/A'));
                    $this->line("Longitude: " . ($geoData['longitude'] ?? 'N/A'));
                    $this->line("---");

                    // Update country count
                    $countryCounts[$country] = ($countryCounts[$country] ?? 0) + 1;

                } catch (RequestException $e) {
                    $this->warn("Failed to geolocate IP {$ip}: " . $e->getMessage());
                    $countryCounts['N/A'] = ($countryCounts['N/A'] ?? 0) + 1;
                }
                // Small delay to be polite to the free API
                sleep(1);
            }

            // Display cumulative report by country
            $this->info("Cumulative Report by Country:");
            $this->line("--------------------------------");
            foreach ($countryCounts as $country => $count) {
                $this->line("{$country}: {$count} IPs");
            }
            $this->line("--------------------------------");

        } catch (RequestException $e) {
            $this->error('Failed to fetch stake pools: ' . $e->getMessage());
        }
    }

    /**
     * Resolve DNS name to IP addresses.
     *
     * @param string $dnsName
     * @return array
     */
    private function resolveDNS($dnsName)
    {
        $ips = [];
        try {
            $records = dns_get_record($dnsName, DNS_A);
            foreach ($records as $record) {
                if (isset($record['ip'])) {
                    $ips[] = $record['ip'];
                }
            }
            $this->info("Resolved {$dnsName} to " . implode(', ', $ips));
        } catch (\Exception $e) {
            $this->warn("Failed to resolve DNS {$dnsName}: " . $e->getMessage());
        }
        return $ips;
    }
}
