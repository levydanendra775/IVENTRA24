<?php

namespace App\Http\Controllers;

use App\Models\StockBatch;
use App\Models\StockOpname;
use App\Services\InventoryCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        $batches = StockBatch::with('material')
            ->orderByRaw('CASE WHEN remaining_qty > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('expiry_date', 'asc')
            ->get();

        $expiredBatches = StockBatch::with('material')
            ->where('remaining_qty', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', Carbon::today())
            ->orderBy('expiry_date')
            ->get();

        $opnames = StockOpname::with(['material', 'batch', 'recorder'])
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->paginate(25);

        $totalWasteValue = (float) StockOpname::whereIn('reason', ['KEDALUWARSA', 'RUSAK', 'HILANG'])->sum('waste_value');

        return view('opnames.index', compact('batches', 'expiredBatches', 'opnames', 'totalWasteValue'));
    }

    public function store(Request $request, InventoryCalculationService $calc): RedirectResponse
    {
        $validated = $request->validate([
            'stock_batch_id' => ['required', 'exists:stock_batches,id'],
            'opname_date' => ['required', 'date'],
            'physical_qty' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'in:PENYESUAIAN,KEDALUWARSA,RUSAK,HILANG'],
            'notes' => ['nullable', 'string'],
        ], [
            'stock_batch_id.required' => 'Pilih batch yang akan di-opname.',
            'physical_qty.min' => 'Stok fisik tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $batch = StockBatch::with('material')->lockForUpdate()->findOrFail($validated['stock_batch_id']);
            $systemQty = (float) $batch->remaining_qty;
            $physicalQty = (float) $validated['physical_qty'];
            $difference = round($physicalQty - $systemQty, 2);

            $wasteValue = 0;
            if ($difference < 0 && in_array($validated['reason'], ['KEDALUWARSA', 'RUSAK', 'HILANG'], true)) {
                $unitPrice = (float) ($batch->unit_price ?? $batch->material->reference_price ?? 0);
                $wasteValue = round(abs($difference) * $unitPrice, 2);
            }

            StockOpname::create([
                'material_id' => $batch->material_id,
                'stock_batch_id' => $batch->id,
                'opname_date' => $validated['opname_date'],
                'system_qty' => $systemQty,
                'physical_qty' => $physicalQty,
                'difference' => $difference,
                'reason' => $validated['reason'],
                'waste_value' => $wasteValue,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            // Update sisa stok batch (dan initial_qty jika batch awal opname masih 0)
            if ($batch->initial_qty == 0 && $physicalQty > 0) {
                $batch->initial_qty = $physicalQty;
            }
            $batch->remaining_qty = $physicalQty;
            $batch->save();
        });

        $calc->syncNotifications();

        return redirect()->route('opnames.index')->with('success', 'Stock opname berhasil disimpan dan stok batch diperbarui.');
    }

    public function disposeExpired(Request $request, StockBatch $batch, InventoryCalculationService $calc): RedirectResponse
    {
        if ($batch->remaining_qty <= 0) {
            return back()->withErrors(['batch' => 'Batch ini sudah memiliki sisa stok 0.']);
        }

        DB::transaction(function () use ($batch, $request) {
            $locked = StockBatch::with('material')->lockForUpdate()->findOrFail($batch->id);
            $systemQty = (float) $locked->remaining_qty;
            $unitPrice = (float) ($locked->unit_price ?? $locked->material->reference_price ?? 0);

            StockOpname::create([
                'material_id' => $locked->material_id,
                'stock_batch_id' => $locked->id,
                'opname_date' => Carbon::today()->format('Y-m-d'),
                'system_qty' => $systemQty,
                'physical_qty' => 0,
                'difference' => -$systemQty,
                'reason' => 'KEDALUWARSA',
                'waste_value' => round($systemQty * $unitPrice, 2),
                'notes' => "Pembuangan otomatis batch kedaluwarsa ({$locked->batch_number}).",
                'recorded_by' => $request->user()->id,
            ]);

            $locked->remaining_qty = 0;
            $locked->save();
        });

        $calc->syncNotifications();

        return redirect()->route('opnames.index')->with('success', "Batch {$batch->batch_number} dicatat sebagai waste kedaluwarsa.");
    }
}
