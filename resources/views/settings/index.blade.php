@extends('layouts.app')

@section('title', 'Parameter ROP & Safety Stock')
@section('page_title', 'Pengaturan Parameter Pengendalian Persediaan')
@section('page_subtitle', 'Sesuai kesepakatan Owner & Tim pada sheet Petunjuk (Z-Score dihitung otomatis dari Service Level)')

@section('content')
    <div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-5">
        <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 flex items-center justify-between text-xs">
            <div>
                <div class="font-bold text-amber-900">Nilai Z-Score Otomatis (NORMSINV)</div>
                <div class="text-amber-800 mt-0.5">Dihitung otomatis dari Tingkat Layanan (Service Level = {{ $computed['service_level'] * 100 }}%)</div>
            </div>
            <div class="text-2xl font-extrabold font-mono text-amber-900">Z = {{ $computed['z_value'] }}</div>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="divide-y divide-slate-100">
                @foreach($settings as $s)
                    <div class="py-3 grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-800">{{ $s->label }}</label>
                            <p class="text-xs text-slate-500">{{ $s->description }}</p>
                        </div>
                        <div>
                            <input type="number" step="0.01" name="settings[{{ $s->key }}]" value="{{ (float) $s->value }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono text-right outline-none focus:border-amber-500">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-slate-200 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold cursor-pointer">
                    Simpan Parameter & Hitung Ulang Notifikasi
                </button>
            </div>
        </form>
    </div>
@endsection
