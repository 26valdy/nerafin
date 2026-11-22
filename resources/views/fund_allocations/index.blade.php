@extends('layouts.app')

@section('title', 'Alokasi Dana & Saldo Awal - Keuangan LSP')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Alokasi Dana & Saldo Awal</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Tetapkan pos dana tahunan dan saldo awal pembukuan.
            </p>
        </div>
        <div>
            <button
                type="button"
                onclick="document.getElementById('modalTambahAlokasi').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Tambah Alokasi</span>
            </button>
        </div>
    </div>

    <!-- Master Navigation Tabs -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-1.5 flex items-center gap-2 w-fit shadow-xs">
        <a href="{{ route('categories.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Kategori
        </a>
        <a href="{{ route('assessors.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold text-lspgray-soft hover:text-lspgray-text hover:bg-lspgray-bg transition-colors">
            Asesor
        </a>
        <a href="{{ route('fund-allocations.index') }}" class="px-5 py-2 rounded-xl text-xs font-semibold bg-teal-soft text-teal shadow-2xs">
            Alokasi Dana
        </a>
    </div>

    <!-- 2-Column Main Layout (8 cols left, 4 cols right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Daftar Alokasi Dana (8 cols) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Daftar alokasi dana</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Tahun anggaran {{ $year }}</p>
                </div>
                <form method="GET" action="{{ route('fund-allocations.index') }}">
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-lspgray-bg border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text">
                        <svg class="w-3.5 h-3.5 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <select name="year" onchange="this.form.submit()" class="bg-transparent focus:outline-none cursor-pointer">
                            <option value="2026" {{ $year == 2026 ? 'selected' : '' }}>2026</option>
                            <option value="2025" {{ $year == 2025 ? 'selected' : '' }}>2025</option>
                        </select>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                            <th class="py-3 px-2">KODE</th>
                            <th class="py-3 px-2">TAHUN</th>
                            <th class="py-3 px-2">NAMA</th>
                            <th class="py-3 px-2">DESKRIPSI</th>
                            <th class="py-3 px-2 text-right">ANGGARAN</th>
                            <th class="py-3 px-2 text-right">SISA</th>
                            <th class="py-3 px-2 text-center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-lspgray-border/60">
                        @forelse($allocations as $al)
                            <tr class="hover:bg-lspgray-bg/50 transition-colors">
                                <td class="py-3.5 px-2 font-semibold text-lspgray-text whitespace-nowrap">{{ $al->formatted_code }}</td>
                                <td class="py-3.5 px-2 text-lspgray-soft">{{ $al->year }}</td>
                                <td class="py-3.5 px-2 font-semibold text-lspgray-text whitespace-nowrap">{{ $al->name }}</td>
                                <td class="py-3.5 px-2 text-lspgray-soft max-w-xs truncate">{{ $al->description ?? '-' }}</td>
                                <td class="py-3.5 px-2 text-right font-medium text-lspgray-text whitespace-nowrap">
                                    Rp {{ number_format($al->budget_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-2 text-right font-semibold text-teal whitespace-nowrap">
                                    Rp {{ number_format($al->remaining_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                    @if($al->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-lspgreen-soft text-lspgreen">
                                            <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-lspgray-muted">Belum ada alokasi dana untuk tahun {{ $year }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Info Alert Box -->
            <div class="p-4 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-3">
                <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <p class="font-bold text-[#145a8a]">Dasar perhitungan</p>
                    <p class="text-[#1e6ca3] mt-0.5">Realisasi dan sisa alokasi hanya menghitung transaksi berstatus Approved.</p>
                </div>
            </div>
        </div>

        <!-- Right: Saldo Awal Tahun Buku (4 cols) -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Saldo awal tahun buku</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Dicatat satu kali sebagai dasar saldo {{ $year }}.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-lspgreen-soft text-lspgreen shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                    Sudah dicatat
                </span>
            </div>

            <form method="POST" action="{{ route('opening-balance.update') }}" class="space-y-3.5 pt-2">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">

                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1">Tahun *</label>
                    <div class="relative">
                        <select name="year_select" disabled class="w-full px-3 py-2 bg-lspgray-bg border border-lspgray-border rounded-xl text-xs text-lspgray-text appearance-none cursor-not-allowed">
                            <option value="{{ $year }}">{{ $year }}</option>
                        </select>
                        <svg class="w-4 h-4 text-lspgray-muted absolute right-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1">Tanggal saldo awal *</label>
                    <div class="relative">
                        <input
                            type="date"
                            name="date"
                            value="{{ old('date', $openingBalance->date ? $openingBalance->date->format('Y-m-d') : "{$year}-01-01") }}"
                            class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                            required
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1">Jumlah saldo awal *</label>
                    <input
                        type="number"
                        name="amount"
                        value="{{ old('amount', (float) $openingBalance->amount) }}"
                        min="0"
                        step="1000"
                        class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text focus:outline-none focus:border-teal"
                        required
                    >
                    <p class="text-[10px] text-lspgray-muted mt-1">Jumlah harus lebih dari 0.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1">Deskripsi *</label>
                    <textarea
                        name="description"
                        rows="3"
                        class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                        required
                    >{{ old('description', $openingBalance->description) }}</textarea>
                </div>

                <!-- Last updated note box -->
                <div class="p-3 bg-lspgray-bg rounded-xl text-[11px] text-lspgray-soft">
                    <p class="font-medium text-lspgray-muted">Terakhir diperbarui</p>
                    <p class="font-semibold text-lspgray-text mt-0.5">
                        {{ $openingBalance->updated_at ? $openingBalance->updated_at->format('d F Y, H.i') : date('d F Y, H.i') }} &bull; {{ Auth::user()->name }}
                    </p>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between pt-2">
                    <a href="javascript:void(0)" class="text-xs text-lspgray-soft hover:underline">Lihat Riwayat</a>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Alokasi -->
<div id="modalTambahAlokasi" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-lspgray-text">Tambah Alokasi Dana</h3>
            <button type="button" onclick="document.getElementById('modalTambahAlokasi').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('fund-allocations.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Tahun Anggaran *</label>
                <input type="number" name="year" value="{{ $year }}" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Nama Alokasi *</label>
                <input type="text" name="name" placeholder="Contoh: Operasional LSP" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jumlah Anggaran (Rp) *</label>
                <input type="number" name="budget_amount" min="0" step="1000" placeholder="100000000" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Deskripsi</label>
                <textarea name="description" rows="2" placeholder="Tujuan pos dana alokasi..." class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Status *</label>
                <select name="is_active" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-teal" required>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 pt-3">
                <button type="button" onclick="document.getElementById('modalTambahAlokasi').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg">Batal</button>
                <button type="submit" class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
