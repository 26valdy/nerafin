{{-- Halaman login aplikasi: panel kiri informasi sistem & panel kanan form kredensial --}}
@extends('layouts.guest')

@section('title', 'Login - NERAFIN')

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    {{-- Panel kiri: branding dan ringkasan fitur aplikasi --}}
    <div class="lg:col-span-5 bg-navy text-white flex flex-col justify-between p-12 lg:p-16">
        <!-- Brand Header -->
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-teal flex items-center justify-center text-white shadow-sm">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
            <div>
                <h1 class="text-base font-semibold leading-tight tracking-wide">NERAFIN</h1>
                <p class="text-xs text-[#94a7bf] mt-0.5">Sistem Pengelolaan Keuangan NERAFIN</p>
            </div>
        </div>

        <!-- Center Content -->
        <div class="py-12">
            <div class="w-12 h-12 rounded-xl bg-navy-soft flex items-center justify-center text-teal mb-6">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
            </div>
            <h2 class="text-3xl font-bold tracking-tight text-white leading-snug max-w-md">
                Administrasi keuangan yang tertib dan tepercaya.
            </h2>
            <p class="text-sm text-[#94a7bf] mt-4 leading-relaxed max-w-sm">
                Kelola penerimaan, pengeluaran, tabungan asesor, buku kas, dan laporan dalam satu sistem terpadu.
            </p>

            <div class="mt-8 space-y-3.5">
                <div class="flex items-center gap-3 text-sm text-[#c8d4e1]">
                    <div class="w-5 h-5 rounded-full border border-teal flex items-center justify-center text-teal">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span>Jejak persetujuan yang transparan</span>
                </div>
                <div class="flex items-center gap-3 text-sm text-[#c8d4e1]">
                    <div class="w-5 h-5 rounded-full border border-teal flex items-center justify-center text-teal">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span>Perhitungan saldo berbasis transaksi Approved</span>
                </div>
                <div class="flex items-center gap-3 text-sm text-[#c8d4e1]">
                    <div class="w-5 h-5 rounded-full border border-teal flex items-center justify-center text-teal">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span>Data keuangan tersimpan aman</span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-xs text-[#8d9bb0]">
            &copy; 2026 NERAFIN
        </div>
    </div>

    <!-- RIGHT LOGIN FORM -->
    <div class="lg:col-span-7 bg-lspgray-bg flex items-center justify-center p-6 lg:p-12">
        <div class="w-full max-w-md bg-white rounded-2xl border border-lspgray-border p-8 lg:p-10 shadow-sm">
            <h2 class="text-2xl font-bold text-lspgray-text">Selamat datang</h2>
            <p class="text-xs text-lspgray-soft mt-1.5 leading-relaxed">
                Masuk menggunakan akun resmi untuk mengakses Sistem Pengelolaan Keuangan NERAFIN.
            </p>

            <!-- Error Banner -->
            @if($errors->any())
                <div class="mt-6 p-4 rounded-xl bg-lspred-soft border border-[#f5b8b8] text-lspred text-xs">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-lspred shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <p class="font-semibold text-[#a82222]">Data belum valid</p>
                            <p class="text-[#b53434] mt-0.5">Lengkapi email dan password sebelum melanjutkan.</p>
                        </div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
                @csrf

                <!-- Email Input -->
                <div>
                    <label for="email" class="block text-xs font-semibold text-lspgray-text mb-1.5">
                        Alamat email *
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-lspgray-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            value="{{ old('email', 'bendahara@lsp-nusantara.id') }}"
                            placeholder="nama@lsp-nusantara.id"
                            class="w-full pl-10 pr-4 py-2.5 bg-white border {{ $errors->has('email') ? 'border-lspred focus:border-lspred focus:ring-lspred/20' : 'border-lspgray-border focus:border-teal focus:ring-teal/20' }} rounded-xl text-sm text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:ring-2 transition-colors"
                            required
                        >
                    </div>
                    @error('email')
                        <p class="text-[11px] text-lspred mt-1 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Password Input -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-lspgray-text mb-1.5">
                        Password *
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-lspgray-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            value="Bendahara123"
                            placeholder="Masukkan password"
                            class="w-full pl-10 pr-4 py-2.5 bg-white border {{ $errors->has('password') ? 'border-lspred focus:border-lspred focus:ring-lspred/20' : 'border-lspgray-border focus:border-teal focus:ring-teal/20' }} rounded-xl text-sm text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:ring-2 transition-colors"
                            required
                        >
                    </div>
                    @error('password')
                        <p class="text-[11px] text-lspred mt-1 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Remember & Forgot Password -->
                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-lspgray-soft">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-lspgray-border text-teal focus:ring-teal/20">
                        <span>Ingat saya</span>
                    </label>
                    <a href="javascript:void(0)" class="text-teal hover:underline font-medium">Lupa password?</a>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 bg-teal hover:bg-teal-dark text-white rounded-xl text-sm font-semibold flex items-center justify-center gap-2 shadow-sm transition-colors"
                    >
                        <span>Masuk ke Sistem</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </button>
                </div>
            </form>

            <div class="mt-8 text-center">
                <p class="text-[11px] text-lspgray-muted">
                    Akses dibatasi untuk Bendahara dan Ketua LSP yang berwenang.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
