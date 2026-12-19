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
                    <input type="password" name="password" id="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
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

            <div class="mt-6 pt-5 border-t border-slate-200">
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
    function fillCreds(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password123';
    }
</script>
</body>
</html>
