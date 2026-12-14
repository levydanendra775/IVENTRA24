<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Supplier;
use App\Services\InventoryCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request, InventoryCalculationService $calc): View
    {
        $analyses = $calc->analyzeAllMaterials();

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $expiryFilter = trim((string) $request->query('expiry', ''));
        $supplierFilter = trim((string) $request->query('supplier_id', ''));

        $filtered = $analyses->filter(function ($item) use ($search, $statusFilter, $expiryFilter, $supplierFilter) {
            /** @var Material $m */
            $m = $item['material'];
            if ($search !== '') {
                $haystack = strtolower($m->code . ' ' . $m->name . ' ' . ($m->supplier?->name ?? '') . ' ' . ($m->storage_location ?? ''));
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            if ($statusFilter !== '' && $item['stock_status'] !== $statusFilter) {
                return false;
            }
            if ($expiryFilter !== '' && $item['expiry_status'] !== $expiryFilter) {
                return false;
            }
            if ($supplierFilter !== '' && (string) $m->supplier_id !== $supplierFilter) {
                return false;
            }
            return true;
        })->values();

        $suppliers = Supplier::orderBy('name')->get();
        $settings = $calc->getSettings();

        return view('materials.index', compact(
            'filtered',
            'suppliers',
            'settings',
            'search',
            'statusFilter',
            'expiryFilter',
            'supplierFilter'
        ));
    }

    public function create(): View
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('materials.create', compact('suppliers'));
    }

    public function store(Request $request, InventoryCalculationService $calc): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:materials,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:30'],
            'catalog_qty' => ['required', 'numeric', 'min:0.01'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'purchase_frequency' => ['nullable', 'string', 'max:30'],
            'reference_price' => ['required', 'numeric', 'min:0'],
            'lead_time_days' => ['required', 'integer', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'fefo_required' => ['required', 'in:Ya,Opsional,Tidak'],
            'storage_location' => ['nullable', 'string', 'max:100'],
            'stockout_per_month' => ['required', 'integer', 'min:0'],
            'manual_min_stock' => ['nullable', 'numeric', 'min:0'],
        ], [
            'code.unique' => 'Kode bahan sudah digunakan.',
            'code.required' => 'Kode bahan wajib diisi.',
            'name.required' => 'Nama bahan wajib diisi.',
        ]);

        if (!empty($validated['supplier_id'])) {
            $supplier = Supplier::find($validated['supplier_id']);
            $validated['supplier_catalog_name'] = $supplier?->name;
        }

        $material = Material::create($validated);
        $calc->syncNotifications();

        return redirect()->route('materials.show', $material)->with('success', 'Data bahan baku berhasil ditambahkan.');
    }

    public function show(Material $material, InventoryCalculationService $calc): View
    {
        $material->load(['supplier', 'orderedByUser', 'batches' => fn ($q) => $q->orderBy('expiry_date')->orderBy('entry_date')]);
        $analysis = $calc->analyzeMaterial($material);
        $settings = $calc->getSettings();

        $usages = $material->usages()
            ->with(['recorder', 'allocations.batch'])
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $opnames = $material->opnames()
            ->with(['batch', 'recorder'])
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('materials.show', compact('material', 'analysis', 'settings', 'usages', 'opnames'));
    }

    public function edit(Material $material): View
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('materials.edit', compact('material', 'suppliers'));
    }

    public function update(Request $request, Material $material, InventoryCalculationService $calc): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:materials,code,' . $material->id],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:30'],
            'catalog_qty' => ['required', 'numeric', 'min:0.01'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'purchase_frequency' => ['nullable', 'string', 'max:30'],
            'reference_price' => ['required', 'numeric', 'min:0'],
            'lead_time_days' => ['required', 'integer', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'fefo_required' => ['required', 'in:Ya,Opsional,Tidak'],
            'storage_location' => ['nullable', 'string', 'max:100'],
            'stockout_per_month' => ['required', 'integer', 'min:0'],
            'manual_min_stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (!empty($validated['supplier_id'])) {
            $supplier = Supplier::find($validated['supplier_id']);
            $validated['supplier_catalog_name'] = $supplier?->name;
        } else {
            $validated['supplier_catalog_name'] = null;
        }

        $material->update($validated);
        $calc->syncNotifications();

        return redirect()->route('materials.show', $material)->with('success', 'Data bahan baku berhasil diperbarui.');
    }

    public function destroy(Material $material, InventoryCalculationService $calc): RedirectResponse
    {
        $material->delete();
        $calc->syncNotifications();

        return redirect()->route('materials.index')->with('success', 'Data bahan baku berhasil dihapus.');
    }
}
