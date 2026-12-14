@extends('layouts.app')

@section('title', 'Tambah Bahan Baku')
@section('page_title', 'Tambah Data Bahan Baku Baru')
@section('page_subtitle', 'Tambahkan bahan baru ke master persediaan A24 Warkop')

@section('content')
    <div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <form action="{{ route('materials.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('materials._form', ['material' => null])
            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('materials.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold cursor-pointer">Simpan Bahan</button>
            </div>
        </form>
    </div>
@endsection
