<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Cpu;
use App\Models\Motherboard;

class SyncCPUs extends Command
{
    protected $signature = 'app:sync-cpus';
    protected $description = 'Sync CPUs with their compatible motherboards';

    public function handle()
    {
        $this->info('▶ Starting CPU synchronization...');

        // $this->syncCpusFromSupport();
        // $this->syncCpuMotherboardRelationships();

        $this->info('✅ CPU synchronization completed successfully.');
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
                    'core'        => isset($data['Core']) ? (int) $data['Core'] : null,
                    'frequency'   => $data['Frequency'] ?? null,
                    'processor'   => $data['Processor'] ?? null,
                    'wattage'     => $data['Wattage'] ?? null,
                    'data'        => $data,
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
}
