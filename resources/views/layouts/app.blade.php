<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'INVENTRA') - A24 Warkop</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
@php
    $authUser = auth()->user();
    $openAlertCount = 0;
    if ($authUser) {
        $openAlertCount = \App\Models\InventoryNotification::query()
            ->where('is_resolved', false)
            ->get()
            ->filter(fn ($n) => $authUser->role === 'owner' || in_array($authUser->role, $n->target_roles ?? [], true))
            ->count();
    }
@endphp

<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-100 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="px-5 py-5 border-b border-slate-800 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500 text-slate-950 font-bold text-sm">A24</span>
                    <span class="text-lg font-bold tracking-tight text-white">INVENTRA</span>
                </div>
                <p class="text-xs text-slate-400 mt-1">Inventory Tracking A24 Warkop</p>
            </div>
            <button type="button" onclick="document.getElementById('sidebar').classList.add('-translate-x-full')" class="lg:hidden text-slate-400 hover:text-white">
                ✕
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Dashboard Analitik</span>
            </a>

            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Notifikasi Stok</span>
                @if($openAlertCount > 0)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ request()->routeIs('notifications.*') ? 'bg-slate-900 text-amber-400' : 'bg-red-500 text-white' }}">
                        {{ $openAlertCount }}
                    </span>
                @endif
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Operasional Stok</div>

            <a href="{{ route('materials.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('materials.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                Master Bahan & ROP
            </a>

            @if($authUser->hasRole('owner', 'admin', 'purchasing'))
                <a href="{{ route('batches.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('batches.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Barang Masuk (Batch)
                </a>
            @endif

            @if($authUser->hasRole('owner', 'admin', 'barista'))
                <a href="{{ route('usages.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('usages.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Pemakaian Bahan (FEFO)
                </a>
            @endif

            @if($authUser->hasRole('owner', 'admin'))
                <a href="{{ route('opnames.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('opnames.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Stock Opname & Waste
                </a>
            @endif

            @if($authUser->hasRole('owner', 'admin', 'purchasing'))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pengadaan & Analisa</div>

                <a href="{{ route('purchasing.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('purchasing.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Rekomendasi Pembelian
                </a>

                <a href="{{ route('suppliers.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('suppliers.index') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Data Supplier
                </a>

                <a href="{{ route('suppliers.catalog') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('suppliers.catalog') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Katalog Supplier
                </a>

                <a href="{{ route('reports.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Laporan Persediaan
                </a>
            @endif

            @if($authUser->hasRole('owner', 'admin'))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sistem</div>

                <a href="{{ route('settings.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Parameter ROP & SS
                </a>
            @endif

            @if($authUser->hasRole('owner'))
                <a href="{{ route('users.index') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('users.*') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Manajemen Pengguna
                </a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800 bg-slate-950/50">
            <div class="text-xs font-semibold text-white truncate">{{ $authUser->name }}</div>
            <div class="text-[11px] text-amber-400 font-medium mt-0.5">{{ $authUser->roleLabel() }}</div>
            <form action="{{ route('logout') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-medium transition">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('sidebar').classList.remove('-translate-x-full')" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">
                    ☰
                </button>
                <div>
                    <h1 class="text-lg font-bold text-slate-900">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="text-xs text-slate-500">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                    {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}
                </span>
                <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $openAlertCount > 0 ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                    <span>Peringatan</span>
                    <span class="px-1.5 py-0.5 rounded-full {{ $openAlertCount > 0 ? 'bg-red-600 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $openAlertCount }}</span>
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-6">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start justify-between gap-3">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <div class="font-semibold mb-1">Terjadi kesalahan input:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
