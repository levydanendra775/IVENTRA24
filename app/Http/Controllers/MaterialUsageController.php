<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialUsage;
use App\Services\InventoryCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class MaterialUsageController extends Controller
{
    public function index(Request $request, InventoryCalculationService $calc): View
    {
        $analyses = $calc->analyzeAllMaterials();
        $materialsWithStock = $analyses->filter(fn ($a) => $a['current_stock'] > 0)->values();

        $usages = MaterialUsage::with(['material', 'recorder', 'allocations.batch'])
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('usages.index', compact('analyses', 'materialsWithStock', 'usages'));
    }

    public function store(Request $request, InventoryCalculationService $calc): RedirectResponse
    {
        $validated = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'usage_date' => ['required', 'date'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'material_id.required' => 'Pilih bahan baku yang digunakan.',
            'usage_date.required' => 'Tanggal pemakaian wajib diisi.',
            'quantity.required' => 'Jumlah pemakaian wajib diisi.',
            'quantity.min' => 'Jumlah pemakaian harus lebih dari 0.',
        ]);

        $material = Material::findOrFail($validated['material_id']);

        try {
            $usage = $calc->recordUsageWithFefo(
                $material,
                (float) $validated['quantity'],
                $validated['usage_date'],
                $validated['notes'] ?? null,
                $request->user()->id
            );

            $batchSummary = $usage->allocations->map(function ($alloc) use ($material) {
                $exp = $alloc->batch?->expiry_date?->format('d/m/Y') ?? 'Tanpa Exp';
                return "{$alloc->batch?->batch_number} ({$alloc->quantity_taken} {$material->unit}, Exp: {$exp})";
            })->implode(', ');

            return redirect()->route('usages.index')
                ->with('success', "Pemakaian {$material->name} sebanyak {$validated['quantity']} {$material->unit} dicatat via FEFO dari batch: {$batchSummary}");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }
    }

    public function fefoPreview(Material $material, InventoryCalculationService $calc): JsonResponse
    {
        $analysis = $calc->analyzeMaterial($material);

        $batches = $analysis['active_batches_fefo']->map(function ($b) {
            return [
                'id' => $b->id,
                'batch_number' => $b->batch_number,
                'entry_date' => $b->entry_date?->format('d/m/Y'),
                'expiry_date' => $b->expiry_date?->format('d/m/Y') ?? 'Tanpa Exp',
                'remaining_qty' => $b->remaining_qty,
            ];
        })->values();

        return response()->json([
            'material_code' => $material->code,
            'material_name' => $material->name,
            'unit' => $material->unit,
            'current_stock' => $analysis['current_stock'],
            'fefo_required' => $material->fefo_required,
            'batches' => $batches,
        ]);
    }
}
