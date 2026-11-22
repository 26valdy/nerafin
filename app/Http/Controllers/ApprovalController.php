<?php

namespace App\Http\Controllers;

use App\Models\AssessorSaving;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $currentMonth = 9; // September per UI context, or current month
        $year = 2026;

        $query = Transaction::with(['category', 'fundAllocation', 'creator', 'assessor', 'assessorSaving'])
            ->where('status', 'pending');

        if ($request->filled('type') && $request->type !== 'Semua jenis') {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $pendingTransactions = $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Stats
        $pendingCount = Transaction::where('status', 'pending')->count();
        $pendingTotalAmount = (float) Transaction::where('status', 'pending')->sum('amount');
        $approvedThisMonthCount = Transaction::where('status', 'approved')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $currentMonth)
            ->count();

        return view('approvals.index', compact(
            'pendingTransactions',
            'pendingCount',
            'pendingTotalAmount',
            'approvedThisMonthCount'
        ));
    }

    public function show(Transaction $transaction): JsonResponse|View
    {
        $transaction->load(['category', 'fundAllocation', 'creator', 'assessor', 'assessorSaving.assessor']);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'id' => $transaction->id,
                'code' => $transaction->transaction_code,
                'date' => $transaction->transaction_date->format('d F Y'),
                'created_at_formatted' => $transaction->created_at->format('d M Y, H.i'),
                'type' => $transaction->type,
                'amount' => (float) $transaction->amount,
                'amount_formatted' => 'Rp ' . number_format($transaction->amount, 0, ',', '.'),
                'category_name' => $transaction->category?->name ?? '-',
                'fund_allocation_name' => $transaction->fundAllocation?->name ?? '-',
                'fund_allocation_remaining' => $transaction->fundAllocation ? 'Rp ' . number_format($transaction->fundAllocation->remaining_amount, 0, ',', '.') : '-',
                'creator_name' => $transaction->creator?->name ?? 'Dewi Sartika',
                'assessor_name' => $transaction->assessor?->name ?? '-',
                'saving_used' => (float) $transaction->saving_used_amount,
                'saving_used_formatted' => 'Rp ' . number_format($transaction->saving_used_amount, 0, ',', '.'),
                'saving_balance_formatted' => $transaction->assessorSaving ? 'Rp ' . number_format($transaction->assessorSaving->ending_balance, 0, ',', '.') : '-',
                'description' => $transaction->description,
                'proof_document' => $transaction->proof_document,
                'status' => $transaction->status,
            ]);
        }

        return view('approvals.show', compact('transaction'));
    }

    public function approve(Transaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'pending') {
            return back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
        }

        $transaction->update([
            'status' => 'approved',
            'approved_by' => Auth::id() ?? 2,
            'approved_at' => now(),
        ]);

        // If transaction used assessor saving, increment used_amount in saving record
        if ($transaction->assessor_saving_id && $transaction->saving_used_amount > 0) {
            $saving = AssessorSaving::find($transaction->assessor_saving_id);
            if ($saving) {
                $saving->increment('used_amount', $transaction->saving_used_amount);
            }
        }

        return redirect()->route('approvals.index')
            ->with('success', "Transaksi {$transaction->transaction_code} berhasil disetujui (Approved).");
    }

    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'pending') {
            return back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
        }

        $transaction->update([
            'status' => 'rejected',
            'rejection_note' => $request->input('rejection_note', 'Data tidak sesuai atau bukti pendukung belum lengkap.'),
            'approved_by' => Auth::id() ?? 2,
            'approved_at' => now(),
        ]);

        return redirect()->route('approvals.index')
            ->with('success', "Transaksi {$transaction->transaction_code} telah ditolak (Rejected).");
    }
}
