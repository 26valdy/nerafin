@extends('layouts.app')

@section('title', 'Input Transaksi - Keuangan LSP')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-lspgray-text">Input Transaksi</h1>
            <p class="text-xs text-lspgray-soft mt-1">
                Catat transaksi dan ajukan untuk persetujuan Ketua.
            </p>
        </div>
        <div>
            <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-lspgray-border hover:bg-lspgray-bg text-lspgray-text rounded-xl text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4 text-lspgray-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Kembali ke Riwayat</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data" id="formTransaksi">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Detail Transaksi Form (8 cols) -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-lspgray-text">Detail transaksi</h2>
                    <p class="text-xs text-lspgray-muted mt-0.5">Tanda * menunjukkan field wajib diisi.</p>
                </div>

                <!-- Red Error Alert Box (matching UI/UX 09) -->
                @if($errors->any())
                    <div class="p-4 rounded-xl bg-lspred-soft border border-[#f5b8b8] text-xs">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-lspred shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <div>
                                <p class="font-bold text-[#a82222]">Transaksi belum dapat disimpan</p>
                                <p class="text-[#b53434] mt-0.5">Perbaiki {{ $errors->count() }} kesalahan pada form berikut.</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Tanggal Transaksi -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Tanggal transaksi *</label>
                        <div class="relative">
                            <input
                                type="date"
                                name="transaction_date"
                                id="input_date"
                                value="{{ old('transaction_date', date('Y-m-d')) }}"
                                class="w-full px-3 py-2.5 bg-white border {{ $errors->has('transaction_date') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                                required
                            >
                        </div>
                        @error('transaction_date')
                            <p class="text-[11px] text-lspred mt-1 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Jenis Transaksi -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jenis transaksi *</label>
                        <select
                            name="type"
                            id="input_type"
                            onchange="filterCategories()"
                            class="w-full px-3 py-2.5 bg-white border {{ $errors->has('type') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                            required
                        >
                            <option value="Pengeluaran" {{ old('type') == 'Pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                            <option value="Penerimaan" {{ old('type') == 'Penerimaan' ? 'selected' : '' }}>Penerimaan</option>
                        </select>
                        @error('type')
                            <p class="text-[11px] text-lspred mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Kategori *</label>
                    <select
                        name="category_id"
                        id="input_category"
                        onchange="updateSummary()"
                        class="w-full px-3 py-2.5 bg-white border {{ $errors->has('category_id') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                        required
                    >
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $c)
                            <option
                                value="{{ $c->id }}"
                                data-type="{{ $c->type }}"
                                {{ old('category_id') == $c->id ? 'selected' : '' }}
                            >
                                {{ $c->name }} ({{ $c->type }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-lspgray-muted mt-1">Kategori ditampilkan sesuai jenis transaksi.</p>
                    @error('category_id')
                        <p class="text-[11px] text-lspred mt-1 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Keterangan -->
                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Keterangan *</label>
                    <textarea
                        name="description"
                        id="input_description"
                        rows="3"
                        placeholder="Jelaskan tujuan transaksi"
                        class="w-full px-3 py-2.5 bg-white border {{ $errors->has('description') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                        required
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-[11px] text-lspred mt-1 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Jumlah Transaksi -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Jumlah transaksi *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-semibold text-lspgray-soft pointer-events-none">Rp</span>
                            <input
                                type="number"
                                name="amount"
                                id="input_amount"
                                value="{{ old('amount', '') }}"
                                placeholder="0"
                                min="1"
                                step="1000"
                                oninput="updateSummary()"
                                class="w-full pl-9 pr-3 py-2.5 bg-white border {{ $errors->has('amount') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs font-bold text-lspgray-text focus:outline-none focus:border-teal"
                                required
                            >
                        </div>
                        <p class="text-[11px] text-lspgray-muted mt-1">Masukkan nilai lebih dari 0.</p>
                        @error('amount')
                            <p class="text-[11px] text-lspred mt-1 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Alokasi Dana -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Alokasi dana *</label>
                        <select
                            name="fund_allocation_id"
                            id="input_allocation"
                            onchange="updateSummary()"
                            class="w-full px-3 py-2.5 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                        >
                            <option value="">-- Pilih Pos Alokasi --</option>
                            @foreach($allocations as $al)
                                <option
                                    value="{{ $al->id }}"
                                    data-remaining="{{ $al->remaining_amount }}"
                                    {{ old('fund_allocation_id') == $al->id ? 'selected' : '' }}
                                >
                                    {{ $al->name }}
                                </option>
                            @endforeach
                        </select>
                        <p id="allocation_remaining_text" class="text-[11px] text-lspgray-muted mt-1">Pilih pos dana alokasi terkait.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Asesor -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Asesor</label>
                        <select
                            name="assessor_id"
                            id="input_assessor"
                            onchange="updateAssessorSaving()"
                            class="w-full px-3 py-2.5 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text focus:outline-none focus:border-teal"
                        >
                            <option value="">-- Pilih Asesor (Opsional) --</option>
                            @foreach($assessors as $as)
                                @php
                                    $sv = $as->savings->first();
                                    $bal = $sv ? $sv->ending_balance : 0;
                                @endphp
                                <option
                                    value="{{ $as->id }}"
                                    data-balance="{{ $bal }}"
                                    {{ old('assessor_id') == $as->id ? 'selected' : '' }}
                                >
                                    {{ $as->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Penggunaan Tabungan -->
                    <div>
                        <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Penggunaan tabungan</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-semibold text-lspgray-soft pointer-events-none">Rp</span>
                            <input
                                type="number"
                                name="saving_used_amount"
                                id="input_saving_used"
                                value="{{ old('saving_used_amount', '') }}"
                                placeholder="0"
                                min="0"
                                step="1000"
                                oninput="updateSummary()"
                                class="w-full pl-9 pr-3 py-2.5 bg-white border {{ $errors->has('saving_used_amount') ? 'border-lspred' : 'border-lspgray-border' }} rounded-xl text-xs font-medium text-lspgray-text focus:outline-none focus:border-teal"
                            >
                        </div>
                        <p id="assessor_balance_text" class="text-[11px] text-lspgray-muted mt-1">Saldo tersedia Rp 0</p>
                        @error('saving_used_amount')
                            <p class="text-[11px] text-lspred mt-1 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <!-- Bukti Transaksi -->
                <div>
                    <label class="block text-xs font-semibold text-lspgray-text mb-1.5">Dokumen Bukti / Nota (PDF, JPG, PNG)</label>
                    <input
                        type="file"
                        name="proof_file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full px-3 py-2 bg-white border border-lspgray-border rounded-xl text-xs text-lspgray-text file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-soft file:text-teal hover:file:bg-teal/20"
                    >
                </div>
            </div>

            <!-- Right: Ringkasan Pengajuan Card (4 cols) -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
                    <div>
                        <h2 class="text-sm font-bold text-lspgray-text">Ringkasan pengajuan</h2>
                        <p class="text-xs text-lspgray-muted mt-0.5">Periksa sebelum dikirim ke Ketua.</p>
                    </div>

                    <!-- Yellow Live Box -->
                    <div class="p-4 rounded-xl bg-lspyellow-soft border border-[#f5dfa8]">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-lspgray-soft">Status awal</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#8a5b0d]">
                                <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                                Pending
                            </span>
                        </div>
                        <h3 id="summary_amount" class="text-2xl font-bold text-lspgray-text mt-2 text-right">Rp 0</h3>
                    </div>

                    <!-- Details Table -->
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between py-1 border-b border-lspgray-border/60">
                            <span class="text-lspgray-soft">Jenis</span>
                            <span id="summary_type" class="font-semibold text-lspgray-text">Pengeluaran</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-lspgray-border/60">
                            <span class="text-lspgray-soft">Kategori</span>
                            <span id="summary_category" class="font-semibold text-lspgray-text">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-lspgray-border/60">
                            <span class="text-lspgray-soft">Alokasi</span>
                            <span id="summary_allocation" class="font-semibold text-lspgray-text">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-lspgray-soft">Tabungan digunakan</span>
                            <span id="summary_saving_used" class="font-semibold text-lspgray-text">Rp 0</span>
                        </div>
                    </div>

                    <p class="text-[11px] text-lspgray-muted leading-relaxed">
                        Transaksi baru berstatus Pending dan belum masuk perhitungan saldo sampai Approved oleh Ketua.
                    </p>
                </div>

                <!-- Kontrol Sistem Info Box -->
                <div class="p-4 rounded-xl bg-[#eef7fc] border border-[#cbe4f7] text-xs flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-[#1b7ec2] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="font-bold text-[#145a8a]">Kontrol sistem</p>
                        <p class="text-[#1e6ca3] mt-0.5">Rejected hanya tersimpan di Riwayat Transaksi dan tidak memengaruhi Buku Kas maupun Laporan.</p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-3">
                    <a
                        href="{{ route('transactions.index') }}"
                        class="flex-1 py-2.5 px-4 bg-white border border-lspgray-border hover:bg-lspgray-bg text-lspgray-text rounded-xl text-xs font-semibold text-center transition-colors shadow-xs"
                    >
                        Simpan Draft
                    </a>
                    <button
                        type="submit"
                        class="flex-1 py-2.5 px-4 bg-teal hover:bg-teal-dark text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-2 shadow-xs transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                        <span>Kirim untuk Persetujuan</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@stack('scripts')
<script>
    function filterCategories() {
        const type = document.getElementById('input_type').value;
        const catSelect = document.getElementById('input_category');
        const options = catSelect.querySelectorAll('option');

        options.forEach(opt => {
            if (!opt.value) return;
            const optType = opt.getAttribute('data-type');
            if (optType === type) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
                if (opt.selected) {
                    catSelect.value = '';
                }
            }
        });

        updateSummary();
    }

    function updateAssessorSaving() {
        const asSelect = document.getElementById('input_assessor');
        const selected = asSelect.options[asSelect.selectedIndex];
        const balance = selected ? parseFloat(selected.getAttribute('data-balance') || 0) : 0;
        document.getElementById('assessor_balance_text').textContent = 'Saldo tersedia Rp ' + balance.toLocaleString('id-ID');
        updateSummary();
    }

    function updateSummary() {
        const type = document.getElementById('input_type').value;
        const amount = parseFloat(document.getElementById('input_amount').value || 0);
        const catSelect = document.getElementById('input_category');
        const catText = catSelect.selectedIndex > 0 ? catSelect.options[catSelect.selectedIndex].text.split('(')[0].trim() : '-';

        const alSelect = document.getElementById('input_allocation');
        const alSelected = alSelect.options[alSelect.selectedIndex];
        const alText = alSelect.selectedIndex > 0 ? alSelected.text : '-';
        const alRemaining = alSelected ? parseFloat(alSelected.getAttribute('data-remaining') || 0) : 0;

        if (alSelect.selectedIndex > 0) {
            document.getElementById('allocation_remaining_text').textContent = 'Sisa alokasi Rp ' + alRemaining.toLocaleString('id-ID');
        } else {
            document.getElementById('allocation_remaining_text').textContent = 'Pilih pos dana alokasi terkait.';
        }

        const savingUsed = parseFloat(document.getElementById('input_saving_used').value || 0);

        document.getElementById('summary_amount').textContent = 'Rp ' + amount.toLocaleString('id-ID');
        document.getElementById('summary_type').textContent = type;
        document.getElementById('summary_category').textContent = catText;
        document.getElementById('summary_allocation').textContent = alText;
        document.getElementById('summary_saving_used').textContent = 'Rp ' + savingUsed.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', function () {
        filterCategories();
        updateAssessorSaving();
        updateSummary();
    });
</script>
