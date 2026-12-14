<?php

namespace App\Services;

use App\Models\InventoryNotification;
use App\Models\InventorySetting;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\StockBatch;
use App\Models\UsageBatchAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryCalculationService
{
    private ?array $cachedSettings = null;

    public function getSettings(): array
    {
        if ($this->cachedSettings !== null) {
            return $this->cachedSettings;
        }

        $defaults = [
            'service_level' => 0.95,
            'shelf_life_short_max' => 30,
            'shelf_life_long_min' => 90,
            'stockout_threshold' => 2,
            'safety_factor_high' => 1.5,
            'safety_factor_medium' => 1.0,
            'safety_factor_low' => 0.5,
            'low_stock_multiplier' => 1.2,
            'expiry_warn_1_days' => 7,
            'expiry_warn_2_days' => 3,
        ];

        $rows = InventorySetting::query()->pluck('value', 'key')->all();
        $merged = array_merge($defaults, $rows);
        $merged['z_value'] = round($this->normSInv((float) $merged['service_level']), 5);

        $this->cachedSettings = $merged;

        return $merged;
    }

    public function clearSettingsCache(): void
    {
        $this->cachedSettings = null;
    }

    /**
     * Inverse standard normal cumulative distribution (equivalent to Excel NORMSINV).
     * Uses Peter John Acklam's rational approximation.
     */
    public function normSInv(float $p): float
    {
        if ($p <= 0.0 || $p >= 1.0) {
            return 1.64485;
        }

        $a = [-3.969683028665376e+01, 2.209460984245205e+02, -2.759285104469687e+02, 1.383577518672690e+02, -3.066479806614716e+01, 2.506628277459239e+00];
        $b = [-5.447609879822406e+01, 1.615858368580409e+02, -1.556989798598866e+02, 6.680131188771972e+01, -1.328068155288572e+01];
        $c = [-7.784894002430293e-03, -3.223964580411365e-01, -2.400758277161838e+00, -2.549732539343734e+00, 4.374664141464968e+00, 2.938163982698783e+00];
        $d = [7.784695709041462e-03, 3.224671290700398e-01, 2.445134137142996e+00, 3.754408661907416e+00];

        $pLow = 0.02425;
        $pHigh = 1 - $pLow;

        if ($p < $pLow) {
            $q = sqrt(-2 * log($p));
            return ((((($c[0] * $q + $c[1]) * $q + $c[2]) * $q + $c[3]) * $q + $c[4]) * $q + $c[5])
                / (((($d[0] * $q + $d[1]) * $q + $d[2]) * $q + $d[3]) * $q + 1);
        }

        if ($p <= $pHigh) {
            $q = $p - 0.5;
            $r = $q * $q;
            return ((((($a[0] * $r + $a[1]) * $r + $a[2]) * $r + $a[3]) * $r + $a[4]) * $r + $a[5]) * $q
                / ((((($b[0] * $r + $b[1]) * $r + $b[2]) * $r + $b[3]) * $r + $b[4]) * $r + 1);
        }

        $q = sqrt(-2 * log(1 - $p));
        return -((((($c[0] * $q + $c[1]) * $q + $c[2]) * $q + $c[3]) * $q + $c[4]) * $q + $c[5])
            / (((($d[0] * $q + $d[1]) * $q + $d[2]) * $q + $d[3]) * $q + 1);
    }

    public function analyzeMaterial(Material $material, ?array $dailyTotals = null): array
    {
        $settings = $this->getSettings();

        if ($dailyTotals === null) {
            $dailyTotals = MaterialUsage::query()
                ->where('material_id', $material->id)
                ->selectRaw('usage_date, SUM(quantity) as total_qty')
                ->groupBy('usage_date')
                ->pluck('total_qty')
                ->map(fn ($v) => (float) $v)
                ->values()
                ->all();
        }

        $usageDaysCount = count($dailyTotals);
        $avgDailyUsage = $usageDaysCount > 0 ? array_sum($dailyTotals) / $usageDaysCount : null;

        $stdDev = null;
        if ($usageDaysCount >= 2) {
            $varianceSum = 0.0;
            foreach ($dailyTotals as $val) {
                $varianceSum += ($val - $avgDailyUsage) ** 2;
            }
            $stdDev = sqrt($varianceSum / ($usageDaysCount - 1));
        }

        // Kelompok kedaluwarsa (Master_Bahan col N)
        $shelfLife = $material->shelf_life_days;
        if ($shelfLife === null) {
            $expiryGroup = 'Tanpa expiry';
        } elseif ($shelfLife < $settings['shelf_life_short_max']) {
            $expiryGroup = 'Singkat';
        } elseif ($shelfLife <= $settings['shelf_life_long_min']) {
            $expiryGroup = 'Sedang';
        } else {
            $expiryGroup = 'Lama';
        }

        // Prioritas safety stock (Master_Bahan col O)
        if ($expiryGroup === 'Singkat') {
            $safetyPriority = 'Rendah';
            $safetyFactor = (float) $settings['safety_factor_low'];
        } elseif (in_array($expiryGroup, ['Lama', 'Tanpa expiry'], true) && $material->stockout_per_month >= $settings['stockout_threshold']) {
            $safetyPriority = 'Tinggi';
            $safetyFactor = (float) $settings['safety_factor_high'];
        } else {
            $safetyPriority = 'Sedang';
            $safetyFactor = (float) $settings['safety_factor_medium'];
        }

        // Safety Stock (col R) & ROP (col S)
        $leadTime = (int) $material->lead_time_days;
        $safetyStock = null;
        $rop = null;
        if ($stdDev !== null && $leadTime > 0) {
            $safetyStock = round($settings['z_value'] * $stdDev * sqrt($leadTime) * $safetyFactor, 1);
            if ($avgDailyUsage !== null) {
                $rop = round(($avgDailyUsage * $leadTime) + $safetyStock, 1);
            }
        }

        // Active batches & current stock (col T, U, V)
        $batches = $material->relationLoaded('batches')
            ? $material->batches
            : $material->batches()->get();

        $currentStock = (float) $batches->sum('remaining_qty');

        $activeBatches = $batches
            ->filter(fn (StockBatch $b) => $b->remaining_qty > 0)
            ->sortBy(function (StockBatch $b) {
                return [
                    $b->expiry_date === null ? 1 : 0,
                    $b->expiry_date ? $b->expiry_date->format('Y-m-d') : '9999-12-31',
                    $b->entry_date ? $b->entry_date->format('Y-m-d') : '9999-12-31',
                    $b->id,
                ];
            })
            ->values();

        $nearestExpiryBatch = $activeBatches->first(fn (StockBatch $b) => $b->expiry_date !== null);
        $nearestExpiryDate = $nearestExpiryBatch?->expiry_date;
        $daysToExpiry = $nearestExpiryDate ? Carbon::today()->diffInDays($nearestExpiryDate->copy()->startOfDay(), false) : null;

        // Status stok (col W)
        if ($rop === null) {
            $stockStatus = 'DATA BELUM LENGKAP';
        } elseif ($currentStock <= $safetyStock) {
            $stockStatus = 'KRITIS';
        } elseif ($currentStock <= $rop) {
            $stockStatus = 'PESAN ULANG';
        } elseif ($currentStock <= ($rop * $settings['low_stock_multiplier'])) {
            $stockStatus = 'MENIPIS';
        } else {
            $stockStatus = 'AMAN';
        }

        // Status kedaluwarsa (col X)
        if ($daysToExpiry === null) {
            $expiryStatus = '-';
        } elseif ($daysToExpiry < 0) {
            $expiryStatus = 'KEDALUWARSA';
        } elseif ($daysToExpiry <= $settings['expiry_warn_2_days']) {
            $expiryStatus = 'H-3';
        } elseif ($daysToExpiry <= $settings['expiry_warn_1_days']) {
            $expiryStatus = 'H-7';
        } else {
            $expiryStatus = 'OK';
        }

        // Rekomendasi pembelian (Scope #15)
        $recommendedQty = 0;
        if ($rop !== null && in_array($stockStatus, ['KRITIS', 'PESAN ULANG', 'MENIPIS'], true)) {
            $cycleNeed = ($avgDailyUsage ?? 0) * max(3, $leadTime);
            $targetStock = $rop + $cycleNeed;
            $recommendedQty = (int) max(1, ceil($targetStock - $currentStock));
        } elseif ($material->manual_min_stock !== null && $currentStock <= $material->manual_min_stock) {
            $recommendedQty = (int) max(1, ceil(($material->manual_min_stock * 2) - $currentStock));
        }

        return [
            'material' => $material,
            'usage_days_count' => $usageDaysCount,
            'avg_daily_usage' => $avgDailyUsage !== null ? round($avgDailyUsage, 2) : null,
            'std_dev' => $stdDev !== null ? round($stdDev, 2) : null,
            'expiry_group' => $expiryGroup,
            'safety_priority' => $safetyPriority,
            'safety_factor' => $safetyFactor,
            'safety_stock' => $safetyStock,
            'rop' => $rop,
            'current_stock' => round($currentStock, 2),
            'inventory_value' => round($currentStock * (float) $material->reference_price, 2),
            'nearest_expiry_date' => $nearestExpiryDate,
            'days_to_expiry' => $daysToExpiry,
            'stock_status' => $stockStatus,
            'expiry_status' => $expiryStatus,
            'recommended_order_qty' => $recommendedQty,
            'active_batches_fefo' => $activeBatches,
        ];
    }

    public function analyzeAllMaterials(?Collection $materials = null): Collection
    {
        $materials = $materials ?? Material::with(['supplier', 'orderedByUser', 'batches'])->orderBy('code')->get();

        $allDaily = MaterialUsage::query()
            ->selectRaw('material_id, usage_date, SUM(quantity) as total_qty')
            ->groupBy('material_id', 'usage_date')
            ->get()
            ->groupBy('material_id');

        return $materials->map(function (Material $material) use ($allDaily) {
            $dailyTotals = ($allDaily->get($material->id) ?? collect())
                ->pluck('total_qty')
                ->map(fn ($v) => (float) $v)
                ->values()
                ->all();

            return $this->analyzeMaterial($material, $dailyTotals);
        });
    }

    /**
     * Record material usage and deduct batch stock automatically using FEFO order.
     */
    public function recordUsageWithFefo(
        Material $material,
        float $quantity,
        string $usageDate,
        ?string $notes = null,
        ?int $userId = null
    ): MaterialUsage {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah pemakaian harus lebih dari 0.');
        }

        return DB::transaction(function () use ($material, $quantity, $usageDate, $notes, $userId) {
            $batches = StockBatch::query()
                ->where('material_id', $material->id)
                ->where('remaining_qty', '>', 0)
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('expiry_date', 'asc')
                ->orderBy('entry_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $totalAvailable = (float) $batches->sum('remaining_qty');
            if ($totalAvailable + 0.0001 < $quantity) {
                throw new InvalidArgumentException(
                    "Stok {$material->name} tidak mencukupi. Tersedia: {$totalAvailable} {$material->unit}, diminta: {$quantity} {$material->unit}."
                );
            }

            $usage = MaterialUsage::create([
                'material_id' => $material->id,
                'usage_date' => $usageDate,
                'quantity' => $quantity,
                'notes' => $notes,
                'recorded_by' => $userId,
            ]);

            $remainingToDeduct = $quantity;
            foreach ($batches as $batch) {
                if ($remainingToDeduct <= 0.0001) {
                    break;
                }

                $take = min((float) $batch->remaining_qty, $remainingToDeduct);
                $batch->remaining_qty = round((float) $batch->remaining_qty - $take, 2);
                $batch->save();

                UsageBatchAllocation::create([
                    'material_usage_id' => $usage->id,
                    'stock_batch_id' => $batch->id,
                    'quantity_taken' => round($take, 2),
                ]);

                $remainingToDeduct = round($remainingToDeduct - $take, 4);
            }

            $this->syncNotifications();

            return $usage->load('allocations.batch');
        });
    }

    /**
     * Synchronize active notifications according to Petunjuk rules.
     */
    public function syncNotifications(): int
    {
        $settings = $this->getSettings();
        $analyses = $this->analyzeAllMaterials();
        $activeSignatures = [];
        $createdOrActive = 0;

        foreach ($analyses as $item) {
            /** @var Material $mat */
            $mat = $item['material'];
            $stockStatus = $item['stock_status'];
            $orderNote = $mat->order_status === 'ORDERED' ? ' (Status: Sudah dipesan oleh Purchasing)' : '';

            // 1. Stock status notifications
            if (in_array($stockStatus, ['KRITIS', 'PESAN ULANG', 'MENIPIS'], true)) {
                $alertType = $stockStatus === 'PESAN ULANG' ? 'PESAN_ULANG' : $stockStatus;
                $severity = $stockStatus === 'KRITIS' ? 'danger' : ($stockStatus === 'PESAN ULANG' ? 'warning' : 'info');
                $targetRoles = match ($stockStatus) {
                    'KRITIS' => ['owner', 'admin', 'purchasing', 'barista'],
                    'PESAN ULANG' => ['owner', 'admin', 'purchasing'],
                    'MENIPIS' => ['admin', 'barista'],
                };

                $title = match ($stockStatus) {
                    'KRITIS' => "Stok KRITIS: {$mat->name} ({$mat->code})",
                    'PESAN ULANG' => "Perlu Pesan Ulang: {$mat->name} ({$mat->code})",
                    'MENIPIS' => "Stok Menipis: {$mat->name} ({$mat->code})",
                };

                $message = "Sisa stok {$item['current_stock']} {$mat->unit} (Safety Stock: {$item['safety_stock']}, ROP: {$item['rop']})."
                    . ($item['recommended_order_qty'] > 0 ? " Rekomendasi beli: {$item['recommended_order_qty']} {$mat->unit}." : '')
                    . $orderNote;

                $this->upsertActiveNotification($mat->id, null, $alertType, $severity, $targetRoles, $title, $message);
                $activeSignatures[] = "{$mat->id}:0:{$alertType}";
                $createdOrActive++;
            }

            // 2. Batch expiry notifications (H-7, H-3, KEDALUWARSA)
            foreach ($item['active_batches_fefo'] as $batch) {
                if (!$batch->expiry_date) {
                    continue;
                }
                $daysLeft = Carbon::today()->diffInDays($batch->expiry_date->copy()->startOfDay(), false);

                $expType = null;
                $severity = 'warning';
                if ($daysLeft < 0) {
                    $expType = 'KEDALUWARSA';
                    $severity = 'danger';
                } elseif ($daysLeft <= $settings['expiry_warn_2_days']) {
                    $expType = 'H_3';
                    $severity = 'danger';
                } elseif ($daysLeft <= $settings['expiry_warn_1_days']) {
                    $expType = 'H_7';
                    $severity = 'warning';
                }

                if ($expType !== null) {
                    $expLabel = $expType === 'KEDALUWARSA'
                        ? 'KEDALUWARSA'
                        : ($expType === 'H_3' ? "Mendekati Kedaluwarsa (H-{$daysLeft})" : "Peringatan Kedaluwarsa (H-{$daysLeft})");

                    $title = "{$expLabel}: {$mat->name} - Batch {$batch->batch_number}";
                    $message = "Batch {$batch->batch_number} tersisa {$batch->remaining_qty} {$mat->unit}, tanggal kedaluwarsa {$batch->expiry_date->format('d/m/Y')}. "
                        . ($expType === 'KEDALUWARSA' ? 'Segera tindak lanjuti / catat sebagai waste.' : 'Prioritaskan penggunaan sesuai metode FEFO.');

                    $this->upsertActiveNotification(
                        $mat->id,
                        $batch->id,
                        $expType,
                        $severity,
                        ['owner', 'admin', 'barista'],
                        $title,
                        $message
                    );
                    $activeSignatures[] = "{$mat->id}:{$batch->id}:{$expType}";
                    $createdOrActive++;
                }
            }
        }

        // Resolve any previously active notifications that are no longer triggered
        $openAlerts = InventoryNotification::query()->where('is_resolved', false)->get();
        foreach ($openAlerts as $alert) {
            $sig = ($alert->material_id ?? 0) . ':' . ($alert->stock_batch_id ?? 0) . ':' . $alert->alert_type;
            if (!in_array($sig, $activeSignatures, true)) {
                $alert->update([
                    'is_resolved' => true,
                    'resolved_at' => now(),
                ]);
            }
        }

        return $createdOrActive;
    }

    private function upsertActiveNotification(
        ?int $materialId,
        ?int $batchId,
        string $alertType,
        string $severity,
        array $targetRoles,
        string $title,
        string $message
    ): void {
        $existing = InventoryNotification::query()
            ->where('material_id', $materialId)
            ->where('stock_batch_id', $batchId)
            ->where('alert_type', $alertType)
            ->where('is_resolved', false)
            ->first();

        if ($existing) {
            $existing->update([
                'severity' => $severity,
                'target_roles' => $targetRoles,
                'title' => $title,
                'message' => $message,
            ]);
        } else {
            InventoryNotification::create([
                'material_id' => $materialId,
                'stock_batch_id' => $batchId,
                'alert_type' => $alertType,
                'severity' => $severity,
                'target_roles' => $targetRoles,
                'title' => $title,
                'message' => $message,
                'is_resolved' => false,
            ]);
        }
    }
}
