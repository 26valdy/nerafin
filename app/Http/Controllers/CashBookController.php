<?php

namespace App\Http\Controllers;

use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Support\ExcelExport;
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

    // Mengekspor buku kas periode terpilih ke format Excel (.xlsx) dengan saldo berjalan numerik.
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
        $monthName = Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F');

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
        $posDanaName = $filterPosDana
            ? (FundAllocation::find($posDanaId)?->name ?? 'Pos Dana Terpilih')
            : 'Semua Pos Dana';

        $fileName = "Buku_Kas_{$year}_{$month}_" . date('Ymd_His') . '.xlsx';
        $spreadsheet = ExcelExport::createSpreadsheet("Buku Kas {$monthName} {$year}", "Buku Kas {$monthName}");
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['NO', 'TANGGAL', 'REFERENSI', 'KETERANGAN', 'POS DANA', 'PENERIMAAN', 'PENGELUARAN', 'SALDO'];
        $nextRow = ExcelExport::writeDocumentHeader($sheet, 'Buku Kas Umum', [
            'Periode' => "{$monthName} {$year}",
            'Pos Dana' => $posDanaName,
            'Dicetak pada' => now()->format('d/m/Y H:i'),
        ], count($headers));

        $rows = [
            [
                1,
                Carbon::parse($startDate)->format('d/m/Y'),
                'SALDO-AWAL',
                "Saldo awal {$monthName} {$year}",
                'Saldo Awal',
                0.0,
                0.0,
                $runningBalance,
            ],
        ];

        $no = 2;
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($transactions as $t) {
            $income = $t->type === 'Penerimaan' ? (float) $t->amount : 0.0;
            $expense = $t->type === 'Pengeluaran' ? (float) $t->amount : 0.0;

            $totalIncome += $income;
            $totalExpense += $expense;
            $runningBalance += ($income - $expense);

            $rows[] = [
                $no++,
                $t->transaction_date->format('d/m/Y'),
                $t->transaction_code,
                ExcelExport::cleanText($t->description),
                ExcelExport::cleanText($t->fundAllocation?->name, 'Operasional'),
                $income,
                $expense,
                $runningBalance,
            ];
        }

        ExcelExport::writeTable($sheet, $nextRow + 1, $headers, $rows, [
            'centerCols' => [1, 2, 3],
            'currencyCols' => [6, 7, 8],
            'wrapCols' => [4],
            'summaryRows' => [
                ['', '', '', 'TOTAL MUTASI & SALDO AKHIR', '', $totalIncome, $totalExpense, $runningBalance],
            ],
        ]);

        return ExcelExport::stream($spreadsheet, $fileName);
    }
}
