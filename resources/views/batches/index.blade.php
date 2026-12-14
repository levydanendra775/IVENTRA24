@extends('layouts.app')

@section('title', 'Barang Masuk (Batch)')
@section('page_title', 'Pencatatan Barang Masuk & Stok Per Batch (Dasar FEFO)')
@section('page_subtitle', 'Setiap barang masuk dicatat beserta tanggal kedaluwarsa untuk penentuan prioritas FEFO')

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        @if(auth()->user()->hasRole('owner', 'admin'))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Catat Barang Masuk Batch Baru</h2>
                <p class="text-xs text-slate-500 mb-4">Jika tanggal kedaluwarsa dikosongkan, sistem menghitung estimasi dari Shelf Life bahan.</p>

                <form action="{{ route('batches.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Bahan Baku *</label>
                        <select name="material_id" id="batch-material" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                            <option value="">-- Pilih Bahan --</option>
                            @foreach($materials as $m)
                                <option value="{{ $m->id }}" data-code="{{ $m->code }}" data-price="{{ $m->reference_price }}" data-shelf="{{ $m->shelf_life_days }}">
                                    {{ $m->code }} - {{ $m->name }} ({{ $m->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Batch *</label>
                        <input type="text" name="batch_number" id="batch-number" value="{{ old('batch_number', 'B-' . date('Y-m-d')) }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono outline-none focus:border-amber-500">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tanggal Masuk *</label>
                            <input type="date" name="entry_date" value="{{ old('entry_date', date('Y-m-d')) }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tgl Kedaluwarsa</label>
                            <input type="date" name="expiry_date" value="{{ old('expiry_date') }}"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jumlah Masuk *</label>
                            <input type="number" step="0.01" min="0.01" name="initial_qty" value="{{ old('initial_qty') }}" required placeholder="0"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Harga Beli/Unit (Rp)</label>
                            <input type="number" step="100" min="0" name="unit_price" id="batch-price" value="{{ old('unit_price') }}" placeholder="Sesuai acuan"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Supplier</label>
                        <select name="supplier_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                            <option value="">-- Ikuti Supplier Default Bahan --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                        <textarea name="notes" rows="2" placeholder="Misal: Barang datang dari nota #..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm cursor-pointer">
                        Simpan Barang Masuk
                    </button>
                </form>
            </div>
        @endif

        <div class="{{ auth()->user()->hasRole('owner', 'admin') ? 'xl:col-span-2' : 'xl:col-span-3' }} space-y-4">
            <form method="GET" action="{{ route('batches.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap gap-3 items-center">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari no. batch, kode, atau nama bahan..."
                       class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-amber-500">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="available" value="1" @checked($onlyAvailable) class="rounded border-slate-300 text-amber-500">
                    Hanya stok tersedia (&gt; 0)
                </label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Bahan</th>
                                <th class="px-4 py-3 font-semibold">No. Batch</th>
                                <th class="px-4 py-3 font-semibold">Tgl Masuk</th>
                                <th class="px-4 py-3 font-semibold">Kedaluwarsa</th>
                                <th class="px-4 py-3 font-semibold text-right">Masuk</th>
                                <th class="px-4 py-3 font-semibold text-right">Sisa Stok</th>
                                <th class="px-4 py-3 font-semibold">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($batches as $b)
                                @php
                                    $daysLeft = $b->expiry_date ? \Carbon\Carbon::today()->diffInDays($b->expiry_date->copy()->startOfDay(), false) : null;
                                @endphp
                                <tr class="hover:bg-slate-50 {{ $b->remaining_qty <= 0 ? 'opacity-60' : '' }}">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('materials.show', $b->material) }}" class="font-bold text-slate-900 hover:text-amber-600">{{ $b->material->name }}</a>
                                        <div class="text-[11px] text-slate-400">{{ $b->material->code }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono font-semibold text-slate-700">{{ $b->batch_number }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $b->entry_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div>{{ $b->expiry_date?->format('d/m/Y') ?? '-' }}</div>
                                        @if($b->remaining_qty > 0 && $daysLeft !== null)
                                            @if($daysLeft < 0)
                                                <x-status-badge status="KEDALUWARSA" />
                                            @elseif($daysLeft <= 3)
                                                <x-status-badge status="H-3" />
                                            @elseif($daysLeft <= 7)
                                                <x-status-badge status="H-7" />
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ $b->initial_qty }} {{ $b->material->unit }}</td>
                                    <td class="px-4 py-3 text-right font-bold {{ $b->remaining_qty > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                        {{ $b->remaining_qty }} {{ $b->material->unit }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-500 max-w-xs">{{ \Illuminate\Support\Str::limit($b->notes ?? '-', 55) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-200">{{ $batches->links() }}</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const matSelect = document.getElementById('batch-material');
    if (matSelect) {
        matSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const code = opt.getAttribute('data-code') || '';
            const price = opt.getAttribute('data-price') || '';
            if (code) {
                document.getElementById('batch-number').value = 'B-' + new Date().toISOString().slice(0, 10) + '-' + code;
            }
            if (price) {
                document.getElementById('batch-price').value = price;
            }
        });
    }
</script>
@endpush
