<?php

namespace App\Console\Commands;

use App\Services\MotherboardImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportMotherboards extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-motherboards {--offset=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    private $_motherboardImportService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->_motherboardImportService = new MotherboardImportService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // get option offset from the command line
        $offsetOption = (int) $this->option('offset');

        $this->info('Importing motherboards...');

        // Add your import logic here
        // get variables from the environment file
        $apiUsername = env('MOTHERBOARDS_API_USERNAME');
        $apiPassword = env('MOTHERBOARDS_API_PASSWORD');
        $apiLoginUrl = env('MOTHERBOARDS_API_LOGIN_URL');
        $apiMotherboardsUrl = env('MOTHERBOARDS_API_DATA_URL');
        if (empty($apiUsername) || empty($apiPassword) || empty($apiLoginUrl) || empty($apiMotherboardsUrl)) {
            $this->error('API credentials or URLs are not set in the environment file.');

            return;
        }
        $token = $this->getAuthToken($apiUsername, $apiPassword, $apiLoginUrl);
        if (empty($token)) {
            $this->error('Failed to retrieve the authentication token.');

            return;
        }
        $offset = 0;
        while (true) {
            $apiMotherboardsUrlReady = $apiMotherboardsUrl.'?offset='.$offset;
            $this->info('OFFSET: '.$offset);
            $offset++;
            if ($offsetOption > 0 && $offset <= $offsetOption) {
                $this->info('Skipping offset: '.$offset);

                continue;
            }
            $motherboard = $this->fetchMotherboardsData($token, $apiMotherboardsUrlReady);
            if (empty($motherboard)) {
                $this->info('fetchMotherboardsData: No more motherboards to import.');
                break;
            }
            $this->saveMotherboard($motherboard);
            // print the motherboard data
            if (isset($motherboard['motherboards_item']['title'])) {
                $this->info('Motherboard saved: '.$motherboard['motherboards_item']['title']);
            } else {
                // end the loop if there is no title
                $this->info('No title found for the motherboard.');
                break;
            }

        }
        $this->info('Motherboards imported successfully.');
    }

    /**
     * Save the motherboard data to the database.
     *
     * @param  array  $motherboard
     */
    private function saveMotherboard($motherboard)
    {
        $result = $this->_motherboardImportService->importMotherboard($motherboard);

        $this->info('Motherboard data saved successfully.');
    }

    /**
     * Retrieve the authentication token from the API.
     */
    private function getAuthToken($apiUsername, $apiPassword, $apiLoginUrl)
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($apiLoginUrl, [
            'username' => $apiUsername,
            'password' => $apiPassword,
        ]);

        if ($response->failed()) {
            return null;
        }

        return $response->json('access_token');
    }

    /**
     * Fetch motherboards data from the API.
     *
     * @param  string  $token
     */
    private function fetchMotherboardsData($token, $apiMotherboardsUrl)
    {

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$token,
            'Content-Type' => 'application/json',
        ])->get($apiMotherboardsUrl);
        if ($response->failed()) {
            $this->error('Failed to fetch motherboards data from the API.');

            return;
        }
        $motherboards = $response->json('data');
        if (empty($motherboards)) {
            $this->info('No more motherboards to import. Motherboards data is empty.');

            return;
        }
        $motherboardItem = $motherboards['motherboards_item'] ?? [];
        if (empty($motherboardItem)) {
            $this->info('No more motherboards to import. Motherboard item is empty.');

            return;
        }
        $motherboardsOverview = $motherboards['motherboards_overview'] ?? [];
        if (empty($motherboardsOverview)) {
            $this->info('Motherboard overview is empty.');
        }
        $motherboardsSupport = $motherboards['motherboards_support'] ?? [];
        if (empty($motherboardsSupport)) {
            $this->info('Empty motherboard support data.');
        }
        $motherboardsTechspec = $motherboards['motherboards_techspec'] ?? [];
        if (empty($motherboardsTechspec)) {
            $this->info('Empty motherboard techspec data.');
        }

        // get first item from the array
        $motherboardItem = $motherboardItem[0] ?? [];
        if (empty($motherboardItem)) {
            $this->info('No more motherboards to import. Motherboard item is empty.');

            return;
        }

        $this->info('Motherboards data fetched successfully.');

        return [
            'motherboards_item' => $motherboardItem,
            'motherboards_overview' => $motherboardsOverview,
            'motherboards_support' => $motherboardsSupport,
            'motherboards_techspec' => $motherboardsTechspec,
        ];
    }
}
