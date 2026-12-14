@extends('layouts.app')

@section('title', 'Akses Ditolak')
@section('page_title', 'Akses Ditolak (403)')

@section('content')
    <div class="bg-white rounded-2xl border border-red-200 p-8 max-w-lg mx-auto text-center space-y-4">
        <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600 font-bold text-lg">!</div>
        <h2 class="text-lg font-bold text-slate-900">Anda Tidak Memiliki Hak Akses</h2>
        <p class="text-sm text-slate-600">{{ $exception->getMessage() ?: 'Halaman atau tindakan ini hanya tersedia untuk role tertentu.' }}</p>
        <a href="{{ route('dashboard') }}" class="inline-block px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold">
            Kembali ke Dashboard
        </a>
    </div>
@endsection
