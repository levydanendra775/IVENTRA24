@extends('layouts.app')

@section('title', 'Katalog Barang Supplier')
@section('page_title', 'Referensi Katalog Barang Supplier')
@section('page_subtitle', 'Data lengkap katalog barang purchasing (Bar, Kitchen, Cleaning, Kemasan, Produksi, Sashet)')

@section('content')
    <form method="GET" action="{{ route('suppliers.catalog') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode, nama barang, atau supplier..."
               class="flex-1 min-w-[200px] rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-amber-500">
        <select name="category" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-amber-500">
            <option value="">Semua Jenis</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode</th>
                        <th class="px-4 py-3 font-semibold">Nama Barang</th>
                        <th class="px-4 py-3 font-semibold">Jenis</th>
                        <th class="px-4 py-3 font-semibold">Supplier</th>
                        <th class="px-4 py-3 font-semibold">Satuan</th>
                        <th class="px-4 py-3 font-semibold text-right">Harga Acuan</th>
                        <th class="px-4 py-3 font-semibold">Frekuensi</th>
                        <th class="px-4 py-3 font-semibold">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $item->code }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->name }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $item->category }}</span></td>
                            <td class="px-4 py-3">{{ $item->supplier_name ?? $item->supplier_source ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $item->unit }} ({{ $item->catalog_qty }})</td>
                            <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($item->reference_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $item->frequency ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-500 max-w-xs">{{ \Illuminate\Support\Str::limit($item->notes ?? '-', 70) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">
            {{ $items->links() }}
        </div>
    </div>
@endsection
