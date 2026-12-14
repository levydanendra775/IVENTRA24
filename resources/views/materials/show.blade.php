@extends('layouts.app')

@section('title', $material->name)
@section('page_title', $material->code . ' — ' . $material->name)
@section('page_subtitle', 'Detail pengendalian persediaan, perhitungan ROP & Safety Stock, serta antrean batch FEFO')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('materials.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">← Kembali ke Master Bahan</a>
        <div class="flex gap-2">
            @if(auth()->user()->hasRole('owner', 'admin', 'barista') && $analysis['current_stock'] > 0)
                <a href="{{ route('usages.index', ['material_id' => $material->id]) }}" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold">
                    Catat Pemakaian
                </a>
            @endif
            @if(auth()->user()->hasRole('owner', 'admin'))
                <a href="{{ route('materials.edit', $material) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                    Edit Bahan
                </a>
            @endif
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Stok Saat Ini</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $analysis['current_stock'] }} <span class="text-sm font-semibold text-slate-500">{{ $material->unit }}</span></div>
            <div class="mt-2"><x-status-badge :status="$analysis['stock_status']" /></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Safety Stock (SS)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $analysis['safety_stock'] ?? '-' }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Prioritas: {{ $analysis['safety_priority'] }} (×{{ $analysis['safety_factor'] }})</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Reorder Point (ROP)</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $analysis['rop'] ?? '-' }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Lead Time: {{ $material->lead_time_days }} hari</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Pemakaian Rata-Rata</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $analysis['avg_daily_usage'] ?? '-' }}</div>
            <div class="text-[11px] text-slate-500 mt-1">σ = {{ $analysis['std_dev'] ?? '-' }} ({{ $analysis['usage_days_count'] }} hari data)</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Kedaluwarsa Terdekat</div>
            <div class="text-lg font-extrabold text-slate-900 mt-1">{{ $analysis['nearest_expiry_date']?->format('d/m/Y') ?? '-' }}</div>
            <div class="mt-1">
                @if($analysis['expiry_status'] !== '-')
                    <x-status-badge :status="$analysis['expiry_status']" />
                @else
                    <span class="text-[11px] text-slate-400">Belum ada batch aktif</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Detail Info & Active FEFO Batches -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
            <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Informasi Bahan & Supplier</h2>
            <div class="flex justify-between"><span class="text-slate-500">Supplier</span><span class="font-semibold text-slate-900">{{ $material->supplier?->name ?? $material->supplier_catalog_name ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kontak Supplier</span><span class="font-semibold text-slate-900">{{ $material->supplier?->phone ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Harga Acuan</span><span class="font-semibold text-slate-900">Rp {{ number_format($material->reference_price, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Nilai Persediaan</span><span class="font-semibold text-slate-900">Rp {{ number_format($analysis['inventory_value'], 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Shelf Life</span><span class="font-semibold text-slate-900">{{ $material->shelf_life_days ? $material->shelf_life_days . ' hari (' . $analysis['expiry_group'] . ')' : 'Tanpa expiry' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Tempat Simpan</span><span class="font-semibold text-slate-900">{{ $material->storage_location ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Stockout / Bulan</span><span class="font-semibold text-slate-900">{{ $material->stockout_per_month }} kali</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Rekomendasi Beli</span><span class="font-bold text-amber-700">{{ $analysis['recommended_order_qty'] > 0 ? $analysis['recommended_order_qty'] . ' ' . $material->unit : 'Belum perlu pesan' }}</span></div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Daftar Batch Aktif (Urutan Prioritas FEFO)</h2>
                <p class="text-xs text-slate-500">Urutan #1 adalah batch yang wajib diambil pertama kali saat pemakaian bahan</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Prioritas</th>
                            <th class="px-4 py-3 font-semibold">No. Batch</th>
                            <th class="px-4 py-3 font-semibold">Tgl Masuk</th>
                            <th class="px-4 py-3 font-semibold">Tgl Kedaluwarsa</th>
                            <th class="px-4 py-3 font-semibold text-right">Awal</th>
                            <th class="px-4 py-3 font-semibold text-right">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($analysis['active_batches_fefo'] as $idx => $b)
                            <tr class="{{ $idx === 0 ? 'bg-amber-50/50' : '' }}">
                                <td class="px-4 py-3 font-bold text-amber-700">#{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-mono font-semibold text-slate-800">{{ $b->batch_number }}</td>
                                <td class="px-4 py-3">{{ $b->entry_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-semibold">{{ $b->expiry_date?->format('d/m/Y') ?? 'Tanpa Exp' }}</td>
                                <td class="px-4 py-3 text-right text-slate-500">{{ $b->initial_qty }} {{ $material->unit }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $b->remaining_qty }} {{ $material->unit }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada batch dengan sisa stok aktif (> 0).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Riwayat Pemakaian -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Pemakaian Harian (30 Terakhir)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold text-right">Jumlah</th>
                        <th class="px-4 py-3 font-semibold">Alokasi Batch (FEFO)</th>
                        <th class="px-4 py-3 font-semibold">Dicatat Oleh</th>
                        <th class="px-4 py-3 font-semibold">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($usages as $u)
                        <tr>
                            <td class="px-4 py-3">{{ $u->usage_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right font-bold">{{ $u->quantity }} {{ $material->unit }}</td>
                            <td class="px-4 py-3">
                                @forelse($u->allocations as $al)
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] mr-1">
                                        {{ $al->batch?->batch_number }}: {{ $al->quantity_taken }}
                                    </span>
                                @empty
                                    <span class="text-slate-400">Data historis</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3">{{ $u->recorder?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $u->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat pemakaian bahan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
