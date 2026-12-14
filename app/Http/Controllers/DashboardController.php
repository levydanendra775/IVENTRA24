<?php

namespace App\Http\Controllers;

use App\Models\InventoryNotification;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\StockOpname;
use App\Services\InventoryCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, InventoryCalculationService $calc): View
    {
        $user = $request->user();
        $analyses = $calc->analyzeAllMaterials();

        $statusCounts = [
            'KRITIS' => $analyses->where('stock_status', 'KRITIS')->count(),
            'PESAN ULANG' => $analyses->where('stock_status', 'PESAN ULANG')->count(),
            'MENIPIS' => $analyses->where('stock_status', 'MENIPIS')->count(),
            'AMAN' => $analyses->where('stock_status', 'AMAN')->count(),
            'DATA BELUM LENGKAP' => $analyses->where('stock_status', 'DATA BELUM LENGKAP')->count(),
        ];

        $expiryCounts = [
            'KEDALUWARSA' => $analyses->where('expiry_status', 'KEDALUWARSA')->count(),
            'H-3' => $analyses->where('expiry_status', 'H-3')->count(),
            'H-7' => $analyses->where('expiry_status', 'H-7')->count(),
        ];

        $totalInventoryValue = (float) $analyses->sum('inventory_value');
        $totalMaterials = $analyses->count();
        $materialsWithStock = $analyses->where('current_stock', '>', 0)->count();

        // Waste total (30 hari terakhir & keseluruhan)
        $wasteTotalValue = (float) StockOpname::query()
            ->whereIn('reason', ['KEDALUWARSA', 'RUSAK', 'HILANG'])
            ->sum('waste_value');

        $wasteMonthValue = (float) StockOpname::query()
            ->whereIn('reason', ['KEDALUWARSA', 'RUSAK', 'HILANG'])
            ->where('opname_date', '>=', Carbon::now()->subDays(30))
            ->sum('waste_value');

        // Tren pemakaian harian (14 hari data terakhir yang ada)
        $usageTrendRaw = MaterialUsage::query()
            ->selectRaw('usage_date, SUM(quantity) as total_qty')
            ->groupBy('usage_date')
            ->orderBy('usage_date', 'desc')
            ->limit(14)
            ->get()
            ->sortBy('usage_date')
            ->values();

        $usageTrendLabels = $usageTrendRaw->map(fn ($r) => Carbon::parse($r->usage_date)->format('d M'))->values();
        $usageTrendValues = $usageTrendRaw->map(fn ($r) => (float) $r->total_qty)->values();

        // Top 8 Frekuensi Stockout
        $topStockouts = $analyses
            ->sortByDesc(fn ($a) => $a['material']->stockout_per_month)
            ->take(8)
            ->values();

        // Top 8 Nilai Persediaan
        $topValues = $analyses
            ->filter(fn ($a) => $a['inventory_value'] > 0)
            ->sortByDesc('inventory_value')
            ->take(8)
            ->values();

        // Priority items needing attention
        $urgentItems = $analyses
            ->filter(fn ($a) => in_array($a['stock_status'], ['KRITIS', 'PESAN ULANG', 'MENIPIS'], true)
                || in_array($a['expiry_status'], ['KEDALUWARSA', 'H-3', 'H-7'], true))
            ->sortBy(function ($a) {
                $priority = match ($a['stock_status']) {
                    'KRITIS' => 1,
                    'PESAN ULANG' => 2,
                    'MENIPIS' => 3,
                    default => 4,
                };
                return [$priority, $a['days_to_expiry'] ?? 9999];
            })
            ->take(10)
            ->values();

        // Active notifications for current role
        $roleNotifications = InventoryNotification::query()
            ->with(['material', 'batch'])
            ->where('is_resolved', false)
            ->get()
            ->filter(fn ($n) => in_array($user->role, $n->target_roles ?? [], true) || $user->role === 'owner')
            ->sortByDesc('created_at')
            ->take(6)
            ->values();

        // FEFO next batches (for Barista & Admin)
        $fefoPriorities = $analyses
            ->filter(fn ($a) => $a['active_batches_fefo']->isNotEmpty())
            ->sortBy(fn ($a) => $a['days_to_expiry'] ?? 9999)
            ->take(8)
            ->values();

        return view('dashboard.index', compact(
            'user',
            'statusCounts',
            'expiryCounts',
            'totalInventoryValue',
            'totalMaterials',
            'materialsWithStock',
            'wasteTotalValue',
            'wasteMonthValue',
            'usageTrendLabels',
            'usageTrendValues',
            'topStockouts',
            'topValues',
            'urgentItems',
            'roleNotifications',
            'fefoPriorities'
        ));
    }
}
