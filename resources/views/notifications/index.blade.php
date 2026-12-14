@extends('layouts.app')

@section('title', 'Notifikasi Persediaan')
@section('page_title', 'Pusat Notifikasi Stok & Kedaluwarsa')
@section('page_subtitle', 'Peringatan otomatis stok kritis, pesan ulang (ROP), menipis, serta H-7 / H-3 / kedaluwarsa')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            <a href="{{ route('notifications.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold {{ !$showResolved ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Peringatan Aktif
            </a>
            <a href="{{ route('notifications.index', ['resolved' => 1]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold {{ $showResolved ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Riwayat Selesai
            </a>
        </div>

        <form action="{{ route('notifications.sync') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold cursor-pointer">
                Periksa Stok & Kedaluwarsa Sekarang
            </button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $n)
            @php
                $border = match ($n->severity) {
                    'danger' => 'border-red-200 bg-red-50/60',
                    'warning' => 'border-amber-200 bg-amber-50/60',
                    default => 'border-blue-200 bg-blue-50/60',
                };
            @endphp
            <div class="rounded-2xl border {{ $border }} p-4 flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <x-status-badge :status="str_replace('_', ' ', $n->alert_type)" />
                        <span class="text-sm font-bold text-slate-900">{{ $n->title }}</span>
                        @if($n->is_resolved)
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px] font-semibold">Selesai</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-700">{{ $n->message }}</p>
                    <div class="text-[11px] text-slate-500">
                        Role tujuan: {{ implode(', ', array_map('strtoupper', $n->target_roles ?? [])) }} · Dibuat {{ $n->created_at->format('d/m/Y H:i') }}
                    </div>
                </div>

                @if($n->material)
                    <a href="{{ route('materials.show', $n->material) }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700">
                        Lihat Bahan →
                    </a>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                Tidak ada notifikasi {{ $showResolved ? 'riwayat selesai' : 'aktif' }} untuk role Anda saat ini.
            </div>
        @endforelse
    </div>
@endsection
