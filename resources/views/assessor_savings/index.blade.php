{{-- Halaman Tabungan Asesor: rekap simpanan/pemakaian per tahun buku, modal mutasi tabungan, dan ekspor CSV --}}
@extends('layouts.app')

@section('title', 'Tabungan Asesor - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Tabungan Asesor</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Pantau akumulasi, penggunaan, dan saldo akhir per asesor.
            </p>
        </div>
        <div>
            <button
                type="button"
                onclick="document.getElementById('modalCatatTabungan').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Catat Tabungan</span>
            </button>
        </div>
    </div>

    <!-- Top 4 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Tabungan -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total tabungan {{ $year }}</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalSaved, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Akumulasi transaksi Approved</p>
            </div>
        </div>

        <!-- Total Penggunaan -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Total penggunaan</p>
                <div class="w-8 h-8 rounded-lg bg-lspred-soft text-lspred flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($totalUsed, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">
                    {{ $totalSaved > 0 ? round(($totalUsed / $totalSaved) * 100, 1) : 0 }}% dari tabungan
                </p>
            </div>
        </div>

        <!-- Saldo Akhir -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Saldo akhir</p>
                <div class="w-8 h-8 rounded-lg bg-lspgreen-soft text-lspgreen flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">Rp {{ number_format($endingBalance, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-lspgreen mt-1 font-medium">Tersedia untuk digunakan</p>
            </div>
        </div>

        <!-- Asesor Aktif -->
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-lspgray-soft">Asesor aktif</p>
                <div class="w-8 h-8 rounded-lg bg-teal-soft text-teal flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-bold text-lspgray-text">{{ $activeAssessorsCount }} dari {{ $totalAssessorsCount }}</h3>
                <p class="text-[11px] text-lspgray-muted mt-1">Per {{ date('F Y') }}</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Rekap tabungan per asesor</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Penggunaan tabungan tidak boleh melebihi saldo tabungan tersedia.</p>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('assessor-savings.index') }}" class="flex items-center gap-3">
                <div class="px-3 py-1.5 bg-white border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text flex items-center gap-1.5">
                    <select name="year" onchange="this.form.submit()" class="bg-transparent focus:outline-none cursor-pointer">
                        @foreach($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}" {{ $year == $yearOption ? 'selected' : '' }}>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                    {{-- Memilih bulan untuk menyaring rekap penggunaan tabungan asesor. --}}
                    <select name="month" onchange="this.form.submit()" class="bg-transparent border border-lspgray-border rounded-xl px-3 py-2 text-xs">
                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $monthOption => $monthName)
                        <option value="{{ $monthOption }}" {{ $month == $monthOption ? 'selected' : '' }}>
                            {{ $monthName }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari Asesor..."
                        class="pl-8 pr-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:border-teal">
                    <svg class="w-3.5 h-3.5 text-lspgray-muted absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </form>
        </div>

        <!-- Yellow Alert Banner -->
        <div class="p-3.5 rounded-xl bg-lspyellow-soft border border-[#f5dfa8] text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-lspyellow shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <div>
                <span class="font-bold text-[#8a5b0d]">Aturan penggunaan:</span>
                <span class="text-[#8a5b0d] ml-1">Sistem menolak penggunaan yang melebihi tabungan asesor. Nilai Pending belum mengurangi saldo akhir.</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                        <th class="py-3 px-3">ASESOR</th>
                        <th class="py-3 px-3 text-center">TAHUN</th>
                        <th class="py-3 px-3 text-right">TABUNGAN</th>
                        <th class="py-3 px-3 text-right">PENGGUNAAN</th>
                        {{-- Kolom jumlah penggunaan tabungan pada bulan yang dipilih. --}}
                        <th class="py-3 px-3 text-right">PENGGUNAAN BULANAN</th>
                        <th class="py-3 px-3 text-right">SALDO AKHIR</th>
                        <th class="py-3 px-3 text-center">STATUS</th>
                        <th class="py-3 px-3 text-center">DETAIL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($assessors as $a)
                    @php
                    $saving = $a->savings->first();
                    $saved = $saving ? (float) $saving->saved_amount : 0;
                    $used = $saving ? (float) $saving->used_amount : 0;
                    $balance = max(0, $saved - $used);
                    @endphp
                    <tr class="hover:bg-lspgray-bg/50 transition-colors">
                        <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $a->name }}</td>
                        <td class="py-3.5 px-3 text-center text-lspgray-soft">{{ $year }}</td>
                        <td class="py-3.5 px-3 text-right font-medium text-lspgray-text whitespace-nowrap">
                            Rp {{ number_format($saved, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-3 text-right font-medium text-lspgray-soft whitespace-nowrap">
                            Rp {{ number_format($used, 0, ',', '.') }}
                        </td>
                        {{-- Menampilkan penggunaan tabungan asesor pada bulan terpilih. --}}
                        <td class="py-3.5 px-3 text-right font-medium text-lspgray-soft whitespace-nowrap">
                            Rp {{ number_format((float) ($monthlyUsage[$a->id] ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-3 text-right font-bold text-teal whitespace-nowrap">
                            Rp {{ number_format($balance, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            @if($a->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                Aktif
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                Nonaktif
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            <button
                                type="button"
                                onclick="document.getElementById('modalCatatTabungan').classList.remove('hidden'); document.getElementById('saving_assessor_id').value = '{{ $a->id }}';"
                                class="text-teal hover:underline font-semibold">
                                Catat
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-6 text-center text-lspgray-muted">Belum ada data tabungan asesor.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer with Export Button -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            <div>
                {{ count($assessors) }} asesor &bull; Data hingga {{ date('d F Y') }}
            </div>
            <div>
                <!-- Unduh Rekap Button (UI/UX 07) -->
                <a
                    href="{{ route('assessor-savings.export', ['year' => $year]) }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text hover:bg-lspgray-bg transition-colors">
                    <svg class="w-4 h-4 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span>Unduh Rekap</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Catat Tabungan -->
<div id="modalCatatTabungan" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Catat Tabungan Asesor</h3>
            <button type="button" onclick="document.getElementById('modalCatatTabungan').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('assessor-savings.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Pilih Asesor *</label>
                <select id="saving_assessor_id" name="assessor_id" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="">-- Pilih Asesor --</option>
                    @foreach($allActiveAssessors as $as)
                    <option value="{{ $as->id }}">{{ $as->name }} ({{ $as->formatted_code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Tahun Buku *</label>
                <input type="number" name="year" value="{{ $year }}" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jenis Tindakan *</label>
                <select name="action_type" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="add_saving">Tambah Jumlah Tabungan</option>
                    <option value="record_usage">Catat Penggunaan Tabungan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nominal Dana (Rp) *</label>
                <input type="number" name="amount" min="1000" step="1000" placeholder="Contoh: 1500000" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalCatatTabungan').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection