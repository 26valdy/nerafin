{{-- Halaman Buku Kas: menampilkan mutasi transaksi approved secara kronologis beserta saldo berjalan dan ekspor CSV --}}
@extends('layouts.app')

@section('title', 'Buku Kas - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Buku Kas</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Mutasi kas dari transaksi Approved secara kronologis.
            </p>
        </div>
        <div>
            <!-- Unduh Buku Kas Button (from UI/UX 14) -->
            <a
                href="{{ route('cash-book.export', request()->query()) }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span>Unduh Buku Kas</span>
            </a>
        </div>
    </div>

    <!-- Top 4 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Saldo awal periode -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Saldo awal periode</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($periodOpeningBalance, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">01 {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</p>
            </div>
        </div>

        <!-- Total penerimaan -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total penerimaan</p>
                <div class="w-8 h-8 rounded-lg bg-lspgreen-soft text-lspgreen flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalPeriodIncome, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgreen mt-1 font-medium">{{ $transactions->where('type', 'Penerimaan')->count() }} transaksi Approved</p>
            </div>
        </div>

        <!-- Total pengeluaran -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total pengeluaran</p>
                <div class="w-8 h-8 rounded-lg bg-lspred-soft text-lspred flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalPeriodExpense, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspred mt-1 font-medium">{{ $transactions->where('type', 'Pengeluaran')->count() }} transaksi Approved</p>
            </div>
        </div>

        <!-- Saldo akhir periode -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Saldo akhir periode</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($periodEndingBalance, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Per {{ date('d F Y') }}</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Mutasi kas {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Urutan saldo diperbarui setelah setiap transaksi Approved.</p>
            </div>

            <!-- Month & Pos Dana Filters -->
            <form method="GET" action="{{ route('cash-book.index') }}" class="flex items-center gap-3">
                <div class="px-3 py-1.5 bg-white border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <select name="month" onchange="this.form.submit()" class="bg-transparent focus:outline-none cursor-pointer">
                        @foreach([1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'] as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $month == $mNum ? 'selected' : '' }}>{{ $mName }} {{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <select name="pos_dana" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua" {{ request('pos_dana') == 'Semua' ? 'selected' : '' }}>Semua pos dana</option>
                    @foreach($allocations as $al)
                        <option value="{{ $al->id }}" {{ request('pos_dana') == $al->id ? 'selected' : '' }}>{{ $al->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Blue Alert Banner -->
        <div class="p-3.5 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <span class="font-bold text-[#145a8a]">Kebijakan buku kas:</span>
                <span class="text-[#1e6ca3] ml-1">Transaksi Pending dan Rejected tidak ditampilkan maupun dihitung dalam saldo.</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                        <th class="py-3 px-3">TANGGAL</th>
                        <th class="py-3 px-3">REFERENSI</th>
                        <th class="py-3 px-3">KETERANGAN</th>
                        <th class="py-3 px-3 text-right">PENERIMAAN</th>
                        <th class="py-3 px-3 text-right">PENGELUARAN</th>
                        <th class="py-3 px-3 text-right">SALDO</th>
                        <th class="py-3 px-3">POS DANA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($mutations as $m)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors {{ $m['reference'] === 'SALDO-AWAL' ? 'bg-lspgray-bg/40 font-semibold' : '' }}">
                            <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $m['date'] }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $m['reference'] }}</td>
                            <td class="py-3.5 px-3 font-medium text-lspgray-text max-w-xs truncate">{{ $m['description'] }}</td>
                            <td class="py-3.5 px-3 text-right font-medium text-lspgreen whitespace-nowrap">
                                {{ $m['income'] ? 'Rp ' . number_format($m['income'], 0, ',', '.') : '—' }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-medium text-lspred whitespace-nowrap">
                                {{ $m['expense'] ? 'Rp ' . number_format($m['expense'], 0, ',', '.') : '—' }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-bold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($m['balance'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $m['pos_dana'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-lspgray-muted">Tidak ada mutasi buku kas pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer -->
        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            <div>
                {{ $transactionCount }} mutasi Approved pada periode ini
            </div>
            <div class="text-lspgreen font-medium flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>Saldo terverifikasi</span>
            </div>
        </div>
    </div>
</div>
@endsection
