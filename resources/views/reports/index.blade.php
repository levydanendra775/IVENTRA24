@extends('layouts.app')

@section('title', 'Laporan Persediaan')
@section('page_title', 'Laporan Persediaan, Tren Pemakaian, Stockout, & Waste')
@section('page_subtitle', 'Laporan analitik terpadu A24 Warkop beserta ekspor CSV')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        @if(auth()->user()->hasRole('owner', 'admin'))
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2 text-xs">
                <label class="font-semibold text-slate-600">Rentang Tren Pemakaian:</label>
                <select name="days" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-amber-500">
                    @foreach([7, 14, 30, 60, 90] as $d)
                        <option value="{{ $d }}" @selected($days === $d)>{{ $d }} Hari Terakhir</option>
                    @endforeach
                </select>
            </form>
        @else
            <div class="text-xs font-semibold text-slate-700">Laporan Daftar Kebutuhan Pembelian (Sesuai Kewenangan Purchasing)</div>
        @endif

        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                Cetak Laporan
            </button>
            <a href="{{ route('reports.export') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold">
                Unduh CSV Persediaan
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Total Nilai Persediaan</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($totalInventoryValue, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $totalActiveStockItems }} dari {{ $analyses->count() }} bahan berstok &gt; 0</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Bahan Sering Stockout</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stockoutRanking->count() }} Bahan</div>
            <div class="text-xs text-slate-500 mt-1">Tercatat pernah kehabisan stok/bulan</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Total Waste Tercatat</div>
            <div class="text-2xl font-extrabold text-red-600 mt-1">Rp {{ number_format($totalWasteValue, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">Total kuantitas waste: {{ $totalWasteQty }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Perlu Pembelian Ulang</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $purchaseRecommendations->count() }} Bahan</div>
            <div class="text-xs text-slate-500 mt-1">Kritis, Pesan Ulang, atau Menipis</div>
        </div>
    </div>

    @if(auth()->user()->hasRole('owner', 'admin'))
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Tren Pemakaian -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Grafik Tren Pemakaian ({{ $days }} Data Harian)</h2>
                <div class="h-64">
                    <canvas id="reportUsageChart"></canvas>
                </div>
            </div>

            <!-- Pemakaian per Bahan -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Ringkasan Pemakaian per Bahan Baku</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Bahan</th>
                                <th class="px-4 py-3 font-semibold text-center">Hari Aktif</th>
                                <th class="px-4 py-3 font-semibold text-right">Total Pakai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($usageByMaterial as $ubm)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $ubm->material->name }} <span class="text-slate-400">({{ $ubm->material->code }})</span></td>
                                    <td class="px-4 py-2.5 text-center">{{ $ubm->active_days }} hari</td>
                                    <td class="px-4 py-2.5 text-right font-bold">{{ (float) $ubm->total_qty }} {{ $ubm->material->unit }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-500">Belum ada data pemakaian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Waste & Stockout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Laporan Waste (Kedaluwarsa / Rusak / Hilang)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Tanggal</th>
                                <th class="px-4 py-3 font-semibold">Bahan</th>
                                <th class="px-4 py-3 font-semibold">Alasan</th>
                                <th class="px-4 py-3 font-semibold text-right">Qty</th>
                                <th class="px-4 py-3 font-semibold text-right">Nilai Waste</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($wasteLogs as $w)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $w->opname_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2.5 font-semibold">{{ $w->material->name }}</td>
                                    <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-semibold">{{ $w->reason }}</span></td>
                                    <td class="px-4 py-2.5 text-right">{{ abs($w->difference) }} {{ $w->material->unit }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-red-600">Rp {{ number_format($w->waste_value, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada catatan waste.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Laporan Frekuensi Kehabisan Stok (Stockout / Bulan)</h2>
                </div>
                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 sticky top-0">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Bahan</th>
                                <th class="px-4 py-3 font-semibold text-center">Stockout / Bln</th>
                                <th class="px-4 py-3 font-semibold">Prioritas SS</th>
                                <th class="px-4 py-3 font-semibold">Status Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($stockoutRanking->take(20) as $sr)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold">{{ $sr['material']->name }} <span class="text-slate-400">({{ $sr['material']->code }})</span></td>
                                    <td class="px-4 py-2.5 text-center font-bold text-red-600">{{ $sr['material']->stockout_per_month }}x</td>
                                    <td class="px-4 py-2.5">{{ $sr['safety_priority'] }}</td>
                                    <td class="px-4 py-2.5"><x-status-badge :status="$sr['stock_status']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Daftar Kebutuhan Pembelian -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Kebutuhan Pembelian Bahan Baku</h2>
            <span class="text-xs text-slate-500">{{ $purchaseRecommendations->count() }} bahan perlu perhatian</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode & Bahan</th>
                        <th class="px-4 py-3 font-semibold">Supplier</th>
                        <th class="px-4 py-3 font-semibold text-right">Stok</th>
                        <th class="px-4 py-3 font-semibold text-right">ROP</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Saran Beli</th>
                        <th class="px-4 py-3 font-semibold text-right">Estimasi Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchaseRecommendations as $pr)
                        @php $m = $pr['material']; @endphp
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $m->name }} <span class="text-slate-400">({{ $m->code }})</span></td>
                            <td class="px-4 py-2.5">{{ $m->supplier?->name ?? $m->supplier_catalog_name ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $pr['current_stock'] }} {{ $m->unit }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ $pr['rop'] ?? '-' }}</td>
                            <td class="px-4 py-2.5"><x-status-badge :status="$pr['stock_status']" /></td>
                            <td class="px-4 py-2.5 text-right font-bold text-amber-700">{{ $pr['recommended_order_qty'] }} {{ $m->unit }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format($pr['recommended_order_qty'] * (float) $m->reference_price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada bahan yang membutuhkan pembelian ulang saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
@if(auth()->user()->hasRole('owner', 'admin'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    new window.Chart(document.getElementById('reportUsageChart'), {
        type: 'bar',
        data: {
            labels: @json($usageTrends->map(fn($r) => \Carbon\Carbon::parse($r->usage_date)->format('d M'))),
            datasets: [{
                label: 'Total Pemakaian',
                data: @json($usageTrends->map(fn($r) => (float) $r->total_qty)),
                backgroundColor: '#f59e0b',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>
@endif
@endpush
