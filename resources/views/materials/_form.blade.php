<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bahan *</label>
        <input type="text" name="code" value="{{ old('code', $material?->code) }}" required placeholder="Contoh: BAR-080"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bahan *</label>
        <input type="text" name="name" value="{{ old('name', $material?->name) }}" required placeholder="Contoh: Kopi Arabika 1kg"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori / Jenis *</label>
        <input type="text" name="category" value="{{ old('category', $material?->category ?? 'Bar') }}" required
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan *</label>
            <input type="text" name="unit" value="{{ old('unit', $material?->unit ?? 'Pcs') }}" required placeholder="Pcs / Pack / Kg"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Isi / Qty Katalog *</label>
            <input type="number" step="0.01" name="catalog_qty" value="{{ old('catalog_qty', $material?->catalog_qty ?? 1) }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
        </div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier Utama</label>
        <select name="supplier_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
            <option value="">-- Pilih Supplier --</option>
            @foreach($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) old('supplier_id', $material?->supplier_id) === (string) $s->id)>
                    {{ $s->name }} {{ $s->phone ? "({$s->phone})" : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Frekuensi Pembelian</label>
        <select name="purchase_frequency" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
            <option value="">-- Pilih --</option>
            @foreach(['Sering', 'Cukup', 'Jarang'] as $freq)
                <option value="{{ $freq }}" @selected(old('purchase_frequency', $material?->purchase_frequency) === $freq)>{{ $freq }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Acuan (Rp) *</label>
        <input type="number" step="100" name="reference_price" value="{{ old('reference_price', $material?->reference_price ?? 0) }}" required
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Lead Time Supplier (Hari) *</label>
        <input type="number" name="lead_time_days" value="{{ old('lead_time_days', $material?->lead_time_days ?? 2) }}" required min="0"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Umur Simpan / Shelf Life (Hari)</label>
        <input type="number" name="shelf_life_days" value="{{ old('shelf_life_days', $material?->shelf_life_days) }}" min="1" placeholder="Kosongkan jika tanpa expiry"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Wajib FEFO *</label>
        <select name="fefo_required" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
            @foreach(['Ya', 'Opsional', 'Tidak'] as $f)
                <option value="{{ $f }}" @selected(old('fefo_required', $material?->fefo_required ?? 'Ya') === $f)>{{ $f }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Simpan</label>
        <input type="text" name="storage_location" value="{{ old('storage_location', $material?->storage_location ?? 'Rak bahan kering') }}"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
    </div>
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Stockout / Bulan *</label>
            <input type="number" name="stockout_per_month" value="{{ old('stockout_per_month', $material?->stockout_per_month ?? 0) }}" required min="0"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Min. Manual</label>
            <input type="number" step="0.1" name="manual_min_stock" value="{{ old('manual_min_stock', $material?->manual_min_stock) }}" placeholder="Opsional"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
        </div>
    </div>
</div>
