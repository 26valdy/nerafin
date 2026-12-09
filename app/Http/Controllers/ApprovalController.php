<?php

namespace App\Http\Controllers;

use App\Models\AssessorSaving;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Controller khusus Ketua untuk meninjau, menyetujui, atau menolak transaksi berstatus pending.
class ApprovalController extends Controller
{
    // Menampilkan daftar antrean transaksi pending beserta statistik ringkasnya.
    public function index(Request $request): View
    {
        $currentDate = now();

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

        // Statistik antrean pending dan total yang sudah disetujui bulan ini
        $pendingCount = Transaction::where('status', 'pending')->count();
        $pendingTotalAmount = (float) Transaction::where('status', 'pending')->sum('amount');
        $approvedThisMonthCount = Transaction::where('status', 'approved')
            ->whereYear('approved_at', $currentDate->year)
            ->whereMonth('approved_at', $currentDate->month)
            ->count();

        return view('approvals.index', compact(
            'pendingTransactions',
            'pendingCount',
            'pendingTotalAmount',
            'approvedThisMonthCount'
        ));
    }

    // Menampilkan detail transaksi pending (mengembalikan JSON jika dipanggil via modal AJAX).
    public function show(Transaction $transaction): JsonResponse|View
    {
        $transaction->load(['category', 'fundAllocation', 'creator', 'assessor', 'assessorSaving.assessor']);

        if ($transaction->status !== 'pending') {
            abort(404);
        }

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
                'proof_document' => $transaction->proof_document
                    ? basename($transaction->proof_document)
                    : null,
                'proof_url' => $transaction->proof_document
                    ? route('transactions.proof', $transaction)
                    : null,
                'status' => $transaction->status,
            ]);
        }

        return view('approvals.show', compact('transaction'));
    }

    // Menyetujui transaksi dalam DB transaction dengan row-locking untuk mencegah double-approval & memastikan saldo tabungan cukup.
    public function approve(Transaction $transaction): RedirectResponse
    {
        $approved = DB::transaction(function () use ($transaction): bool {
            $lockedTransaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTransaction->status !== 'pending') {
                return false;
            }

            // Jika transaksi memakai tabungan asesor, validasi ulang saldo akhir lalu catat pemakaiannya
            if ((float) $lockedTransaction->saving_used_amount > 0) {
                $saving = $lockedTransaction->assessor_saving_id
                    ? AssessorSaving::query()
                        ->lockForUpdate()
                        ->find($lockedTransaction->assessor_saving_id)
                    : null;

                if (
                    !$saving
                    || (float) $saving->ending_balance
                        < (float) $lockedTransaction->saving_used_amount
                ) {
                    throw ValidationException::withMessages([
                        'transaction' => 'Saldo tabungan asesor tidak mencukupi untuk menyetujui transaksi ini.',
                    ]);
                }

                $saving->increment('used_amount', $lockedTransaction->saving_used_amount);
            }

            $lockedTransaction->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            return true;
        });

        if (!$approved) {
            return back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
        }

        return redirect()->route('approvals.index')
            ->with('success', "Transaksi {$transaction->transaction_code} berhasil disetujui (Approved).");
    }

    // Menolak transaksi pending beserta catatan alasan penolakan dari Ketua.
    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        $rejected = DB::transaction(function () use ($request, $transaction): bool {
            $lockedTransaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTransaction->status !== 'pending') {
                return false;
            }

            $lockedTransaction->update([
                'status' => 'rejected',
                'rejection_note' => $request->input('rejection_note', 'Data tidak sesuai atau bukti pendukung belum lengkap.'),
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            return true;
        });

        if (!$rejected) {
            return back()->with('error', 'Transaksi ini sudah diproses sebelumnya.');
        }

        return redirect()->route('approvals.index')
            ->with('success', "Transaksi {$transaction->transaction_code} telah ditolak (Rejected).");
    }
}
