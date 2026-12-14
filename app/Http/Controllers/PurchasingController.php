<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Services\InventoryCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchasingController extends Controller
{
    public function index(InventoryCalculationService $calc): View
    {
        $analyses = $calc->analyzeAllMaterials();

        // Filter bahan yang perlu perhatian purchasing (KRITIS, PESAN ULANG, MENIPIS, atau sudah ditandai ORDERED)
        $recommendations = $analyses->filter(function ($item) {
            return in_array($item['stock_status'], ['KRITIS', 'PESAN ULANG', 'MENIPIS'], true)
                || $item['recommended_order_qty'] > 0
                || $item['material']->order_status === 'ORDERED';
        })->sortBy(function ($item) {
            $rank = match ($item['stock_status']) {
                'KRITIS' => 1,
                'PESAN ULANG' => 2,
                'MENIPIS' => 3,
                default => 4,
            };
            return [$rank, $item['material']->code];
        })->values();

        // Juga tampilkan daftar bahan yang datanya belum lengkap sebagai catatan untuk Admin/Purchasing
        $incompleteMaterials = $analyses->where('stock_status', 'DATA BELUM LENGKAP')->values();

        $totalEstimatedCost = (float) $recommendations->sum(function ($item) {
            return $item['recommended_order_qty'] * (float) $item['material']->reference_price;
        });

        return view('purchasing.index', compact('recommendations', 'incompleteMaterials', 'totalEstimatedCost'));
    }

    public function toggleOrderStatus(Request $request, Material $material, InventoryCalculationService $calc): RedirectResponse
    {
        if ($material->order_status === 'ORDERED') {
            $material->update([
                'order_status' => 'NONE',
                'ordered_at' => null,
                'ordered_by' => null,
                'order_notes' => null,
            ]);
            $msg = "Status pemesanan {$material->name} dikembalikan menjadi Belum Dipesan.";
        } else {
            $material->update([
                'order_status' => 'ORDERED',
                'ordered_at' => now(),
                'ordered_by' => $request->user()->id,
                'order_notes' => $request->input('order_notes', 'Sudah dipesan ke supplier oleh Purchasing.'),
            ]);
            $msg = "{$material->name} ditandai Sudah Dipesan (menunggu barang masuk).";
        }

        $calc->syncNotifications();

        return redirect()->route('purchasing.index')->with('success', $msg);
    }
}
