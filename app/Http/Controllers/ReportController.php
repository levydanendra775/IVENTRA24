<?php

namespace App\Http\Controllers;

use App\Models\MaterialUsage;
use App\Models\StockOpname;
use App\Services\InventoryCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, InventoryCalculationService $calc): View
    {
        $analyses = $calc->analyzeAllMaterials();

        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 14, 30, 60, 90], true)) {
            $days = 30;
        }

        $totalInventoryValue = (float) $analyses->sum('inventory_value');
        $totalActiveStockItems = $analyses->where('current_stock', '>', 0)->count();

        // Tren pemakaian harian
        $usageTrends = MaterialUsage::with('material')
            ->selectRaw('usage_date, SUM(quantity) as total_qty')
            ->groupBy('usage_date')
            ->orderBy('usage_date', 'desc')
            ->limit($days)
            ->get()
            ->sortBy('usage_date')
            ->values();

        // Pemakaian per bahan (top 15)
        $usageByMaterial = MaterialUsage::with('material')
            ->selectRaw('material_id, SUM(quantity) as total_qty, COUNT(DISTINCT usage_date) as active_days')
            ->groupBy('material_id')
            ->orderByDesc('total_qty')
            ->limit(15)
            ->get();

        // Laporan stockout
        $stockoutRanking = $analyses
            ->filter(fn ($a) => $a['material']->stockout_per_month > 0)
            ->sortByDesc(fn ($a) => $a['material']->stockout_per_month)
            ->values();

        // Laporan Waste
        $wasteLogs = StockOpname::with(['material', 'batch', 'recorder'])
            ->whereIn('reason', ['KEDALUWARSA', 'RUSAK', 'HILANG'])
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->get();

        $totalWasteQty = (float) $wasteLogs->sum(fn ($w) => abs($w->difference));
        $totalWasteValue = (float) $wasteLogs->sum('waste_value');

        // Rekomendasi pembelian
        $purchaseRecommendations = $analyses->filter(function ($item) {
            return in_array($item['stock_status'], ['KRITIS', 'PESAN ULANG', 'MENIPIS'], true)
                || $item['recommended_order_qty'] > 0;
        })->values();

        return view('reports.index', compact(
            'analyses',
            'days',
            'totalInventoryValue',
            'totalActiveStockItems',
            'usageTrends',
            'usageByMaterial',
            'stockoutRanking',
            'wasteLogs',
            'totalWasteQty',
            'totalWasteValue',
            'purchaseRecommendations'
        ));
    }

    public function exportCsv(InventoryCalculationService $calc): StreamedResponse
    {
        $analyses = $calc->analyzeAllMaterials();
        $filename = 'laporan_persediaan_a24_warkop_' . Carbon::now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($analyses) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Kode',
                'Nama Bahan',
                'Satuan',
                'Supplier',
                'Lead Time (hari)',
                'Shelf Life (hari)',
                'Stockout/Bulan',
                'Rata-rata Pemakaian/Hari',
                'Std Deviasi',
                'Safety Stock',
                'ROP',
                'Stok Saat Ini',
                'Harga Acuan (Rp)',
                'Nilai Persediaan (Rp)',
                'Kedaluwarsa Terdekat',
                'Status Stok',
                'Status Kedaluwarsa',
                'Rekomendasi Beli',
            ]);

            foreach ($analyses as $a) {
                $m = $a['material'];
                fputcsv($handle, [
                    $m->code,
                    $m->name,
                    $m->unit,
                    $m->supplier?->name ?? '-',
                    $m->lead_time_days,
                    $m->shelf_life_days ?? '-',
                    $m->stockout_per_month,
                    $a['avg_daily_usage'] ?? '-',
                    $a['std_dev'] ?? '-',
                    $a['safety_stock'] ?? '-',
                    $a['rop'] ?? '-',
                    $a['current_stock'],
                    $m->reference_price,
                    $a['inventory_value'],
                    $a['nearest_expiry_date']?->format('Y-m-d') ?? '-',
                    $a['stock_status'],
                    $a['expiry_status'],
                    $a['recommended_order_qty'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
