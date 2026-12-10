{{-- Halaman Dashboard Ketua: menampilkan saldo kas, rekap YTD, antrean persetujuan, dan keputusan terbaru --}}
@extends('layouts.app')

@section('title', 'Dashboard Ketua - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Dashboard Ketua</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Ringkasan pengawasan keuangan per {{ date('d F Y') }}.
            </p>
        </div>
        <div>
            <a href="{{ route('approvals.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Buka Persetujuan</span>
            </a>
        </div>
    </div>

    {{-- Kartu ringkasan metrik pengawasan keuangan --}}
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
                <p class="text-[11px] text-lspgray-muted mt-1">Transaksi Approved</p>
            </div>
        </div>

        <!-- Penerimaan YTD -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Penerimaan YTD</p>
                <div class="w-8 h-8 rounded-lg bg-lspgreen-soft text-lspgreen flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($ytdIncome, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Jan-{{ $monthName }} {{ $year }}</p>
            </div>
        </div>

        <!-- Pengeluaran YTD -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Pengeluaran YTD</p>
                <div class="w-8 h-8 rounded-lg bg-lspred-soft text-lspred flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($ytdExpense, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">
                    {{ $ytdIncome > 0 ? round(($ytdExpense / $ytdIncome) * 100, 1) : 0 }}% dari penerimaan
                </p>
            </div>
        </div>

        <!-- Perlu persetujuan -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Perlu persetujuan</p>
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
        <!-- Persetujuan Terbaru Table (8 Cols) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Persetujuan terbaru</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Prioritaskan transaksi yang menunggu keputusan.</p>
                </div>
                <a href="{{ route('approvals.index') }}" class="text-xs font-semibold text-teal hover:underline">
                    Lihat semua
                </a>
            </div>

            <!-- Yellow Banner -->
            @if($pendingCount > 0)
            <div class="mb-5 p-3.5 rounded-xl bg-lspyellow-soft border border-[#f5dfa8] text-xs flex items-center gap-2.5">
                <svg class="w-4 h-4 text-lspyellow shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div>
                    <span class="font-bold text-[#8a5b0d]">Tindakan diperlukan:</span>
                    <span class="text-[#8a5b0d] ml-1">{{ $pendingCount }} transaksi Pending belum memengaruhi saldo dan laporan.</span>
                </div>
            </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                            <th class="py-3 px-2">ID</th>
                            <th class="py-3 px-2">TANGGAL</th>
                            <th class="py-3 px-2">KATEGORI</th>
                            <th class="py-3 px-2">PENGAJU</th>
                            <th class="py-3 px-2 text-right">JUMLAH</th>
                            <th class="py-3 px-2 text-center">STATUS</th>
                            <th class="py-3 px-2 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-lspgray-border/60">
                        @forelse($pendingTransactions as $t)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3 px-2 font-semibold text-lspgray-text whitespace-nowrap">{{ $t->transaction_code }}</td>
                            <td class="py-3 px-2 text-lspgray-soft whitespace-nowrap">{{ $t->transaction_date->format('d M Y') }}</td>
                            <td class="py-3 px-2 text-lspgray-soft font-medium">{{ $t->category?->name ?? '-' }}</td>
                            <td class="py-3 px-2 text-lspgray-soft">{{ $t->creator?->name ?? 'Dewi Sartika' }}</td>
                            <td class="py-3 px-2 text-right font-semibold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($t->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-lspyellow-soft text-lspyellow">
                                    <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                                    Pending
                                </span>
                            </td>
                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                <a href="{{ route('approvals.index') }}" class="text-teal hover:underline font-semibold">
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-lspgray-muted">Tidak ada transaksi yang menunggu persetujuan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Side Cards (4 Cols) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Kesehatan Arus Kas -->
            <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-sm font-bold text-lspgray-text">Kesehatan arus kas</h2>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                        <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                        Sehat
                    </span>
                </div>
                <p class="text-xs text-lspgray-muted">Realisasi {{ $monthName }} {{ $year }}</p>

                <div class="mt-4">
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-[11px] text-lspgray-soft">Rasio pengeluaran</p>
                            <p class="text-2xl font-bold text-lspgray-text mt-0.5">{{ $expenseRatio }}%</p>
                        </div>
                        <p class="text-[11px] text-lspgray-muted font-medium mb-1">Di bawah batas 70%</p>
                    </div>

                    <div class="w-full h-2 rounded-full bg-lspgray-bg mt-3 overflow-hidden">
                        <div class="h-full bg-teal rounded-full" style="width: {{ min(100, $expenseRatio) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Keputusan Terbaru -->
            <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs">
                <h2 class="text-sm font-bold text-lspgray-text">Keputusan terbaru</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">7 hari terakhir</p>

                <div class="mt-4 space-y-3">
                    @forelse($recentDecisions as $d)
                    <div class="flex items-center justify-between text-xs py-1">
                        <div>
                            <p class="text-lspgray-muted font-mono text-[10px]">{{ $d->transaction_code }}</p>
                            <p class="font-semibold text-lspgray-text">{{ $d->category?->name ?? $d->description }}</p>
                        </div>
                        <div>
                            @if($d->isApproved())
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-lspgreen-soft text-lspgreen">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                Approved
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-lspred-soft text-lspred">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>
                                Rejected
                            </span>
                            @endif
                        </div>
                    </div>
                    @empty
                    <p class="text-xs text-lspgray-muted">Belum ada keputusan baru.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection