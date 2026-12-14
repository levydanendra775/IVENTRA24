@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna & Hak Akses')
@section('page_subtitle', 'Khusus Owner: kelola akun dan pembagian role (Owner, Admin Gudang, Purchasing, Karyawan/Barista)')

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tambah Pengguna Baru</h2>
            <form action="{{ route('users.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                    <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Role / Peran *</label>
                    <select name="role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                        @foreach($roles as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Telepon</label>
                    <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi *</label>
                    <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-amber-500">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm cursor-pointer">
                    Simpan Pengguna
                </button>
            </form>
        </div>

        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Daftar Pengguna Sistem</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <form action="{{ route('users.update', $u) }}" method="POST" class="p-4 flex flex-wrap items-center gap-3 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="flex-1 min-w-[160px]">
                            <input type="text" name="name" value="{{ $u->name }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900">
                            <input type="email" name="email" value="{{ $u->email }}" required class="w-full mt-1 rounded-lg border border-slate-200 px-2.5 py-1 text-slate-600">
                        </div>
                        <div>
                            <select name="role" class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-semibold">
                                @foreach($roles as $key => $label)
                                    <option value="{{ $key }}" @selected($u->role === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="mt-1 flex items-center gap-2">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" @checked($u->is_active) class="rounded border-slate-300 text-amber-500">
                                    <span>Aktif</span>
                                </label>
                                <input type="password" name="password" placeholder="Sandi baru (opsional)" class="w-32 rounded-lg border border-slate-200 px-2 py-1 text-[11px]">
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endsection
