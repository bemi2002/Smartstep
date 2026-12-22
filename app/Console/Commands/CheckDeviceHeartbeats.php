<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\AlertService;
use Illuminate\Console\Command;

class CheckDeviceHeartbeats extends Command
{
    protected $signature = 'devices:check-heartbeats';
    protected $description = 'Create device_disconnected alerts for devices that have not sent heartbeats for 10+ minutes.';

    public function handle(): int
    {
        $devices = Device::whereNotNull('patient_id')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '<', now()->subMinutes(10))
            ->get();

        $created = 0;

        foreach ($devices as $device) {
            $before = \App\Models\Alert::where('type', 'device_disconnected')
                ->where('created_at', '>=', now()->subMinutes(AlertService::COOLDOWN_MINUTES))
                ->count();

            AlertService::checkDeviceHeartbeat($device);

            $after = \App\Models\Alert::where('type', 'device_disconnected')
                ->where('created_at', '>=', now()->subMinutes(AlertService::COOLDOWN_MINUTES))
                ->count();

            if ($after > $before) {
                $created++;
            }
        }

        $this->info("Checked {$devices->count()} stale device(s). Created {$created} alert(s).");
        return self::SUCCESS;
    }
}