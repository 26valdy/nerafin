{{-- Halaman Riwayat Transaksi (Bendahara): filter pencarian/status/periode, tabel paginasi, dan ekspor CSV --}}
@extends('layouts.app')

@section('title', 'Riwayat Transaksi - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Riwayat Transaksi</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Telusuri seluruh transaksi Pending, Approved, dan Rejected.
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

    <!-- Main Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Daftar transaksi</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Data terbaru ditampilkan lebih dahulu.</p>
            </div>
            <!-- Ekspor Button (from UI/UX 10) -->
            <a
                href="{{ route('transactions.export', request()->query()) }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 border border-lspgray-border rounded-xl text-xs font-semibold text-lspgray-text hover:bg-lspgray-bg transition-colors w-fit"
            >
                <svg class="w-4 h-4 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span>Ekspor</span>
            </a>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Cari transaksi</label>
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="ID, kategori, atau keterangan"
                        class="w-full pl-8 pr-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:border-teal"
                    >
                    <svg class="w-3.5 h-3.5 text-lspgray-muted absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Jenis</label>
                <select name="type" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua jenis" {{ request('type') == 'Semua jenis' ? 'selected' : '' }}>Semua jenis</option>
                    <option value="Penerimaan" {{ request('type') == 'Penerimaan' ? 'selected' : '' }}>Penerimaan</option>
                    <option value="Pengeluaran" {{ request('type') == 'Pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua status" {{ request('status') == 'Semua status' ? 'selected' : '' }}>Semua status</option>
                    <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>Approved</option>
                    <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-lspgray-soft mb-1">Periode</label>
                <input
                    type="month"
                    name="period"
                    value="{{ request('period', '2026-09') }}"
                    class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                >
            </div>

            <div class="lg:col-span-2">
                <button
                    type="submit"
                    class="w-full py-2 px-4 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold transition-colors flex items-center justify-center gap-2"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Terapkan</span>
                </button>
            </div>
        </form>

        <!-- Blue Info Alert Box -->
        <div class="p-3.5 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <span class="font-bold text-[#145a8a]">Cakupan riwayat:</span>
                <span class="text-[#1e6ca3] ml-1">Rejected hanya tampil di halaman ini. Buku Kas dan Laporan hanya menghitung transaksi Approved.</span>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                        <th class="py-3 px-3">ID TRANSAKSI</th>
                        <th class="py-3 px-3">TANGGAL</th>
                        <th class="py-3 px-3">JENIS</th>
                        <th class="py-3 px-3">KATEGORI</th>
                        <th class="py-3 px-3">POS DANA</th>
                        <th class="py-3 px-3 text-right">JUMLAH</th>
                        <th class="py-3 px-3 text-center">STATUS</th>
                        <th class="py-3 px-3 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($transactions as $t)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $t->transaction_code }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $t->transaction_date->format('d M Y') }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft">{{ $t->type }}</td>
                            <td class="py-3.5 px-3 font-medium text-lspgray-text">{{ $t->category?->name ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft">{{ $t->fundAllocation?->name ?? 'Operasional LSP' }}</td>
                            <td class="py-3.5 px-3 text-right font-semibold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($t->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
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
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    onclick="openDetailModal({{ json_encode($t) }}, '{{ $t->category?->name }}', '{{ $t->fundAllocation?->name }}', '{{ $t->creator?->name }}', '{{ $t->assessor?->name }}')"
                                    class="text-teal hover:underline font-semibold"
                                >
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-lspgray-muted">Tidak ada transaksi yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            <div>
                Menampilkan {{ $transactions->firstItem() ?? 0 }}-{{ $transactions->lastItem() ?? 0 }} dari {{ $transactions->total() }} transaksi
            </div>
            <div>
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Transaksi -->
<div id="modalDetailTransaksi" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-lg w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-lspgray-border pb-3">
            <div>
                <h3 class="text-base font-bold text-lspgray-text" id="dt_code">Detail Transaksi</h3>
                <p class="text-[11px] text-lspgray-muted mt-0.5" id="dt_date"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalDetailTransaksi').classList.add('hidden')" class="text-lspgray-muted hover:text-lspgray-text text-xl">&times;</button>
        </div>

        <div class="space-y-3 text-xs">
            <div class="p-4 rounded-xl bg-lspgray-bg border border-lspgray-border flex items-center justify-between">
                <div>
                    <span class="text-lspgray-muted font-medium" id="dt_type_cat">Pengeluaran</span>
                    <h4 class="text-xl font-bold text-lspgray-text mt-0.5" id="dt_amount">Rp 0</h4>
                </div>
                <div id="dt_status_badge"></div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1">
                <div>
                    <p class="text-lspgray-muted text-[11px]">Pengaju</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="dt_creator">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Pos Alokasi Dana</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="dt_allocation">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Asesor Terkait</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="dt_assessor">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Tabungan Digunakan</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="dt_saving_used">-</p>
                </div>
            </div>

            <div class="pt-2">
                <p class="text-lspgray-muted text-[11px]">Keterangan Transaksi</p>
                <p class="font-medium text-lspgray-text mt-1 p-3 bg-lspgray-bg rounded-xl leading-relaxed" id="dt_desc">-</p>
            </div>

            <div id="dt_rejection_box" class="p-3 rounded-xl bg-lspred-soft border border-[#f5b8b8] text-lspred text-xs hidden">
                <p class="font-bold">Alasan Penolakan:</p>
                <p class="mt-0.5" id="dt_rejection_note"></p>
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-lspgray-border">
            <button
                type="button"
                onclick="document.getElementById('modalDetailTransaksi').classList.add('hidden')"
                class="px-4 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs"
            >
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@stack('scripts')
<script>
    function openDetailModal(t, catName, alName, creatorName, assessorName) {
        document.getElementById('dt_code').textContent = t.transaction_code;
        document.getElementById('dt_date').textContent = 'Diajukan pada ' + new Date(t.created_at).toLocaleDateString('id-ID', {day: 'numeric', month: 'short', year: 'numeric'});
        document.getElementById('dt_type_cat').textContent = t.type + ' • ' + (catName || '-');
        document.getElementById('dt_amount').textContent = 'Rp ' + Number(t.amount).toLocaleString('id-ID');
        document.getElementById('dt_creator').textContent = creatorName || 'Dewi Sartika';
        document.getElementById('dt_allocation').textContent = alName || '-';
        document.getElementById('dt_assessor').textContent = assessorName || '-';
        document.getElementById('dt_saving_used').textContent = 'Rp ' + Number(t.saving_used_amount || 0).toLocaleString('id-ID');
        document.getElementById('dt_desc').textContent = t.description;

        let badgeHtml = '';
        if (t.status === 'approved') {
            badgeHtml = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-lspgreen-soft text-lspgreen"><span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>Approved</span>';
            document.getElementById('dt_rejection_box').classList.add('hidden');
        } else if (t.status === 'pending') {
            badgeHtml = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-lspyellow-soft text-lspyellow"><span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>Pending</span>';
            document.getElementById('dt_rejection_box').classList.add('hidden');
        } else {
            badgeHtml = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-lspred-soft text-lspred"><span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>Rejected</span>';
            document.getElementById('dt_rejection_box').classList.remove('hidden');
            document.getElementById('dt_rejection_note').textContent = t.rejection_note || 'Tidak ada catatan spesifik.';
        }
        document.getElementById('dt_status_badge').innerHTML = badgeHtml;

        document.getElementById('modalDetailTransaksi').classList.remove('hidden');
    }
</script>
