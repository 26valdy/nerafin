{{-- Halaman Laporan Keuangan: ringkasan surplus/defisit, grafik tren bulanan, rekap per kategori, serta ekspor CSV/PDF --}}
@extends('layouts.app')

@section('title', 'Laporan Keuangan - NERAFIN')

@section('content')
{{-- Hitung nilai puncak (dalam jutaan) untuk menentukan skala tinggi batang grafik tren bulanan --}}
@php
$maxMillions = collect($monthlyTrend ?? [])->reduce(function ($carry, $item) {
$peak = max((float) ($item['income_in_millions'] ?? 0), (float) ($item['expense_in_millions'] ?? 0));
return max($carry, $peak);
}, 0);
$maxMillions = $maxMillions > 0 ? $maxMillions : 1;
@endphp

<div class="min-w-0 space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Laporan Keuangan</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Rekap transaksi Approved untuk kebutuhan evaluasi dan audit.
            </p>
        </div>
        <!-- Export Action Buttons (UI/UX 15) -->
        <div class="flex items-center gap-3 shrink-0">
            <a
                href="{{ route('financial-reports.export-pdf', request()->query()) }}"
                target="_blank"
                class="inline-flex items-center gap-2 px-3.5 py-2 bg-white border border-lspgray-border hover:bg-lspgray-bg text-lspgray-text rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <span>Tampilan Cetak</span>
            </a>
            <!-- <a
                href="{{ route('financial-reports.export-excel', request()->query()) }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span>Ekspor CSV</span>
            </a> -->
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="min-w-0 bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
        <form method="GET" action="{{ route('financial-reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Periode mulai</label>
                <input
                    type="date"
                    name="start_date"
                    value="{{ $startDate }}"
                    class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
            </div>

            <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Periode akhir</label>
                <input
                    type="date"
                    name="end_date"
                    value="{{ $endDate }}"
                    class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Pos dana</label>
                <select name="pos_dana" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua" {{ request('pos_dana') == 'Semua' ? 'selected' : '' }}>Semua pos dana</option>
                    @foreach($allocations as $al)
                    <option value="{{ $al->id }}" {{ request('pos_dana') == $al->id ? 'selected' : '' }}>{{ $al->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <button
                    type="submit"
                    class="w-full py-2 px-4 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold transition-colors flex items-center justify-center gap-2 shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <span>Tampilkan Laporan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Top 4 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Penerimaan -->
        <div class="min-w-0 bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total penerimaan</p>
                <div class="w-8 h-8 rounded-lg bg-lspgreen-soft text-lspgreen flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalIncome, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">{{ $incomeCount }} transaksi Approved</p>
            </div>
        </div>

        <!-- Total Pengeluaran -->
        <div class="min-w-0 bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total pengeluaran</p>
                <div class="w-8 h-8 rounded-lg bg-lspred-soft text-lspred flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalExpense, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">{{ $expenseCount }} transaksi Approved</p>
            </div>
        </div>

        <!-- Surplus Periode -->
        <div class="min-w-0 bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Surplus periode</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($surplus, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgreen mt-1 font-medium">{{ $surplusPercentage }}% dari penerimaan</p>
            </div>
        </div>

        <!-- Saldo Akhir -->
        <div class="min-w-0 bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Saldo akhir</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">
                    {{ $endingBalance !== null ? 'Rp ' . number_format($endingBalance, 0, ',', '.') : 'Tidak tersedia' }}
                </h3>
                <p class="text-[11px] text-lspgray-muted mt-1">
                    {{ $endingBalance !== null ? 'Saldo sampai akhir periode, termasuk saldo awal tahun' : 'Saldo awal belum tersedia per pos dana' }}
                </p>
            </div>
        </div>
    </div>

    <!-- 2 Columns: Rekap per Kategori & Tren Bulanan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Rekap per Kategori (8 cols) -->
        <div class="min-w-0 lg:col-span-8 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Rekap per kategori</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">{{ \Carbon\Carbon::parse($startDate)->format('d F Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                            <th class="py-3 px-3">KATEGORI</th>
                            <th class="py-3 px-3">JENIS</th>
                            <th class="py-3 px-3 text-center">TRANSAKSI</th>
                            <th class="py-3 px-3 text-right">TOTAL</th>
                            <th class="py-3 px-3 text-right">PORSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-lspgray-border/60">
                        @forelse($categoriesBreakdown as $cb)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $cb['name'] }}</td>
                            <td class="py-3.5 px-3 whitespace-nowrap">{{ $cb['type'] }}</td>
                            <td class="py-3.5 px-3 text-center text-lspgray-soft">{{ $cb['count'] }}</td>
                            <td class="py-3.5 px-3 text-right font-medium text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($cb['total'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-semibold text-teal whitespace-nowrap">
                                {{ $cb['portion'] }}%
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-lspgray-muted">Belum ada transaksi Approved pada periode ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tren Bulanan Bar Chart (4 cols) -->
        <div id="monthly-trend-card" class="min-w-0 lg:col-span-4 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Tren bulanan</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Sentuh atau arahkan kursor ke batang untuk detail</p>
                </div>
            </div>

            <!-- Panel Detail Saat Disentuh / Dipilih -->
            <div
                id="trend-detail-panel"
                class="hidden rounded-xl bg-lspgray-bg border border-lspgray-border px-3.5 py-2.5 text-xs transition-all">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span id="trend-detail-label" class="font-bold text-lspgray-text">-</span>
                    <button
                        type="button"
                        id="trend-detail-close"
                        class="text-[11px] text-lspgray-muted hover:text-lspgray-text font-medium">
                        Tutup
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-teal shrink-0"></span>
                        <span class="text-lspgray-soft">Masuk:</span>
                        <span id="trend-detail-income" class="font-semibold text-lspgray-text">-</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#a45e22] shrink-0"></span>
                        <span class="text-lspgray-soft">Keluar:</span>
                        <span id="trend-detail-expense" class="font-semibold text-lspgray-text">-</span>
                    </div>
                </div>
            </div>

            <!-- Custom Clean Bar Chart -->
            <div class="pt-2 pb-2 min-w-0">
                <div class="overflow-x-auto pb-1">
                    <div class="min-w-full w-max h-44 flex items-end justify-between gap-2 sm:gap-3 px-2 border-b border-lspgray-border">
                        @forelse($monthlyTrend as $mt)
                        @php
                        $incVal = (float) ($mt['income_in_millions'] ?? 0);
                        $expVal = (float) ($mt['expense_in_millions'] ?? 0);
                        $incHeight = $incVal > 0 ? max(8, min(100, ($incVal / $maxMillions) * 100)) : 0;
                        $expHeight = $expVal > 0 ? max(8, min(100, ($expVal / $maxMillions) * 100)) : 0;
                        @endphp
                        <div
                            role="button"
                            tabindex="0"
                            data-month-col
                            data-label="{{ $mt['label'] }}"
                            data-income="{{ $mt['income_in_millions'] }}"
                            data-expense="{{ $mt['expense_in_millions'] }}"
                            class="min-w-[28px] flex-1 flex flex-col items-center gap-1.5 h-full justify-end cursor-pointer rounded-t-lg hover:bg-lspgray-bg/70 focus:outline-none focus:bg-lspgray-bg/70 transition-colors select-none px-0.5">
                            <div class="w-full flex items-end justify-center gap-0.5 sm:gap-1 h-36">
                                <!-- Penerimaan Bar (Teal) -->
                                <div
                                    class="w-2 sm:w-2.5 bg-teal hover:bg-teal-dark rounded-t transition-all relative group"
                                    style="height: {{ $incHeight }}%">
                                    <div class="hidden lg:group-hover:block absolute -top-7 left-1/2 -translate-x-1/2 bg-navy text-white text-[9px] px-1.5 py-0.5 rounded shadow whitespace-nowrap z-20 pointer-events-none">
                                        {{ $mt['income_in_millions'] }} jt
                                    </div>
                                </div>
                                <!-- Pengeluaran Bar (Amber/Brown) -->
                                <div
                                    class="w-2 sm:w-2.5 bg-[#a45e22] hover:bg-[#8d4e19] rounded-t transition-all relative group"
                                    style="height: {{ $expHeight }}%">
                                    <div class="hidden lg:group-hover:block absolute -top-7 left-1/2 -translate-x-1/2 bg-navy text-white text-[9px] px-1.5 py-0.5 rounded shadow whitespace-nowrap z-20 pointer-events-none">
                                        {{ $mt['expense_in_millions'] }} jt
                                    </div>
                                </div>
                            </div>
                            <span class="text-[10px] text-lspgray-muted font-medium whitespace-nowrap">{{ $mt['label'] }}</span>
                        </div>
                        @empty
                        <div class="w-full h-full flex items-center justify-center text-xs text-lspgray-muted">
                            Belum ada data tren bulanan.
                        </div>
                        @endforelse
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex items-center gap-4 text-[11px] pt-3 text-lspgray-soft">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded bg-teal"></span>
                        <span>Penerimaan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded bg-[#a45e22]"></span>
                        <span>Pengeluaran</span>
                    </div>
                </div>
            </div>

            <!-- Blue Alert Box -->
            <div class="p-3.5 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
                <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="min-w-0">
                    <span class="font-bold text-[#145a8a]">Sumber laporan:</span>
                    <span class="text-[#1e6ca3] ml-1">Hanya transaksi Approved yang masuk rekap. Rejected tetap hanya tersedia di Riwayat Transaksi.</span>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const card = document.getElementById('monthly-trend-card');
        const panel = document.getElementById('trend-detail-panel');
        const labelEl = document.getElementById('trend-detail-label');
        const incomeEl = document.getElementById('trend-detail-income');
        const expenseEl = document.getElementById('trend-detail-expense');
        const closeBtn = document.getElementById('trend-detail-close');
        const cols = document.querySelectorAll('[data-month-col]');

        if (!card || !panel || !cols.length) return;

        let activeCol = null;

        function clearActive() {
            cols.forEach((col) => col.classList.remove('bg-lspgray-bg', 'ring-1', 'ring-teal/40'));
            activeCol = null;
            panel.classList.add('hidden');
        }

        function showCol(col) {
            if (activeCol === col) {
                clearActive();
                return;
            }
            cols.forEach((item) => item.classList.remove('bg-lspgray-bg', 'ring-1', 'ring-teal/40'));
            col.classList.add('bg-lspgray-bg', 'ring-1', 'ring-teal/40');
            activeCol = col;

            labelEl.textContent = 'Periode ' + (col.dataset.label || '-');
            incomeEl.textContent = (col.dataset.income ?? '0') + ' jt';
            expenseEl.textContent = (col.dataset.expense ?? '0') + ' jt';
            panel.classList.remove('hidden');
        }

        cols.forEach((col) => {
            col.addEventListener('click', function(e) {
                e.stopPropagation();
                showCol(col);
            });

            col.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    showCol(col);
                }
            });
        });

        closeBtn?.addEventListener('click', function(e) {
            e.stopPropagation();
            clearActive();
        });

        document.addEventListener('click', function(e) {
            if (!card.contains(e.target)) {
                clearActive();
            }
        });
    });
</script>
@endpush
@endsection