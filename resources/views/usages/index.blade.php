@extends('layouts.app')

@section('title', 'Pemakaian Bahan (FEFO)')
@section('page_title', 'Pencatatan Pemakaian Bahan Baku (FEFO)')
@section('page_subtitle', 'Stok dipotong otomatis dari batch dengan tanggal kedaluwarsa terdekat lebih dulu (First Expired First Out)')

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        @if(auth()->user()->hasRole('owner', 'admin', 'barista'))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit shadow-xs space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Catat Pengambilan / Pemakaian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih bahan untuk melihat antrean batch FEFO yang akan diambil.</p>
                </div>

                <form action="{{ route('usages.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Bahan Baku (Stok Tersedia) *</label>
                        <select name="material_id" id="usage-material" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                            <option value="">-- Pilih Bahan --</option>
                            @foreach($materialsWithStock as $item)
                                @php $m = $item['material']; @endphp
                                <option value="{{ $m->id }}" @selected((string) old('material_id', request('material_id')) === (string) $m->id)>
                                    {{ $m->code }} - {{ $m->name }} (Stok: {{ $item['current_stock'] }} {{ $m->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tanggal Pemakaian *</label>
                            <input type="date" name="usage_date" value="{{ old('usage_date', date('Y-m-d')) }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jumlah Pakai *</label>
                            <input type="number" step="0.01" min="0.01" name="quantity" value="{{ old('quantity') }}" required placeholder="0"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Shift pagi / pemakaian bar..."
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm cursor-pointer">
                        Catat Pemakaian (Potong FEFO)
                    </button>
                </form>

                <!-- Live FEFO Queue Preview -->
                <div id="fefo-preview-box" class="hidden rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs">
                    <div class="font-bold text-amber-900 mb-2">Urutan Prioritas Batch FEFO:</div>
                    <div id="fefo-preview-list" class="space-y-1.5"></div>
                </div>
            </div>
        @endif

        <div class="{{ auth()->user()->hasRole('owner', 'admin', 'barista') ? 'xl:col-span-2' : 'xl:col-span-3' }} bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Pemakaian Bahan & Alokasi Batch FEFO</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Bahan</th>
                            <th class="px-4 py-3 font-semibold text-right">Jumlah</th>
                            <th class="px-4 py-3 font-semibold">Batch yang Dipotong (FEFO)</th>
                            <th class="px-4 py-3 font-semibold">Dicatat Oleh</th>
                            <th class="px-4 py-3 font-semibold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($usages as $u)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $u->usage_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('materials.show', $u->material) }}" class="font-bold text-slate-900 hover:text-amber-600">{{ $u->material->name }}</a>
                                    <div class="text-[11px] text-slate-400">{{ $u->material->code }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold">{{ $u->quantity }} {{ $u->material->unit }}</td>
                                <td class="px-4 py-3">
                                    @forelse($u->allocations as $al)
                                        <div class="inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 font-mono text-[11px] mr-1 mb-1">
                                            {{ $al->batch?->batch_number }} (-{{ $al->quantity_taken }}, Exp: {{ $al->batch?->expiry_date?->format('d/m/y') ?? '-' }})
                                        </div>
                                    @empty
                                        <span class="text-slate-400">Data historis harian</span>
                                    @endforelse
                                </td>
                                <td class="px-4 py-3">{{ $u->recorder?->name ?? 'Sistem' }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $u->notes ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data pemakaian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-200">{{ $usages->links() }}</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const usageSelect = document.getElementById('usage-material');
    const previewBox = document.getElementById('fefo-preview-box');
    const previewList = document.getElementById('fefo-preview-list');

    async function loadFefoPreview(materialId) {
        if (!materialId) {
            previewBox.classList.add('hidden');
            return;
        }
        try {
            const res = await fetch(`/pemakaian/fefo-preview/${materialId}`);
            const data = await res.json();
            if (!data.batches || data.batches.length === 0) {
                previewList.innerHTML = '<div class="text-slate-500">Tidak ada batch aktif.</div>';
            } else {
                previewList.innerHTML = data.batches.map((b, idx) => `
                    <div class="flex items-center justify-between bg-white rounded-lg px-2.5 py-1.5 border border-amber-100">
                        <div>
                            <span class="font-bold text-amber-700">#${idx + 1}</span>
                            <span class="font-mono font-semibold text-slate-800 ml-1">${b.batch_number}</span>
                            <div class="text-[11px] text-slate-500">Exp: ${b.expiry_date}</div>
                        </div>
                        <div class="font-bold text-slate-900">${b.remaining_qty} ${data.unit}</div>
                    </div>
                `).join('');
            }
            previewBox.classList.remove('hidden');
        } catch (e) {
            previewBox.classList.add('hidden');
        }
    }

    if (usageSelect) {
        usageSelect.addEventListener('change', (e) => loadFefoPreview(e.target.value));
        if (usageSelect.value) {
            loadFefoPreview(usageSelect.value);
        }
    }
</script>
@endpush
