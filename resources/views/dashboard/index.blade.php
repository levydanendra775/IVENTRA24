@extends('layouts.app')

@section('title', 'Dashboard Analitik')
@section('page_title', 'Dashboard Analitik Persediaan')
@section('page_subtitle', 'Ringkasan stok, ROP, Safety Stock, FEFO, dan peringatan untuk peran ' . $user->roleLabel())

@section('content')
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Bahan Baku (Bar)</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-extrabold text-slate-900">{{ $totalMaterials }}</span>
                <span class="text-xs text-slate-500">{{ $materialsWithStock }} punya stok aktif</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Perlu Tindakan Stok</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-extrabold {{ ($statusCounts['KRITIS'] + $statusCounts['PESAN ULANG']) > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                    {{ $statusCounts['KRITIS'] + $statusCounts['PESAN ULANG'] }}
                </span>
                <span class="text-xs text-slate-500">{{ $statusCounts['KRITIS'] }} Kritis · {{ $statusCounts['PESAN ULANG'] }} Pesan Ulang</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Peringatan Kedaluwarsa</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-extrabold {{ array_sum($expiryCounts) > 0 ? 'text-orange-600' : 'text-emerald-600' }}">
                    {{ array_sum($expiryCounts) }}
                </span>
                <span class="text-xs text-slate-500">{{ $expiryCounts['KEDALUWARSA'] }} Exp · {{ $expiryCounts['H-3'] }} H-3 · {{ $expiryCounts['H-7'] }} H-7</span>
            </div>
        </div>

        @if($user->hasRole('owner', 'admin', 'purchasing'))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Nilai Persediaan Saat Ini</div>
                <div class="mt-2">
                    <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($totalInventoryValue, 0, ',', '.') }}</span>
                    @if($user->hasRole('owner', 'admin'))
                        <div class="text-xs text-slate-500 mt-1">Total Waste: <span class="font-semibold text-red-600">Rp {{ number_format($wasteTotalValue, 0, ',', '.') }}</span></div>
                    @endif
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Stok Menipis (Info)</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-3xl font-extrabold text-amber-600">{{ $statusCounts['MENIPIS'] }}</span>
                    <a href="{{ route('usages.index') }}" class="text-xs font-semibold text-amber-600 hover:underline">Catat Pemakaian →</a>
                </div>
            </div>
        @endif
    </div>

    <!-- Quick Action Bar per Role -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm text-slate-600">
            Akses cepat untuk <span class="font-semibold text-slate-900">{{ $user->roleLabel() }}</span>:
        </div>
        <div class="flex flex-wrap gap-2">
            @if($user->hasRole('owner', 'admin', 'barista'))
                <a href="{{ route('usages.index') }}" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold transition">
                    + Catat Pemakaian (FEFO)
                </a>
            @endif
            @if($user->hasRole('owner', 'admin'))
                <a href="{{ route('batches.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                    + Barang Masuk Batch
                </a>
                <a href="{{ route('opnames.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    Stock Opname
                </a>
            @endif
            @if($user->hasRole('owner', 'admin', 'purchasing'))
                <a href="{{ route('purchasing.index') }}" class="px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-semibold transition">
                    Lihat Rekomendasi Beli
                </a>
            @endif
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Distribusi Status Stok Bahan Baku</h2>
            <p class="text-xs text-slate-500 mb-4">Klasifikasi berdasarkan perbandingan stok saat ini terhadap Safety Stock & ROP</p>
            <div class="h-64">
                <canvas id="stockStatusChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Tren Pemakaian Harian Bahan Baku</h2>
            <p class="text-xs text-slate-500 mb-4">Akumulasi pemakaian harian (14 tanggal pencatatan terakhir)</p>
            <div class="h-64">
                <canvas id="usageTrendChart"></canvas>
            </div>
        </div>

        @if($user->hasRole('owner', 'admin', 'purchasing'))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Frekuensi Kehabisan Stok (Stockout / Bulan)</h2>
                <p class="text-xs text-slate-500 mb-4">Bahan baku dengan frekuensi kehabisan stok tertinggi</p>
                <div class="h-64">
                    <canvas id="stockoutChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Top Nilai Persediaan Aktif (Rp)</h2>
                <p class="text-xs text-slate-500 mb-4">Berdasarkan sisa stok batch aktif dikalikan harga acuan</p>
                <div class="h-64">
                    <canvas id="inventoryValueChart"></canvas>
                </div>
            </div>
        @endif
    </div>

    <!-- Operational Tables -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- Priority FEFO List -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Prioritas Pengambilan Bahan (FEFO)</h2>
                    <p class="text-xs text-slate-500">Batch dengan tanggal kedaluwarsa terdekat wajib dipakai lebih dulu</p>
                </div>
                @if($user->hasRole('owner', 'admin', 'barista'))
                    <a href="{{ route('usages.index') }}" class="text-xs font-semibold text-amber-600 hover:underline">Semua →</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Bahan</th>
                            <th class="px-4 py-3 font-semibold">Batch Prioritas #1</th>
                            <th class="px-4 py-3 font-semibold">Kedaluwarsa</th>
                            <th class="px-4 py-3 font-semibold text-right">Sisa Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($fefoPriorities as $item)
                            @php $firstBatch = $item['active_batches_fefo']->first(); @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('materials.show', $item['material']) }}" class="font-semibold text-slate-900 hover:text-amber-600">
                                        {{ $item['material']->name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">{{ $item['material']->code }} · {{ $item['material']->storage_location }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ $firstBatch->batch_number }}</td>
                                <td class="px-4 py-3">
                                    <div>{{ $firstBatch->expiry_date?->format('d/m/Y') ?? 'Tanpa Exp' }}</div>
                                    @if($item['expiry_status'] !== '-' && $item['expiry_status'] !== 'OK')
                                        <x-status-badge :status="$item['expiry_status']" class="mt-0.5" />
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $firstBatch->remaining_qty }} {{ $item['material']->unit }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada batch stok aktif. Catat barang masuk terlebih dahulu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Active Notifications & Urgent Items -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Notifikasi & Peringatan Terkini</h2>
                    <p class="text-xs text-slate-500">Peringatan stok menipis, ROP, dan kedaluwarsa untuk role Anda</p>
                </div>
                <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-amber-600 hover:underline">Lihat Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($roleNotifications as $notif)
                    <div class="px-5 py-3.5 flex items-start gap-3">
                        <span class="mt-0.5 inline-block h-2.5 w-2.5 rounded-full shrink-0 {{ $notif->severity === 'danger' ? 'bg-red-500' : ($notif->severity === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-slate-900">{{ $notif->title }}</div>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $notif->message }}</p>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-slate-500">
                        Tidak ada peringatan aktif saat ini. Semua stok terpantau atau menunggu input stok awal & pemakaian harian.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusLabels = @json(array_keys($statusCounts));
    const statusData = @json(array_values($statusCounts));

    new window.Chart(document.getElementById('stockStatusChart'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#94a3b8'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });

    new window.Chart(document.getElementById('usageTrendChart'), {
        type: 'line',
        data: {
            labels: @json($usageTrendLabels),
            datasets: [{
                label: 'Total Pemakaian Harian',
                data: @json($usageTrendValues),
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.15)',
                fill: true,
                tension: 0.3,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    @if($user->hasRole('owner', 'admin', 'purchasing'))
    new window.Chart(document.getElementById('stockoutChart'), {
        type: 'bar',
        data: {
            labels: @json($topStockouts->map(fn($a) => $a['material']->name)->values()),
            datasets: [{
                label: 'Frekuensi Stockout / Bulan',
                data: @json($topStockouts->map(fn($a) => $a['material']->stockout_per_month)->values()),
                backgroundColor: '#ef4444',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    new window.Chart(document.getElementById('inventoryValueChart'), {
        type: 'bar',
        data: {
            labels: @json($topValues->map(fn($a) => $a['material']->name)->values()),
            datasets: [{
                label: 'Nilai Persediaan (Rp)',
                data: @json($topValues->map(fn($a) => $a['inventory_value'])->values()),
                backgroundColor: '#0f172a',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
    @endif
});
</script>
@endpush
