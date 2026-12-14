@extends('layouts.app')

@section('title', 'Stock Opname & Waste')
@section('page_title', 'Stock Opname & Pencatatan Waste')
@section('page_subtitle', 'Penyesuaian stok fisik per batch serta pencatatan bahan kedaluwarsa atau rusak sebagai waste')

@section('content')
    @if($expiredBatches->isNotEmpty())
        <div class="bg-red-50 border border-red-200 rounded-2xl p-5">
            <h2 class="text-sm font-bold text-red-900 mb-2">Batch Sudah Kedaluwarsa — Segera Tindak Lanjuti</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($expiredBatches as $eb)
                    <div class="bg-white rounded-xl border border-red-200 p-3.5 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $eb->material->name }} ({{ $eb->batch_number }})</div>
                            <div class="text-red-700">Exp: {{ $eb->expiry_date->format('d/m/Y') }} · Sisa: {{ $eb->remaining_qty }} {{ $eb->material->unit }}</div>
                        </div>
                        <form action="{{ route('opnames.dispose', $eb) }}" method="POST" onsubmit="return confirm('Buang sisa stok batch ini dan catat sebagai Waste Kedaluwarsa?')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold cursor-pointer">
                                Catat Waste
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit shadow-xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Input Hasil Stock Opname</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui sisa stok batch berdasarkan penghitungan fisik di gudang/bar.</p>
            </div>

            <form action="{{ route('opnames.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Batch Bahan *</label>
                    <select name="stock_batch_id" id="opname-batch" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        <option value="">-- Pilih Batch --</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}" data-sys="{{ $b->remaining_qty }}" data-unit="{{ $b->material->unit }}">
                                {{ $b->material->code }} {{ $b->material->name }} · {{ $b->batch_number }} (Sistem: {{ $b->remaining_qty }} {{ $b->material->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="opname-sys-hint" class="hidden rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-slate-700">
                    Stok tercatat di sistem: <strong id="opname-sys-val">0</strong>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Opname *</label>
                        <input type="date" name="opname_date" value="{{ old('opname_date', date('Y-m-d')) }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Stok Fisik *</label>
                        <input type="number" step="0.01" min="0" name="physical_qty" value="{{ old('physical_qty') }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori / Alasan *</label>
                    <select name="reason" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        <option value="PENYESUAIAN">Penyesuaian Stok Opname</option>
                        <option value="KEDALUWARSA">Waste - Kedaluwarsa</option>
                        <option value="RUSAK">Waste - Rusak / Tumpah</option>
                        <option value="HILANG">Waste - Selisih Hilang</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                    <textarea name="notes" rows="2" placeholder="Keterangan hasil opname..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm cursor-pointer">
                    Simpan Stock Opname
                </button>
            </form>
        </div>

        <div class="xl:col-span-2 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Akumulasi Nilai Waste (Kedaluwarsa / Rusak / Hilang)</span>
                <span class="text-lg font-extrabold text-red-600">Rp {{ number_format($totalWasteValue, 0, ',', '.') }}</span>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Stock Opname & Waste</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Tanggal</th>
                                <th class="px-4 py-3 font-semibold">Bahan & Batch</th>
                                <th class="px-4 py-3 font-semibold text-right">Sistem</th>
                                <th class="px-4 py-3 font-semibold text-right">Fisik</th>
                                <th class="px-4 py-3 font-semibold text-right">Selisih</th>
                                <th class="px-4 py-3 font-semibold">Alasan</th>
                                <th class="px-4 py-3 font-semibold text-right">Nilai Waste</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($opnames as $op)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $op->opname_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $op->material->name }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $op->batch?->batch_number }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ $op->system_qty }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $op->physical_qty }}</td>
                                    <td class="px-4 py-3 text-right font-bold {{ $op->difference < 0 ? 'text-red-600' : ($op->difference > 0 ? 'text-emerald-600' : 'text-slate-500') }}">
                                        {{ $op->difference > 0 ? '+' : '' }}{{ $op->difference }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $op->reason === 'PENYESUAIAN' ? 'bg-slate-100 text-slate-700' : 'bg-red-100 text-red-800' }}">
                                            {{ $op->reason }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-red-600">
                                        {{ $op->waste_value > 0 ? 'Rp ' . number_format($op->waste_value, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat stock opname.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-200">{{ $opnames->links() }}</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const opSelect = document.getElementById('opname-batch');
    const hint = document.getElementById('opname-sys-hint');
    const valSpan = document.getElementById('opname-sys-val');
    if (opSelect) {
        opSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const sys = opt.getAttribute('data-sys');
            const unit = opt.getAttribute('data-unit') || '';
            if (sys !== null && this.value) {
                valSpan.textContent = sys + ' ' + unit;
                hint.classList.remove('hidden');
            } else {
                hint.classList.add('hidden');
            }
        });
    }
</script>
@endpush
