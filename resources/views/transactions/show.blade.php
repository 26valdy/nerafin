{{-- Halaman Detail Transaksi: menampilkan rincian nominal, relasi, status persetujuan, dan tautan unduh bukti --}}
@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaction->transaction_code . ' - NERAFIN')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-teal hover:underline">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Kembali ke Riwayat</span>
        </a>
        <div class="flex items-center gap-2">
            @if($transaction->isApproved())
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-lspgreen-soft text-lspgreen">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspgreen"></span>
                    Approved
                </span>
            @elseif($transaction->isPending())
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-lspyellow-soft text-lspyellow">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
                    Pending
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-lspred-soft text-lspred">
                    <span class="w-1.5 h-1.5 rounded-full bg-lspred"></span>
                    Rejected
                </span>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-lspgray-border p-8 shadow-xs space-y-6">
        <div class="border-b border-lspgray-border pb-4">
            <h1 class="text-xl font-bold text-lspgray-text">{{ $transaction->transaction_code }}</h1>
            <p class="text-xs text-lspgray-muted mt-1">Diajukan pada {{ $transaction->created_at->format('d F Y, H.i') }}</p>
        </div>

        <div class="p-5 rounded-xl bg-lspgray-bg border border-lspgray-border flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-lspgray-muted">{{ $transaction->type }} &bull; {{ $transaction->category?->name }}</span>
                <h2 class="text-2xl font-bold text-lspgray-text mt-1">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</h2>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white border border-lspgray-border flex items-center justify-center text-teal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-xs">
            <div>
                <span class="text-lspgray-muted text-[11px]">Tanggal Transaksi</span>
                <p class="font-semibold text-lspgray-text mt-0.5">{{ $transaction->transaction_date->format('d F Y') }}</p>
            </div>
            <div>
                <span class="text-lspgray-muted text-[11px]">Pengaju Transaksi</span>
                <p class="font-semibold text-lspgray-text mt-0.5">{{ $transaction->creator?->name ?? 'Dewi Sartika' }}</p>
            </div>
            <div>
                <span class="text-lspgray-muted text-[11px]">Pos Alokasi Dana</span>
                <p class="font-semibold text-lspgray-text mt-0.5">{{ $transaction->fundAllocation?->name ?? '-' }}</p>
            </div>
            <div>
                <span class="text-lspgray-muted text-[11px]">Asesor Terkait</span>
                <p class="font-semibold text-lspgray-text mt-0.5">{{ $transaction->assessor?->name ?? '-' }}</p>
            </div>
            <div>
                <span class="text-lspgray-muted text-[11px]">Penggunaan Tabungan Asesor</span>
                <p class="font-semibold text-lspgray-text mt-0.5">Rp {{ number_format($transaction->saving_used_amount, 0, ',', '.') }}</p>
            </div>
            <div>
                <span class="text-lspgray-muted text-[11px]">Dokumen Bukti</span>
                @if($transaction->proof_document)
                    <a href="{{ route('transactions.proof', $transaction) }}" class="font-semibold text-teal mt-0.5 hover:underline">
                        {{ basename($transaction->proof_document) }}
                    </a>
                @else
                    <p class="font-semibold text-teal mt-0.5">Tidak ada lampiran</p>
                @endif
            </div>
        </div>

        <div>
            <span class="text-lspgray-muted text-[11px] block mb-1">Keterangan Transaksi</span>
            <div class="p-4 bg-lspgray-bg rounded-xl text-xs text-lspgray-text leading-relaxed">
                {{ $transaction->description }}
            </div>
        </div>

        @if($transaction->isRejected())
            <div class="p-4 rounded-xl bg-lspred-soft border border-[#f5b8b8] text-xs text-lspred">
                <span class="font-bold">Alasan Penolakan dari Ketua:</span>
                <p class="mt-1">{{ $transaction->rejection_note }}</p>
            </div>
        @elseif($transaction->isApproved())
            <div class="p-4 rounded-xl bg-lspgreen-soft border border-[#a3e3cd] text-xs text-[#0d6e50]">
                <span class="font-bold">Disetujui oleh:</span>
                <p class="mt-0.5">{{ $transaction->approver?->name ?? 'Ketua LSP' }} pada {{ $transaction->approved_at?->format('d F Y, H.i') }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
