{{-- Layout utama aplikasi terautentikasi: memuat sidebar navigasi sesuai role, top header, flash alert, dan konten halaman --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'NERAFIN')</title>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0b1f3a',
                            dark: '#071527',
                            soft: '#133a58',
                            light: '#1b4168',
                        },
                        teal: {
                            DEFAULT: '#0f9188',
                            dark: '#0d8179',
                            soft: '#e8f7f5',
                        },
                        lspgreen: {
                            DEFAULT: '#159570',
                            soft: '#e8f7f1',
                        },
                        lspred: {
                            DEFAULT: '#dd4545',
                            soft: '#fdeeee',
                        },
                        lspyellow: {
                            DEFAULT: '#c78315',
                            soft: '#fff5df',
                        },
                        lspgray: {
                            bg: '#f4f7fa',
                            card: '#ffffff',
                            border: '#dce4ec',
                            text: '#172033',
                            soft: '#60708a',
                            muted: '#8d9bb0',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
<body class="bg-lspgray-bg text-lspgray-text min-h-screen antialiased flex flex-col">
    <div class="flex min-h-screen">
        {{-- Sidebar navigasi dinamis berdasarkan role (Bendahara / Ketua) --}}
        <aside class="w-64 bg-navy text-white flex flex-col justify-between shrink-0 min-h-screen">
            <div>
                <!-- Brand Header -->
                <div class="p-6 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal flex items-center justify-center text-white shadow-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-base font-semibold leading-tight tracking-wide">NERAFIN</h1>
                        <p class="text-xs text-[#91a0b5] mt-0.5">Administrasi Terpadu</p>
                    </div>
                </div>

                <!-- Navigation Links -->
                <div class="px-4 py-2">
                    @auth
                        @if(Auth::user()->isBendahara())
                            <p class="text-[11px] font-semibold text-[#8d9bb0] uppercase tracking-wider px-3 mb-2">Menu Bendahara</p>
                            <nav class="space-y-1">
                                <!-- Dashboard -->
                                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                                    </svg>
                                    <span>Dashboard</span>
                                </a>

                                <!-- Master -->
                                <a href="{{ route('categories.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('categories.*') || request()->routeIs('assessors.*') || request()->routeIs('fund-allocations.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zm0 5h16M9 4v16"></path>
                                    </svg>
                                    <span>Master</span>
                                </a>

                                <!-- Transaksi -->
                                <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('transactions.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                    </svg>
                                    <span>Transaksi</span>
                                </a>

                                <!-- Tabungan Asesor -->
                                <a href="{{ route('assessor-savings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('assessor-savings.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                    <span>Tabungan Asesor</span>
                                </a>

                                <!-- Buku Kas -->
                                <a href="{{ route('cash-book.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('cash-book.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                    </svg>
                                    <span>Buku Kas</span>
                                </a>

                                <!-- Laporan -->
                                <a href="{{ route('financial-reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('financial-reports.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                    <span>Laporan</span>
                                </a>
                            </nav>
                        @elseif(Auth::user()->isKetua())
                            <p class="text-[11px] font-semibold text-[#8d9bb0] uppercase tracking-wider px-3 mb-2">Menu Ketua</p>
                            <nav class="space-y-1">
                                <!-- Dashboard -->
                                <a href="{{ route('ketua.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ketua.dashboard') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                                    </svg>
                                    <span>Dashboard</span>
                                </a>

                                <!-- Persetujuan with Pending Badge -->
                                @php
                                    $pendingApprovalsCount = \App\Models\Transaction::where('status', 'pending')->count();
                                @endphp
                                <a href="{{ route('approvals.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('approvals.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <div class="flex items-center gap-3">
                                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span>Persetujuan</span>
                                    </div>
                                    @if($pendingApprovalsCount > 0)
                                        <span class="w-5 h-5 rounded-full bg-lspyellow text-navy text-xs font-bold flex items-center justify-center">{{ $pendingApprovalsCount }}</span>
                                    @endif
                                </a>

                                <!-- Buku Kas -->
                                <a href="{{ route('cash-book.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('cash-book.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                    </svg>
                                    <span>Buku Kas</span>
                                </a>

                                <!-- Laporan -->
                                <a href="{{ route('financial-reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('financial-reports.*') ? 'bg-navy-soft text-white' : 'text-[#8d9bb0] hover:text-white hover:bg-navy-dark' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                    <span>Laporan</span>
                                </a>
                            </nav>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Bottom Info Card -->
            <div class="p-4">
                <div class="bg-navy-soft/60 border border-white/5 rounded-xl p-4 text-xs">
                    <div class="flex items-center gap-2 text-teal font-medium mb-1">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Data terkendali</span>
                    </div>
                    <p class="text-[#8d9bb0] leading-relaxed">
                        Hanya transaksi Approved yang memengaruhi saldo.
                    </p>
                </div>
            </div>
        </aside>

        {{-- Area konten utama: topbar profil, notifikasi flash, dan isi halaman --}}
        <div class="flex-1 flex flex-col min-w-0">
            <!-- TOP HEADER -->
            <header class="h-16 bg-white border-b border-lspgray-border flex items-center justify-between px-8 sticky top-0 z-30 shadow-xs">
                <!-- Left Title / Org -->
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-teal" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <span class="font-semibold text-sm text-lspgray-text">NERAFIN</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#e8f3ff] text-[#1366c8]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#1366c8]"></span>
                        Tahun Buku 2026
                    </span>
                </div>

                <!-- Right Profile & Notification -->
                <div class="flex items-center gap-4">
                    <!-- Notification Bell -->
                    <button type="button" class="w-9 h-9 rounded-full border border-lspgray-border flex items-center justify-center text-lspgray-soft hover:bg-lspgray-bg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </button>

                    <!-- User Profile Dropdown / Pill -->
                    @auth
                        @php
                            $user = Auth::user();
                            $initials = collect(explode(' ', $user->name))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                        @endphp
                        <div class="relative group">
                            <div class="flex items-center gap-2.5 pl-2 pr-1 py-1 rounded-full border border-lspgray-border hover:bg-lspgray-bg cursor-pointer transition-colors">
                                <div class="w-8 h-8 rounded-full bg-[#e8f7f5] text-teal text-xs font-bold flex items-center justify-center">
                                    {{ $initials }}
                                </div>
                                <div class="text-left pr-1">
                                    <p class="text-xs font-semibold leading-tight text-lspgray-text">{{ $user->name }}</p>
                                    <p class="text-[10px] text-lspgray-muted leading-tight capitalize">{{ $user->role }}</p>
                                </div>
                                <svg class="w-3.5 h-3.5 text-lspgray-soft mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>

                            <!-- Dropdown Menu -->
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-lspgray-border py-1.5 hidden group-hover:block z-50">
                                <div class="px-4 py-2 border-b border-lspgray-border">
                                    <p class="text-xs font-semibold text-lspgray-text">{{ $user->name }}</p>
                                    <p class="text-[11px] text-lspgray-muted truncate">{{ $user->email }}</p>
                                </div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-lspred hover:bg-red-50 flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                        </svg>
                                        <span>Keluar (Logout)</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </header>

            {{-- Pesan notifikasi sukses, error, atau validasi dari controller --}}
            <!-- FLASH ALERTS -->
            <div class="px-8 pt-4">
                @if(session('success'))
                    <div class="p-4 mb-4 rounded-xl bg-lspgreen-soft border border-[#a3e3cd] text-[#0d6e50] text-sm flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-lspgreen shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-lspgreen hover:text-[#0d6e50] font-bold">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 mb-4 rounded-xl bg-lspred-soft border border-[#f5b8b8] text-[#a82222] text-sm flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-lspred shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-lspred hover:text-[#a82222] font-bold">&times;</button>
                    </div>
                @endif
            </div>

            <!-- PAGE CONTENT -->
            <main class="flex-1 p-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
