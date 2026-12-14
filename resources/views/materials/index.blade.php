@extends('layouts.app')

@section('title', 'Master Bahan & ROP')
@section('page_title', 'Master Data Bahan Baku & Status Stok')
@section('page_subtitle', 'Perhitungan otomatis Safety Stock, ROP, Kelompok Kedaluwarsa, dan Prioritas FEFO (Z = ' . $settings['z_value'] . ')')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('materials.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Kode / Nama / Supplier</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Contoh: BAR-002 atau Kopi..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status Stok</label>
                <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
                    <option value="">Semua Status</option>
                    @foreach(['KRITIS', 'PESAN ULANG', 'MENIPIS', 'AMAN', 'DATA BELUM LENGKAP'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status Kedaluwarsa</label>
                <select name="expiry" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
                    <option value="">Semua</option>
                    @foreach(['KEDALUWARSA', 'H-3', 'H-7', 'OK'] as $ex)
                        <option value="{{ $ex }}" @selected($expiryFilter === $ex)>{{ $ex }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer">
                    Filter
                </button>
                @if(auth()->user()->hasRole('owner', 'admin'))
                    <a href="{{ route('materials.create') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold transition whitespace-nowrap">
                        + Bahan
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between text-xs text-slate-600">
            <span>Menampilkan <strong class="text-slate-900">{{ $filtered->count() }}</strong> bahan baku</span>
            <span>Rumus SS = Z × σ × √LeadTime × Faktor · ROP = (Avg × LeadTime) + SS</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode & Bahan</th>
                        <th class="px-4 py-3 font-semibold">Supplier</th>
                        <th class="px-4 py-3 font-semibold text-right">Harga Acuan</th>
                        <th class="px-4 py-3 font-semibold text-center">Lead Time</th>
                        <th class="px-4 py-3 font-semibold text-center">Prioritas SS</th>
                        <th class="px-4 py-3 font-semibold text-right">Avg/Hari</th>
                        <th class="px-4 py-3 font-semibold text-right">Safety Stock</th>
                        <th class="px-4 py-3 font-semibold text-right">ROP</th>
                        <th class="px-4 py-3 font-semibold text-right">Stok</th>
                        <th class="px-4 py-3 font-semibold">Exp Terdekat</th>
                        <th class="px-4 py-3 font-semibold">Status Stok</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($filtered as $item)
                        @php $m = $item['material']; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px] text-slate-500">{{ $m->code }}</div>
                                <a href="{{ route('materials.show', $m) }}" class="font-bold text-slate-900 hover:text-amber-600">{{ $m->name }}</a>
                                <div class="text-[11px] text-slate-400">{{ $m->unit }} · FEFO: {{ $m->fefo_required }} · {{ $m->storage_location }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $m->supplier?->name ?? $m->supplier_catalog_name ?? '-' }}</div>
                                @if($m->supplier?->phone)
                                    <div class="text-[11px] text-slate-500">{{ $m->supplier->phone }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($m->reference_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">{{ $m->lead_time_days }} hr</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $item['safety_priority'] === 'Tinggi' ? 'bg-purple-100 text-purple-800' : ($item['safety_priority'] === 'Rendah' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $item['safety_priority'] }} ({{ $item['expiry_group'] }})
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">{{ $item['avg_daily_usage'] !== null ? number_format($item['avg_daily_usage'], 2) : '-' }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold">{{ $item['safety_stock'] !== null ? $item['safety_stock'] : '-' }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">{{ $item['rop'] !== null ? $item['rop'] : '-' }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $item['current_stock'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                {{ $item['current_stock'] }} {{ $m->unit }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($item['nearest_expiry_date'])
                                    <div>{{ $item['nearest_expiry_date']->format('d/m/Y') }}</div>
                                    <x-status-badge :status="$item['expiry_status']" class="mt-0.5" />
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-status-badge :status="$item['stock_status']" />
                                @if($m->order_status === 'ORDERED')
                                    <div class="text-[10px] font-semibold text-blue-700 mt-1">✓ Sudah dipesan</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('materials.show', $m) }}" class="text-amber-600 hover:text-amber-700 font-semibold">Detail</a>
                                @if(auth()->user()->hasRole('owner', 'admin'))
                                    <span class="text-slate-300 mx-1">|</span>
                                    <a href="{{ route('materials.edit', $m) }}" class="text-slate-600 hover:text-slate-900 font-semibold">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-8 text-center text-slate-500">Tidak ada data bahan yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
