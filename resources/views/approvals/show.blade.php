{{-- Halaman Detail Persetujuan (Ketua): tampilan halaman penuh untuk meninjau, menyetujui, atau menolak transaksi pending --}}
@extends('layouts.app')

@section('title', 'Detail Persetujuan ' . $transaction->transaction_code)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('approvals.index') }}" class="text-xs font-semibold text-teal hover:underline">
            &larr; Kembali ke Persetujuan
        </a>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-lspyellow-soft text-lspyellow">
            <span class="w-1.5 h-1.5 rounded-full bg-lspyellow"></span>
            Pending
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-lspgray-border p-6 shadow-xs space-y-5">
        <div>
            <h1 class="text-xl font-bold text-lspgray-text">{{ $transaction->transaction_code }}</h1>
            <p class="text-xs text-lspgray-muted mt-1">
                Diajukan pada {{ $transaction->created_at->format('d F Y, H.i') }}
            </p>
        </div>

        <div class="p-4 rounded-xl bg-lspgray-bg border border-lspgray-border">
            <p class="text-xs text-lspgray-muted">{{ $transaction->type }} &bull; {{ $transaction->category?->name ?? '-' }}</p>
            <p class="text-2xl font-bold text-lspgray-text mt-1">
                Rp {{ number_format($transaction->amount, 0, ',', '.') }}
            </p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <dt class="text-lspgray-muted">Tanggal transaksi</dt>
                <dd class="mt-1 font-semibold text-lspgray-text">{{ $transaction->transaction_date->format('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-lspgray-muted">Pengaju</dt>
                <dd class="mt-1 font-semibold text-lspgray-text">{{ $transaction->creator?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-lspgray-muted">Pos dana</dt>
                <dd class="mt-1 font-semibold text-lspgray-text">{{ $transaction->fundAllocation?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-lspgray-muted">Asesor</dt>
                <dd class="mt-1 font-semibold text-lspgray-text">{{ $transaction->assessor?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-lspgray-muted">Tabungan digunakan</dt>
                <dd class="mt-1 font-semibold text-lspgray-text">Rp {{ number_format($transaction->saving_used_amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-lspgray-muted">Dokumen bukti</dt>
                <dd class="mt-1 font-semibold text-teal">
                    @if($transaction->proof_document)
                        <a href="{{ route('transactions.proof', $transaction) }}" class="hover:underline">{{ basename($transaction->proof_document) }}</a>
                    @else
                        Tidak ada lampiran
                    @endif
                </dd>
            </div>
        </dl>

        <div>
            <p class="text-xs text-lspgray-muted">Keterangan</p>
            <p class="mt-1 p-3 rounded-xl bg-lspgray-bg text-xs text-lspgray-text">{{ $transaction->description }}</p>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-lspgray-border">
            <button
                type="button"
                onclick="document.getElementById('rejection-note').classList.toggle('hidden')"
                class="px-4 py-2 bg-lspred text-white rounded-xl text-xs font-semibold"
            >
                Reject
            </button>
            <form method="POST" action="{{ route('approvals.approve', $transaction) }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-teal text-white rounded-xl text-xs font-semibold">
                    Approve
                </button>
            </form>
        </div>

        <form id="rejection-note" method="POST" action="{{ route('approvals.reject', $transaction) }}" class="hidden space-y-3 pt-2">
            @csrf
            <label class="block text-xs font-semibold text-lspgray-text" for="rejection_note">Alasan penolakan *</label>
            <textarea
                id="rejection_note"
                name="rejection_note"
                rows="3"
                required
                class="w-full px-3 py-2 border border-lspgray-border rounded-xl text-xs"
            ></textarea>
            <button type="submit" class="px-4 py-2 bg-lspred text-white rounded-xl text-xs font-semibold">
                Kirim Penolakan
            </button>
        </form>
    </div>
</div>
@endsection
