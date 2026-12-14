@props(['status', 'type' => 'stock'])

@php
    $classes = match ($status) {
        'KRITIS', 'KEDALUWARSA' => 'bg-red-100 text-red-800 border-red-200',
        'PESAN ULANG', 'H-3' => 'bg-orange-100 text-orange-800 border-orange-200',
        'MENIPIS', 'H-7' => 'bg-amber-100 text-amber-800 border-amber-200',
        'AMAN', 'OK' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$classes}"]) }}>
    {{ $status }}
</span>
