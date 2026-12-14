@extends('layouts.app')

@section('title', 'Rekomendasi Pembelian')
@section('page_title', 'Rekomendasi Pembelian Bahan Baku (Purchasing)')
@section('page_subtitle', 'Daftar bahan yang mencapai ROP / Kritis beserta jumlah yang disarankan dan kontak supplier (pemesanan dilakukan di luar sistem)')

@section('content')
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Bahan Perlu Dipesan</div>
            <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $recommendations->count() }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Estimasi Total Belanja</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">Rp {{ number_format($totalEstimatedCost, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Data Belum Lengkap</div>
            <div class="text-3xl font-extrabold text-slate-500 mt-1">{{ $incompleteMaterials->count() }}</div>
            <div class="text-xs text-slate-400">Menunggu riwayat pemakaian minimal 2 hari</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Rekomendasi Pemesanan Ulang</h2>
                <p class="text-xs text-slate-500">Gunakan tombol "Sudah Dipesan" agar notifikasi tidak terus memicu duplikasi pesanan sebelum barang masuk</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Bahan</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Stok / ROP</th>
                        <th class="px-4 py-3 font-semibold text-right">Saran Beli</th>
                        <th class="px-4 py-3 font-semibold">Supplier & Kontak</th>
                        <th class="px-4 py-3 font-semibold text-right">Est. Biaya</th>
                        <th class="px-4 py-3 font-semibold text-right">Status Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recommendations as $item)
                        @php $m = $item['material']; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('materials.show', $m) }}" class="font-bold text-slate-900 hover:text-amber-600">{{ $m->name }}</a>
                                <div class="text-[11px] text-slate-400">{{ $m->code }} · Lead time: {{ $m->lead_time_days }} hr</div>
                            </td>
                            <td class="px-4 py-3"><x-status-badge :status="$item['stock_status']" /></td>
                            <td class="px-4 py-3 text-right">
                                <span class="font-bold text-slate-900">{{ $item['current_stock'] }}</span> / <span class="text-slate-500">{{ $item['rop'] ?? '-' }} {{ $m->unit }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-extrabold text-amber-700">{{ $item['recommended_order_qty'] }} {{ $m->unit }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $m->supplier?->name ?? $m->supplier_catalog_name ?? '-' }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $m->supplier?->phone ?? 'No. telepon belum tersedia' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">
                                Rp {{ number_format($item['recommended_order_qty'] * $m->reference_price, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form action="{{ route('purchasing.toggle-order', $m) }}" method="POST">
                                    @csrf
                                    @if($m->order_status === 'ORDERED')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-100 text-blue-800 border border-blue-200 font-semibold hover:bg-blue-200 cursor-pointer">
                                            ✓ Sudah Dipesan
                                        </button>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $m->ordered_at?->format('d/m H:i') }}</div>
                                    @else
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold cursor-pointer">
                                            Tandai Sudah Dipesan
                                        </button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada bahan baku yang berada di bawah ROP atau kritis saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
