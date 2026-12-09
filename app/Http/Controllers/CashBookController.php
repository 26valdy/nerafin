<?php

namespace App\Http\Controllers;

use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Controller Buku Kas: menyajikan mutasi transaksi approved secara kronologis beserta saldo berjalan (running balance).
class CashBookController extends Controller
{
    // Menampilkan buku kas bulanan beserta perhitungan saldo awal periode, mutasi, dan saldo akhir.
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $year = (int) ($validated['year'] ?? 2026);
        $month = (int) ($validated['month'] ?? 9);
        $posDanaId = $request->input('pos_dana');
        $filterPosDana = $posDanaId !== null && $posDanaId !== '' && $posDanaId !== 'Semua';

        $allocations = FundAllocation::where('is_active', true)->orderBy('name')->get();

        // Tentukan rentang tanggal awal & akhir bulan terpilih
        $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        // 1. Ambil saldo awal tahun buku
        $openingBalance = OpeningBalance::where('year', $year)->first();
        $yearlyInitial = $openingBalance ? (float) $openingBalance->amount : 0.0;

        // 2. Hitung akumulasi transaksi approved sebelum bulan terpilih sebagai saldo awal periode
        $priorIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->where('transaction_date', '<', $startDate)
            ->when($filterPosDana, fn($q) => $q->where('fund_allocation_id', $posDanaId))
            ->sum('amount');

        $priorExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->where('transaction_date', '<', $startDate)
            ->when($filterPosDana, fn($q) => $q->where('fund_allocation_id', $posDanaId))
            ->sum('amount');

        $periodOpeningBalance = $yearlyInitial + $priorIncome - $priorExpense;

        // 3. Ambil transaksi approved pada bulan terpilih secara kronologis
        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if ($filterPosDana) {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->orderBy('id')->get();
        $transactionCount = $transactions->count();

        // Hitung saldo berjalan (running balance) untuk setiap baris mutasi
        $runningBalance = $periodOpeningBalance;
        $totalPeriodIncome = 0;
        $totalPeriodExpense = 0;

        $mutations = [];

        // Sisipkan baris saldo awal sebagai entri pertama tabel mutasi
        $mutations[] = [
            'date' => Carbon::parse($startDate)->format('d M Y'),
            'reference' => 'SALDO-AWAL',
            'description' => "Saldo awal {$month}/{$year}",
            'income' => null,
            'expense' => null,
            'balance' => $runningBalance,
            'pos_dana' => 'Saldo Awal',
        ];

        foreach ($transactions as $t) {
            $income = $t->type === 'Penerimaan' ? (float) $t->amount : null;
            $expense = $t->type === 'Pengeluaran' ? (float) $t->amount : null;

            if ($income !== null) {
                $runningBalance += $income;
                $totalPeriodIncome += $income;
            }
            if ($expense !== null) {
                $runningBalance -= $expense;
                $totalPeriodExpense += $expense;
            }

            $mutations[] = [
                'date' => $t->transaction_date->format('d M Y'),
                'reference' => $t->transaction_code,
                'description' => $t->description,
                'income' => $income,
                'expense' => $expense,
                'balance' => $runningBalance,
                'pos_dana' => $t->fundAllocation?->name ?? 'Operasional LSP',
            ];
        }

        $periodEndingBalance = $runningBalance;

        return view('cash_book.index', compact(
            'mutations',
            'periodOpeningBalance',
            'totalPeriodIncome',
            'totalPeriodExpense',
            'periodEndingBalance',
            'allocations',
            'year',
            'month',
            'posDanaId',
            'transactions',
            'transactionCount'
        ));
    }

    // Mengekspor buku kas periode terpilih ke format CSV dengan perhitungan saldo berjalan.
    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $year = (int) ($validated['year'] ?? 2026);
        $month = (int) ($validated['month'] ?? 9);
        $posDanaId = $request->input('pos_dana');
        $filterPosDana = $posDanaId !== null && $posDanaId !== '' && $posDanaId !== 'Semua';

        $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $openingBalance = OpeningBalance::where('year', $year)->first();
        $yearlyInitial = $openingBalance ? (float) $openingBalance->amount : 0.0;

        $priorIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->where('transaction_date', '<', $startDate)
            ->when($filterPosDana, fn($q) => $q->where('fund_allocation_id', $posDanaId))
            ->sum('amount');

        $priorExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->where('transaction_date', '<', $startDate)
            ->when($filterPosDana, fn($q) => $q->where('fund_allocation_id', $posDanaId))
            ->sum('amount');

        $runningBalance = $yearlyInitial + $priorIncome - $priorExpense;

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if ($filterPosDana) {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->orderBy('id')->get();

        $fileName = "Buku_Kas_{$year}_{$month}_" . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($transactions, $runningBalance, $startDate, $month, $year) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, ['TANGGAL', 'REFERENSI', 'KETERANGAN', 'PENERIMAAN', 'PENGELUARAN', 'SALDO', 'POS DANA']);

            fputcsv($output, [
                Carbon::parse($startDate)->format('d M Y'),
                'SALDO-AWAL',
                "Saldo awal {$month}/{$year}",
                '-',
                '-',
                number_format($runningBalance, 0, ',', '.'),
                'Saldo Awal',
            ]);

            foreach ($transactions as $t) {
                $income = $t->type === 'Penerimaan' ? (float) $t->amount : 0;
                $expense = $t->type === 'Pengeluaran' ? (float) $t->amount : 0;

                $runningBalance += ($income - $expense);

                fputcsv($output, [
                    $t->transaction_date->format('d M Y'),
                    $t->transaction_code,
                    $t->description,
                    $income > 0 ? number_format($income, 0, ',', '.') : '-',
                    $expense > 0 ? number_format($expense, 0, ',', '.') : '-',
                    number_format($runningBalance, 0, ',', '.'),
                    $t->fundAllocation?->name ?? 'Operasional LSP',
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
