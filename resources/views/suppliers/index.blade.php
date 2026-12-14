@extends('layouts.app')

@section('title', 'Data Supplier')
@section('page_title', 'Database Supplier A24 Warkop')
@section('page_subtitle', 'Daftar kontak supplier, cabang yang dilayani, serta barang yang dipasok')

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            <form method="GET" action="{{ route('suppliers.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex gap-3">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama supplier, no. telepon, atau barang..."
                       class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-amber-500 outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">Cari</button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Nama Supplier</th>
                                <th class="px-4 py-3 font-semibold">No. Telepon / WA</th>
                                <th class="px-4 py-3 font-semibold">Barang Dipasok</th>
                                <th class="px-4 py-3 font-semibold">Cabang</th>
                                <th class="px-4 py-3 font-semibold text-center">Bahan Terkait</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($suppliers as $s)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $s->name }}</div>
                                        @if($s->catalog_alias)
                                            <div class="text-[11px] text-slate-500">Alias katalog: {{ $s->catalog_alias }}</div>
                                        @endif
                                        @if($s->needs_confirmation)
                                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Perlu Konfirmasi</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono text-slate-700">{{ $s->phone ?? '-' }}</td>
                                    <td class="px-4 py-3 max-w-xs text-slate-600">{{ \Illuminate\Support\Str::limit($s->supplied_items ?? '-', 90) }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $s->branches ?? '-' }}</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ $s->materials_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if(auth()->user()->hasRole('owner', 'admin'))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Tambah Supplier Baru</h2>
                <form action="{{ route('suppliers.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Supplier *</label>
                        <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Alias di Katalog</label>
                        <input type="text" name="catalog_alias" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Cabang Dilayani</label>
                        <input type="text" name="branches" placeholder="A24 Njoyo, A24 Plus..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Barang yang Dipasok</label>
                        <textarea name="supplied_items" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                        <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm cursor-pointer">
                        Simpan Supplier
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
