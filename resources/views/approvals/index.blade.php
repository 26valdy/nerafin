{{-- Halaman Persetujuan Transaksi (Ketua): daftar transaksi pending, modal tinjauan detail AJAX, serta aksi Approve/Reject --}}
@extends('layouts.app')

@section('title', 'Persetujuan Transaksi - NERAFIN')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Persetujuan Transaksi</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Tinjau dan putuskan transaksi yang diajukan Bendahara.
            </p>
        </div>
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-lspyellow-soft text-[#8a5b0d] border border-[#f5dfa8]">
                <span class="w-2 h-2 rounded-full bg-lspyellow"></span>
                {{ $pendingCount }} Pending
            </span>
        </div>
    </div>

    <!-- Top 3 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Menunggu keputusan</p>
            <h3 class="text-2xl font-bold text-lspyellow mt-2">{{ $pendingCount }} transaksi</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Total nilai Pending</p>
            <h3 class="text-2xl font-bold text-lspgray-text mt-2">Rp {{ number_format($pendingTotalAmount, 0, ',', '.') }}</h3>
        </div>
        <div class="bg-white rounded-2xl border border-lspgray-border p-5 shadow-xs">
            <p class="text-xs font-medium text-lspgray-soft">Disetujui bulan ini</p>
            <h3 class="text-2xl font-bold text-lspgreen mt-2">{{ $approvedThisMonthCount }} transaksi</h3>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-lspgray-text">Daftar transaksi Pending</h2>
                <p class="text-xs text-lspgray-muted mt-0.5">Buka detail untuk memeriksa bukti dan kesesuaian data.</p>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('approvals.index') }}" class="flex items-center gap-3">
                <select name="type" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal">
                    <option value="Semua jenis" {{ request('type') == 'Semua jenis' ? 'selected' : '' }}>Semua jenis</option>
                    <option value="Penerimaan" {{ request('type') == 'Penerimaan' ? 'selected' : '' }}>Penerimaan</option>
                    <option value="Pengeluaran" {{ request('type') == 'Pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                </select>

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari..."
                        class="pl-8 pr-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text placeholder-lspgray-muted focus:outline-none focus:border-teal"
                    >
                    <svg class="w-3.5 h-3.5 text-lspgray-muted absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </form>
        </div>

        <!-- Blue Alert Banner -->
        <div class="p-3.5 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <span class="font-bold text-[#145a8a]">Dampak keputusan:</span>
                <span class="text-[#1e6ca3] ml-1">Approve memasukkan transaksi ke perhitungan. Reject menyimpan transaksi hanya di Riwayat Transaksi.</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-lspgray-border text-[11px] font-semibold text-lspgray-muted uppercase tracking-wider">
                        <th class="py-3 px-3">ID TRANSAKSI</th>
                        <th class="py-3 px-3">TANGGAL</th>
                        <th class="py-3 px-3">PENGAJU</th>
                        <th class="py-3 px-3">JENIS</th>
                        <th class="py-3 px-3">KATEGORI</th>
                        <th class="py-3 px-3">POS DANA</th>
                        <th class="py-3 px-3 text-right">JUMLAH</th>
                        <th class="py-3 px-3 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-lspgray-border/60">
                    @forelse($pendingTransactions as $t)
                        <tr class="hover:bg-lspgray-bg/50 transition-colors">
                            <td class="py-3.5 px-3 font-semibold text-lspgray-text whitespace-nowrap">{{ $t->transaction_code }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $t->transaction_date->format('d M Y') }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft whitespace-nowrap">{{ $t->creator?->name ?? 'Dewi Sartika' }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft">{{ $t->type }}</td>
                            <td class="py-3.5 px-3 font-medium text-lspgray-text">{{ $t->category?->name ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-lspgray-soft">{{ $t->fundAllocation?->name ?? 'Operasional LSP' }}</td>
                            <td class="py-3.5 px-3 text-right font-semibold text-lspgray-text whitespace-nowrap">
                                Rp {{ number_format($t->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2.5">
                                    <button
                                        type="button"
                                        onclick="openApprovalModal({{ $t->id }})"
                                        class="text-teal hover:underline font-semibold"
                                    >
                                        Detail
                                    </button>
                                    <form method="POST" action="{{ route('approvals.approve', $t) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-lspgreen hover:underline font-semibold">
                                            Approve
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        onclick="openRejectModal({{ $t->id }}, '{{ $t->transaction_code }}')"
                                        class="text-lspred hover:underline font-semibold"
                                    >
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-lspgray-muted">Tidak ada transaksi Pending yang menunggu persetujuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pt-4 border-t border-lspgray-border text-xs text-lspgray-muted">
            {{ $pendingTransactions->links() }}
        </div>

        <!-- 2 Bottom Reference Boxes (UI/UX 12) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
            <div class="p-4 rounded-xl bg-white border border-lspgray-border flex items-start gap-3">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-lspgreen-soft text-lspgreen shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                    Approve
                </span>
                <div>
                    <p class="font-bold text-xs text-lspgray-text">Data sudah sesuai</p>
                    <p class="text-[11px] text-lspgray-soft mt-0.5">Transaksi masuk Buku Kas, saldo, dan laporan.</p>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-white border border-lspgray-border flex items-start gap-3">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-lspred-soft text-lspred shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>
                    Reject
                </span>
                <div>
                    <p class="font-bold text-xs text-lspgray-text">Data perlu ditolak</p>
                    <p class="text-[11px] text-lspgray-soft mt-0.5">Alasan wajib dicatat dan transaksi hanya tampil di riwayat.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Approval (Exact Figma 13) -->
<div id="modalApproval" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-xl w-full p-6 shadow-2xl space-y-5">
        <div class="flex items-start justify-between border-b border-lspgray-border pb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-lspgray-text">Detail Persetujuan</h3>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-lspyellow-soft text-[#8a5b0d]">
                        <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                        Pending
                    </span>
                </div>
                <p class="text-[11px] text-lspgray-muted mt-0.5" id="appr_header_meta"></p>
            </div>
            <button type="button" onclick="closeApprovalModal()" class="text-lspgray-muted hover:text-lspgray-text text-xl">&times;</button>
        </div>

        <!-- Big Amount Card -->
        <div class="p-4 rounded-xl bg-[#e8f7f5] border border-[#b2e5df] flex items-center justify-between">
            <div>
                <span class="text-xs font-medium text-teal" id="appr_type_category">Pengeluaran • Honor Asesor</span>
                <h4 class="text-2xl font-bold text-lspgray-text mt-1" id="appr_amount">Rp 0</h4>
            </div>
            <div class="w-8 h-8 rounded-lg bg-teal text-white flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </div>
        </div>

        <!-- 2 Columns Info -->
        <div class="grid grid-cols-2 gap-4 text-xs">
            <!-- Left Info -->
            <div class="space-y-3">
                <p class="font-bold text-[11px] text-lspgray-muted uppercase tracking-wider">Informasi Transaksi</p>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Tanggal</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_date">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Kategori</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_category">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Alokasi dana</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_allocation">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Pengaju</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_creator">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Asesor</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_assessor">-</p>
                </div>
            </div>

            <!-- Right Info -->
            <div class="space-y-3">
                <p class="font-bold text-[11px] text-lspgray-muted uppercase tracking-wider">Sumber & Penggunaan</p>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Jumlah transaksi</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_amount_detail">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Penggunaan tabungan</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_saving_used">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Saldo tabungan tersedia</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_saving_balance">-</p>
                </div>
                <div>
                    <p class="text-lspgray-muted text-[11px]">Sisa alokasi</p>
                    <p class="font-semibold text-lspgray-text mt-0.5" id="appr_allocation_remaining">-</p>
                </div>
                <!-- Document Pill -->
                <div class="pt-1">
                    <span id="appr_doc_pill" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-lspgray-bg border border-lspgray-border text-[11px] font-medium text-lspgray-soft">
                        <svg class="w-3.5 h-3.5 text-lspgray-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                        </svg>
                        <span id="appr_doc_name">Tidak ada lampiran</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Description Box -->
        <div class="text-xs">
            <p class="font-semibold text-lspgray-muted text-[11px]">Keterangan</p>
            <p class="p-3 bg-lspgray-bg rounded-xl text-lspgray-text mt-1 leading-relaxed" id="appr_desc">-</p>
        </div>

        <!-- Konfirmasi Keputusan Alert -->
        <div class="p-3.5 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <span class="font-bold text-[#145a8a]">Konfirmasi keputusan:</span>
                <span class="text-[#1e6ca3] ml-1">Approve akan memasukkan transaksi ke saldo, Buku Kas, dan Laporan. Reject hanya menyimpannya di Riwayat Transaksi.</span>
            </div>
        </div>

        <!-- Bottom Action Buttons -->
        <div class="flex items-center justify-between pt-3 border-t border-lspgray-border">
            <button
                type="button"
                onclick="closeApprovalModal()"
                class="px-4 py-2 border border-lspgray-border rounded-xl text-xs font-medium text-lspgray-soft hover:bg-lspgray-bg"
            >
                Tutup
            </button>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="btn_modal_reject"
                    class="px-4 py-2 bg-lspred hover:bg-[#c23434] text-white rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5"
                >
                    &times; Reject
                </button>
                <form id="form_modal_approve" method="POST" action="">
                    @csrf
                    <button
                        type="submit"
                        class="px-5 py-2 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5"
                    >
                        &check; Approve
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Reject Note Prompt -->
<div id="modalReject" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-lspgray-border max-w-md w-full p-6 shadow-xl space-y-4">
        <h3 class="text-base font-bold text-lspgray-text">Tolak Transaksi</h3>
        <p class="text-xs text-lspgray-soft" id="reject_code_label"></p>
        <form id="form_reject" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Alasan Penolakan *</label>
                <textarea
                    name="rejection_note"
                    rows="3"
                    class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs focus:outline-none focus:border-lspred"
                    placeholder="Contoh: Bukti nota pendukung belum lengkap atau nominal tidak sesuai."
                    required
                ></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalReject').classList.add('hidden')" class="px-4 py-2 border border-lspgray-border rounded-xl text-xs text-lspgray-soft">Batal</button>
                <button type="submit" class="px-4 py-2 bg-lspred hover:bg-[#c23434] text-white rounded-xl text-xs font-semibold">Kirim Penolakan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@stack('scripts')
{{-- Skrip modal AJAX untuk memuat detail transaksi pending dan menangani form penolakan --}}
<script>
    function openApprovalModal(id) {
        fetch('/approvals/' + id, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById('appr_header_meta').textContent = data.code + ' • Diajukan ' + data.created_at_formatted;
            document.getElementById('appr_type_category').textContent = data.type + ' • ' + data.category_name;
            document.getElementById('appr_amount').textContent = data.amount_formatted;
            document.getElementById('appr_date').textContent = data.date;
            document.getElementById('appr_category').textContent = data.category_name;
            document.getElementById('appr_allocation').textContent = data.fund_allocation_name;
            document.getElementById('appr_creator').textContent = data.creator_name;
            document.getElementById('appr_assessor').textContent = data.assessor_name;
            document.getElementById('appr_amount_detail').textContent = data.amount_formatted;
            document.getElementById('appr_saving_used').textContent = data.saving_used_formatted;
            document.getElementById('appr_saving_balance').textContent = data.saving_balance_formatted;
            document.getElementById('appr_allocation_remaining').textContent = data.fund_allocation_remaining;
            const documentPill = document.getElementById('appr_doc_pill');
            if (data.proof_url) {
                documentPill.outerHTML = '<a id="appr_doc_pill" href="' + data.proof_url + '" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-lspgray-bg border border-lspgray-border text-[11px] font-medium text-teal hover:underline"><svg class="w-3.5 h-3.5 text-lspgray-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg><span id="appr_doc_name"></span></a>';
                document.getElementById('appr_doc_name').textContent = data.proof_document;
            } else {
                documentPill.outerHTML = '<span id="appr_doc_pill" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-lspgray-bg border border-lspgray-border text-[11px] font-medium text-lspgray-soft"><svg class="w-3.5 h-3.5 text-lspgray-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg><span id="appr_doc_name">Tidak ada lampiran</span></span>';
            }
            document.getElementById('appr_desc').textContent = data.description;

            document.getElementById('form_modal_approve').action = '/approvals/' + id + '/approve';
            document.getElementById('btn_modal_reject').onclick = function() {
                closeApprovalModal();
                openRejectModal(id, data.code);
            };

            document.getElementById('modalApproval').classList.remove('hidden');
        });
    }

    function closeApprovalModal() {
        document.getElementById('modalApproval').classList.add('hidden');
    }

    function openRejectModal(id, code) {
        document.getElementById('form_reject').action = '/approvals/' + id + '/reject';
        document.getElementById('reject_code_label').textContent = 'Masukkan alasan penolakan untuk transaksi ' + code + ':';
        document.getElementById('modalReject').classList.remove('hidden');
    }
</script>
