{{-- Halaman Dashboard Bendahara: menampilkan saldo kas, arus kas bulan ini, transaksi terbaru, dan progres pos dana --}}
@extends('layouts.app')

@section('title', 'Dashboard Bendahara - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Dashboard Bendahara</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Ringkasan posisi keuangan per {{ date('d F Y') }}.
            </p>
        </div>
        <div>
            <a href="{{ route('transactions.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Input Transaksi</span>
            </a>
        </div>
    </div>

    {{-- Kartu ringkasan metrik keuangan utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Saldo saat ini -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Saldo saat ini</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($currentBalance, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Dari transaksi Approved</p>
            </div>
        </div>

        <!-- Penerimaan bulan ini -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Penerimaan bulan ini</p>
                <div class="w-8 h-8 rounded-lg bg-lspgreen-soft text-lspgreen flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($monthIncome, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgreen mt-1 font-medium">Realisasi {{ $monthName }} {{ $year }}</p>
            </div>
        </div>

        <!-- Pengeluaran bulan ini -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Pengeluaran bulan ini</p>
                <div class="w-8 h-8 rounded-lg bg-lspred-soft text-lspred flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($monthExpense, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">
                    {{ $monthIncome > 0 ? round(($monthExpense / $monthIncome) * 100, 1) : 0 }}% dari penerimaan
                </p>
            </div>
        </div>

        <!-- Menunggu persetujuan -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Menunggu persetujuan</p>
                <div class="w-8 h-8 rounded-lg bg-lspyellow-soft text-lspyellow flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">{{ $pendingCount }} transaksi</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Total Rp {{ number_format($pendingTotalAmount, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Membuat pie chart perbandingan penerimaan dan pengeluaran bulan berjalan. --}}
    @php
    $monthTotal = $monthIncome + $monthExpense;
    $incomePercent = $monthTotal > 0 ? round(($monthIncome / $monthTotal) * 100, 1) : 0;
    $expensePercent = $monthTotal > 0 ? round(($monthExpense / $monthTotal) * 100, 1) : 0;
    $pieStyle = $monthTotal > 0
    ? 'conic-gradient(#0d9488 0% ' . $incomePercent . '%, #a45e22 ' . $incomePercent . '% 100%)'
    : '#e5e7eb';
    @endphp

    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
        <div class="mb-5">
            <h2 class="text-sm font-bold text-lspgray-text">Penerimaan dan pengeluaran bulan ini</h2>
            <p class="text-xs text-lspgray-muted mt-0.5">Realisasi {{ $monthName }} {{ $year }}</p>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div
                class="w-40 h-40 rounded-full shrink-0"
                role="img"
                aria-label="Pie chart penerimaan dan pengeluaran bulan ini"
                style="background: {{ $pieStyle }};"></div>

            <div class="w-full space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-teal shrink-0"></span>
                        <span class="text-xs text-lspgray-soft">Penerimaan</span>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold text-lspgray-text">
                            Rp {{ number_format($monthIncome, 0, ',', '.') }}
                        </p>
                        <p class="text-[11px] text-lspgray-muted">{{ $incomePercent }}%</p>
                    </div>
                </div>

                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#a45e22] shrink-0"></span>
                        <span class="text-xs text-lspgray-soft">Pengeluaran</span>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold text-lspgray-text">
                            Rp {{ number_format($monthExpense, 0, ',', '.') }}
                        </p>
                        <p class="text-[11px] text-lspgray-muted">{{ $expensePercent }}%</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content 2-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Transaksi Terbaru Table (8 Cols) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Transaksi terbaru</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Aktivitas keuangan terbaru lintas status.</p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-teal hover:underline">
                    Lihat semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                            <th class="py-3 px-2">ID</th>
                            <th class="py-3 px-2">TANGGAL</th>
                            <th class="py-3 px-2">JENIS</th>
                            <th class="py-3 px-2">KATEGORI</th>
                            <th class="py-3 px-2 text-right">JUMLAH</th>
                            <th class="py-3 px-2 text-center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-lspgray-border/60">
                        @forelse($recentTransactions as $t)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3 px-2 font-semibold text-lspgray-text whitespace-nowrap">{{ $t->transaction_code }}</td>
                            <td class="py-3 px-2 text-lspgray-soft whitespace-nowrap">{{ $t->transaction_date->format('d M Y') }}</td>
                            <td class="py-3 px-2 text-lspgray-soft">{{ $t->type }}</td>
                            <td class="py-3 px-2 text-lspgray-soft font-medium">{{ $t->category?->name ?? '-' }}</td>
                            <td class="py-3 px-2 text-right font-semibold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($t->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                @if($t->isApproved())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                                    <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                    Approved
                                </span>
                                @elseif($t->isPending())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspyellow-soft text-lspyellow">
                                    <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                                    Pending
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspred-soft text-lspred">
                                    <span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>
                                    Rejected
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-lspgray-muted">Belum ada transaksi.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Side Cards (4 Cols) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Alokasi dana tahun berjalan -->
            <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
                <h2 class="text-sm font-bold text-lspgray-text">Alokasi dana {{ $year }}</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Realisasi transaksi Approved</p>

                <div class="mt-5 space-y-4">
                    @forelse($allocations as $al)
                    @php
                    $spent = $al->spent_amount;
                    $pct = $al->percentage_used;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-lspgray-text">{{ $al->name }}</span>
                            <span class="text-lspgray-soft font-semibold">Rp {{ number_format($spent / 1000000, 1, ',', '.') }} jt</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-lspgray-bg overflow-hidden">
                            <div class="h-full bg-teal rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                    @empty
                    <p class="text-xs text-lspgray-muted">Belum ada data alokasi dana.</p>
                    @endforelse
                </div>
            </div>

            <!-- Status Proses -->
            <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-lspgray-text">Status proses</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspyellow-soft text-lspyellow">
                        <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                        {{ $pendingCount }} Pending
                    </span>
                </div>
                <p class="text-xs text-lspgray-soft leading-relaxed mt-3">
                    Transaksi Pending belum masuk perhitungan saldo hingga disetujui Ketua.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection