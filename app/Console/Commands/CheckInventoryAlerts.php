<?php

namespace App\Console\Commands;

use App\Services\InventoryCalculationService;
use Illuminate\Console\Command;

class CheckInventoryAlerts extends Command
{
    protected $signature = 'inventra:check-alerts';
    protected $description = 'Menjalankan pemeriksaan stok (ROP/Safety Stock) dan tanggal kedaluwarsa (H-7, H-3, Kedaluwarsa) serta memperbarui notifikasi';

    public function handle(InventoryCalculationService $service): int
    {
        $count = $service->syncNotifications();
        $this->info("Pemeriksaan selesai. Total notifikasi aktif: {$count}");

        return self::SUCCESS;
    }
}
