@extends('layouts.app')

@section('title', 'Edit Bahan Baku')
@section('page_title', 'Edit Bahan Baku: ' . $material->name)
@section('page_subtitle', 'Perbarui parameter lead time, shelf life, harga acuan, dan stok minimum')

@section('content')
    <div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <form action="{{ route('materials.update', $material) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('materials._form', ['material' => $material])
            <div class="pt-4 border-t border-slate-200 flex items-center justify-between gap-3">
                <button type="button" onclick="if(confirm('Hapus bahan ini beserta seluruh batch dan riwayatnya?')) document.getElementById('delete-material-form').submit();" class="px-4 py-2 rounded-xl border border-red-200 text-red-700 hover:bg-red-50 text-sm font-semibold cursor-pointer">
                    Hapus Bahan
                </button>
                <div class="flex gap-3">
                    <a href="{{ route('materials.show', $material) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </div>
        </form>

        <form id="delete-material-form" action="{{ route('materials.destroy', $material) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
