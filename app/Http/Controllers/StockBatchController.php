<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Services\InventoryCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockBatchController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $onlyAvailable = $request->boolean('available');

        $batches = StockBatch::with(['material', 'supplier', 'creator'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('material', fn ($m) => $m->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
            })
            ->when($onlyAvailable, fn ($q) => $q->where('remaining_qty', '>', 0))
            ->orderByRaw('CASE WHEN remaining_qty > 0 THEN 0 ELSE 1 END ASC')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiry_date', 'asc')
            ->orderByDesc('entry_date')
            ->paginate(25)
            ->withQueryString();

        $materials = Material::with('supplier')->orderBy('code')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('batches.index', compact('batches', 'materials', 'suppliers', 'search', 'onlyAvailable'));
    }

    public function store(Request $request, InventoryCalculationService $calc): RedirectResponse
    {
        $validated = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'batch_number' => ['required', 'string', 'max:64'],
            'entry_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'initial_qty' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ], [
            'material_id.required' => 'Pilih bahan baku terlebih dahulu.',
            'batch_number.required' => 'Nomor batch wajib diisi.',
            'initial_qty.min' => 'Jumlah barang masuk harus lebih dari 0.',
        ]);

        $material = Material::findOrFail($validated['material_id']);

        // Auto-hitung perkiraan tanggal kedaluwarsa jika kosong namun bahan punya shelf_life_days
        if (empty($validated['expiry_date']) && $material->shelf_life_days) {
            $validated['expiry_date'] = \Carbon\Carbon::parse($validated['entry_date'])
                ->addDays($material->shelf_life_days)
                ->format('Y-m-d');
        }

        StockBatch::create([
            'material_id' => $material->id,
            'supplier_id' => $validated['supplier_id'] ?? $material->supplier_id,
            'batch_number' => $validated['batch_number'],
            'entry_date' => $validated['entry_date'],
            'expiry_date' => $validated['expiry_date'] ?? null,
            'initial_qty' => $validated['initial_qty'],
            'remaining_qty' => $validated['initial_qty'],
            'unit_price' => $validated['unit_price'] ?? $material->reference_price,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        // Reset status "Sudah Dipesan" jika barang sudah datang (Risiko #6 Project Charter)
        if ($material->order_status === 'ORDERED') {
            $material->update([
                'order_status' => 'NONE',
                'ordered_at' => null,
                'ordered_by' => null,
                'order_notes' => null,
            ]);
        }

        $calc->syncNotifications();

        return redirect()->route('batches.index')->with('success', "Barang masuk batch {$validated['batch_number']} untuk {$material->name} berhasil dicatat.");
    }
}
