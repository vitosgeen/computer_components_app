<?php

namespace App\Console\Commands;

use App\Models\Cpu;
use App\Models\Motherboard;
use App\Services\MotherboardAttributeService;
use App\Services\MotherboardTechspecService;
use App\Services\TechspecParserService;
use Illuminate\Console\Command;

class SyncCPUs extends Command
{
    protected $signature = 'app:sync-cpus';

    protected $description = 'Sync CPUs with their compatible motherboards';

    public static $cntDefinedSockets = 0;

    public static $cpuDataKeysTypes = [];

    private $_motherboardAttributeService;

    private $_motherboardTechspecService;

    private $_techspecParserService;

    public function __construct(
        MotherboardAttributeService $motherboardAttributeService,
        MotherboardTechspecService $motherboardTechspecService,
        TechspecParserService $techspecParserService
    ) {
        parent::__construct();
        $this->_motherboardAttributeService = $motherboardAttributeService;
        $this->_motherboardTechspecService = $motherboardTechspecService;
        $this->_techspecParserService = $techspecParserService;
    }

    public function handle(
        MotherboardAttributeService $service,
        MotherboardTechspecService $techspecService,
        TechspecParserService $techspecParserService
    ) {
        $this->info('▶ Starting CPU synchronization...');
        $totalMotherboards = 0;
        $cntDefinedSockets = 0;

        // $this->syncCpusFromSupport();
        // $this->syncCpuMotherboardRelationships();
        \App\Models\Motherboard::chunk(100, function ($motherboards) use (
            &$cntDefinedSockets, &$totalMotherboards) {
            foreach ($motherboards as $mb) {
                // check manufacturer
                if ($mb->manufacturer_id !== 2) { // only ASUS for now
                    // continue;
                }
                $totalMotherboards++;
                $this->info("Processing Motherboard ID: {$mb->id} - {$mb->title}");
                // $this->defineSocketForMotherboard($mb, []);
                $this->retriveCpusFromSupports($mb);
            }
        });

        $this->info('✅ CPU synchronization completed successfully.');
        $this->info('Total motherboards with defined sockets: '.self::$cntDefinedSockets);
        $this->info("Total motherboards processed: {$totalMotherboards}");
        $this->info('Different CPU data structures found: '.count(self::$cpuDataKeysTypes));
        foreach (self::$cpuDataKeysTypes as $key => $structure) {
            $this->info('KEY: '.$key);
        }
    }

    private function dataIndexKeyBuilder(array $data): string
    {
        $dataKeys = array_keys($data);

        // $dataKeys to index for array with concatenated values
        return implode('|', $dataKeys);
    }

    /**
     * Retrive CPUs from motherboard_supports and link them to the motherboard
     */
    private function retriveCpusFromSupports(Motherboard $motherboard)
    {
        $supports = \App\Models\MotherboardSupport::where('mb_item_id', $motherboard->id)
            ->where('type', 'cpu')
            ->get();

        foreach ($supports as $support) {
            $data = $support->data;
            $dataKeysIndex = $this->dataIndexKeyBuilder($data);
            if (! isset(self::$cpuDataKeysTypes[$dataKeysIndex])) {
                self::$cpuDataKeysTypes[$dataKeysIndex] = array_keys($data);
                $this->info('  New CPU data structure found: '.$dataKeysIndex);
            }

            $mappedCpuData = $this->mapCpuDataToAttributes($data);
            if (! empty($mappedCpuData)) {
                $cpu = Cpu::updateOrCreate(
                    [
                        'cpu_no' => $mappedCpuData['cpu_no'] ?? null,
                    ],
                    [
                        'custom_name' => $mappedCpuData['custom_name'] ?? null,
                        'core' => isset($mappedCpuData['core']) ? (int) $mappedCpuData['core'] : null,
                        'frequency' => $mappedCpuData['frequency'] ?? null,
                        'processor' => $mappedCpuData['processor'] ?? null,
                        'wattage' => $mappedCpuData['wattage'] ?? null,
                        'data' => $data,
                    ]
                );
                // Привʼязка CPU до конкретної материнської плати
                if ($motherboard) {
                    $cpu->motherboards()->syncWithoutDetaching([$motherboard->id]);
                }
            }

            // if (isset($data['CPU'])) {
            //     dd($data);
            // }
            // $cpu = Cpu::updateOrCreate(
            //     [
            //         'cpu_no' => $data['CPU No.'] ?? null,
            //     ],
            //     [
            //         'custom_name' => $data['Processor'] ?? null,
            //         'core'        => isset($data['Core']) ? (int) $data['Core'] : null,
            //         'frequency'   => $data['Frequency'] ?? null,
            //         'processor'   => $data['Processor'] ?? null,
            //         'wattage'     => $data['Wattage'] ?? null,
            //         'data'        => $data,
            //     ]
            // );

            // // Привʼязка CPU до конкретної материнської плати
            // $motherboard = Motherboard::find($support->mb_item_id);
            // if ($motherboard) {
            //     $cpu->motherboards()->syncWithoutDetaching([$motherboard->id]);
            // }
        }
    }

    /**
     * Define socket for motherboard by its techspecs
     */
    private function defineSocketForMotherboard(Motherboard $motherboard, array $techSpecs): void
    {
        // Get tech specs from the motherboard
        $techSpecs = $this->_motherboardTechspecService->getTechspecsByMotherboardId($motherboard->id);
        if (empty($techSpecs)) {
            $this->warn("No tech specs found for Motherboard ID: {$motherboard->id}");

            return;
        }
        $socket = null;
        $socket = $this->_techspecParserService->findSocket($techSpecs);
        if ($socket) {
            self::$cntDefinedSockets++;
            $this->alert("  Found socket: {$socket}");
            // $motherboard->socket = $socket;
            // $motherboard->save();
        } else {
            $this->warn("No socket found in tech specs for Motherboard ID: {$motherboard->id}");

            return;
        }
    }

    /**
     * Створює або оновлює CPU з таблиці motherboard_supports
     */
    private function syncCpusFromSupport()
    {
        $this->info('→ Importing CPUs from motherboard_supports...');

        $supports = \App\Models\MotherboardSupport::where('type', 'cpu')->get();

        foreach ($supports as $support) {
            $data = $support->data;

            $cpu = Cpu::updateOrCreate(
                [
                    'cpu_no' => $data['CPU No.'] ?? null,
                ],
                [
                    'custom_name' => $data['Processor'] ?? null,
                    'core' => isset($data['Core']) ? (int) $data['Core'] : null,
                    'frequency' => $data['Frequency'] ?? null,
                    'processor' => $data['Processor'] ?? null,
                    'wattage' => $data['Wattage'] ?? null,
                    'data' => $data,
                ]
            );

            // Привʼязка CPU до конкретної материнської плати
            $motherboard = Motherboard::find($support->mb_item_id);
            if ($motherboard) {
                $cpu->motherboards()->syncWithoutDetaching([$motherboard->id]);
            }
        }

        $this->info('✔ CPUs imported and linked to motherboards.');
    }

    /**
     * Додаткова перевірка сумісності CPU ↔ Motherboard (якщо треба)
     */
    private function syncCpuMotherboardRelationships()
    {
        $this->info('→ Syncing CPU and motherboard relationships (validation step)...');

        $cpus = Cpu::all();
        $motherboards = Motherboard::all();

        foreach ($cpus as $cpu) {
            foreach ($motherboards as $motherboard) {
                if ($this->areCompatible($cpu, $motherboard)) {
                    $cpu->motherboards()->syncWithoutDetaching([$motherboard->id]);
                }
            }
        }
    }

    private function areCompatible(Cpu $cpu, Motherboard $motherboard): bool
    {
        return $cpu->socket === $motherboard->socket;
    }

    private function mapCpuDataToAttributes(array $data): array
    {
        // KEY: |CPU No.|Core|Frequency|L3|Processor|Stepping|Validated since BIOS|Wattage
        // KEY: |CPU No.|Core|ECC-DIMM support|Frequency|L3|Processor|Stepping|Validated since BIOS|Wattage
        // KEY: CPU|Note|Validated since BIOS|Validated since PCB
        // KEY: Bootable since BIOS|Cache|Core|Family|Frequency|Number|Power|Socket|Validated BIOS
        // KEY: |Cache|Core|FSB|Family|Frequency|Number|Power|Socket|Validated BIOS
        // KEY: Cache|Core|Family|Frequency|Number|Power|Socket|Validated BIOS
        // KEY: |CPU Rev.|Core|Family|Frequency|L2 Cache|L3 Cache|Model|Power|Socket
        // KEY: CPU Rev.|Cache|Core|Family|Frequency|Model|Power|Socket|Validated BIOS
        // KEY: |Cache|Core|Family|Frequency|Model|Power|Socket
        // KEY: Cache|Core|FSB|Family|Frequency|Number|Power|Socket|Validated BIOS
        // KEY: Bootable since BIOS|Cache|Core|Family|Frequency|Model|Power|Socket|Validated BIOS
        // KEY: Bootable since BIOS|CPU Rev.|Core|Family|Frequency|L2 Cache|L3 Cache|Model|Power|Socket|Validated BIOS
        // KEY: Bootable since BIOS|CPU Rev.|Cache|Core|Family|Frequency|Model|Power|Socket|Validated BIOS
        // KEY: CPU No|CPU Speed|Core Name|FSB|GPU|L2|L3|Processor|Result|Stepping|Wattage
        // KEY: BCLK|CPU Model|Core Name|Frequency|GPU Info.|L3 Cache|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: BCLK|CPU Model|Core Name|Frequency|GPU Info.|L3Cache|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: CPU Model|Core Name|Cores/ Thread|Frequency|GPU Info.|L2 Cache|L3 Cache|Process|Since BIOS Version|Vendor|Wattage
        // KEY: CPU Model|Core Name|Cores/ Thread|Frequency|GPU Info.|L2Cache|L3Cache|Process|Since BIOS Version|Vendor|Wattage
        // KEY: BCLK|CPU Model|Core Name|Frequency|GPU Info.|L3Cache|Process|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: CPU Model|Core Name|Cores/ Thread|Frequency|GPU Info.|L2Cache|L3Cache|Process|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: CPU Model|Core Name|Frequency|L3Cache|Process|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: CPU Model|Core Name|Cores/ Thread|Frequency|L2Cache|L3Cache|Process|Since BIOS Version|Vendor|Wattage
        // KEY: BCLK|CPU Model|Core Name|Frequency|L3Cache|Process|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: CPU Model|Core Name|Frequency|GPU Info.|L2Cache|L3Cache|Process|Since BIOS Version|Stepping|Vendor|Wattage
        // KEY: core name|frequency|gpu frequency|processor|processor model|since bios version|socket|watts
        if (empty($data)) {
            return [];
        }

        // check keys in data
        // switch (true) {
        //     case

        return [];
    }
}
