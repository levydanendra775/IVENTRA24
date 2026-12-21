<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - INVENTRA A24 Warkop</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-slate-200">
        <div class="bg-slate-950 px-6 py-6 text-center border-b border-slate-800">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-amber-500 text-slate-950 font-extrabold text-lg mb-3">A24</div>
            <h1 class="text-xl font-bold text-white">INVENTRA</h1>
            <p class="text-xs text-slate-400 mt-1">Sistem Informasi Inventory Tracking A24 Warkop (FEFO · ROP · Safety Stock)</p>
        </div>

        <div class="p-6">
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                           placeholder="nama@a24warkop.id"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <div class="relative">
                        <input type="password" name="password" id="password" required
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-12 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                        <button type="button" id="password-toggle" onclick="togglePasswordVisibility()"
                                aria-label="Lihat kata sandi" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-500 hover:text-slate-800 focus:outline-none focus:text-slate-800">
                            <svg data-eye-icon class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12s-3.5 6.25-9.75 6.25S2.25 12 2.25 12Z"/>
                                <circle cx="12" cy="12" r="2.75"/>
                            </svg>
                            <svg data-eye-off-icon class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m3 3 18 18M10.58 10.59a2 2 0 0 0 2.83 2.83"/>
                                <path d="M9.88 5.09A10.7 10.7 0 0 1 12 4.88c6.25 0 9.75 7.12 9.75 7.12a17.6 17.6 0 0 1-3.1 3.97M6.61 6.61C3.85 8.43 2.25 12 2.25 12s3.5 7.12 9.75 7.12a10.7 10.7 0 0 0 3.18-.48"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-2.5 text-sm transition cursor-pointer">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="hidden mt-6 pt-5 border-t border-slate-200">
                <p class="text-xs font-semibold text-slate-500 mb-2.5">Akun Uji Coba Multi-Role (Kata sandi: <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">password123</code>):</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="fillCreds('owner@a24warkop.id')" class="px-2.5 py-2 rounded-lg border border-slate-200 hover:border-amber-400 hover:bg-amber-50 text-left transition">
                        <div class="font-bold text-slate-800">Owner</div>
                        <div class="text-slate-500 truncate">owner@a24warkop.id</div>
                    </button>
                    <button type="button" onclick="fillCreds('admin@a24warkop.id')" class="px-2.5 py-2 rounded-lg border border-slate-200 hover:border-amber-400 hover:bg-amber-50 text-left transition">
                        <div class="font-bold text-slate-800">Admin Gudang</div>
                        <div class="text-slate-500 truncate">admin@a24warkop.id</div>
                    </button>
                    <button type="button" onclick="fillCreds('purchasing@a24warkop.id')" class="px-2.5 py-2 rounded-lg border border-slate-200 hover:border-amber-400 hover:bg-amber-50 text-left transition">
                        <div class="font-bold text-slate-800">Purchasing</div>
                        <div class="text-slate-500 truncate">purchasing@a24warkop.id</div>
                    </button>
                    <button type="button" onclick="fillCreds('barista@a24warkop.id')" class="px-2.5 py-2 rounded-lg border border-slate-200 hover:border-amber-400 hover:bg-amber-50 text-left transition">
                        <div class="font-bold text-slate-800">Karyawan / Barista</div>
                        <div class="text-slate-500 truncate">barista@a24warkop.id</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility() {
        const password = document.getElementById('password');
        const toggle = document.getElementById('password-toggle');
        const isHidden = password.type === 'password';

        password.type = isHidden ? 'text' : 'password';
        toggle.querySelector('[data-eye-icon]').classList.toggle('hidden', isHidden);
        toggle.querySelector('[data-eye-off-icon]').classList.toggle('hidden', !isHidden);
        toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
        toggle.setAttribute('aria-pressed', String(isHidden));
    }

    function fillCreds(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password123';
    }
</script>
</body>
</html>
