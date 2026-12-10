<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Support\ExcelExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Controller Laporan Keuangan: menyusun ringkasan surplus/defisit, rekap per kategori, tren bulanan, serta ekspor CSV & PDF.
class FinancialReportController extends Controller
{
    // Menampilkan halaman laporan keuangan terfilter periode dan pos dana.
    public function index(Request $request): View
    {
        ['start_date' => $startDate, 'end_date' => $endDate] = $this->validatedPeriod($request);
        $posDanaId = $request->input('pos_dana');

        $allocations = FundAllocation::where('is_active', true)->orderBy('name')->get();

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if (!empty($posDanaId) && $posDanaId !== 'Semua') {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->get();

        // 1. Metrik ringkasan periode (penerimaan, pengeluaran, surplus/defisit, saldo akhir)
        $incomeCount = $transactions->where('type', 'Penerimaan')->count();
        $totalIncome = (float) $transactions->where('type', 'Penerimaan')->sum('amount');

        $expenseCount = $transactions->where('type', 'Pengeluaran')->count();
        $totalExpense = (float) $transactions->where('type', 'Pengeluaran')->sum('amount');

        $surplus = $totalIncome - $totalExpense;
        $surplusPercentage = $totalIncome > 0 ? round(($surplus / $totalIncome) * 100, 1) : 0;

        $endingBalance = $this->calculateEndingBalance($endDate, $posDanaId);

        // 2. Rekapitulasi total & persentase porsi per kategori
        $categoriesBreakdown = [];
        $grouped = $transactions->groupBy('category_id');

        foreach ($grouped as $catId => $txs) {
            $cat = Category::find($catId);
            $catTotal = (float) $txs->sum('amount');
            $type = $txs->first()->type;
            $denominator = $type === 'Penerimaan' ? $totalIncome : $totalExpense;
            $portion = $denominator > 0 ? round(($catTotal / $denominator) * 100, 1) : 0;

            $categoriesBreakdown[] = [
                'name' => $cat?->name ?? 'Lain-lain',
                'type' => $type,
                'count' => $txs->count(),
                'total' => $catTotal,
                'portion' => $portion,
            ];
        }

        // Urutkan kategori dari nominal terbesar ke terkecil
        usort($categoriesBreakdown, fn($a, $b) => $b['total'] <=> $a['total']);

        // 3. Tren penerimaan & pengeluaran per bulan dalam rentang tanggal laporan
        $monthlyTrend = [];
        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->endOfDay();
        $filterByAllocation = $posDanaId !== null
            && $posDanaId !== ''
            && $posDanaId !== 'Semua';
        $monthCursor = $rangeStart->copy()->startOfMonth();

        while ($monthCursor->lte($rangeEnd)) {
            $periodStart = $monthCursor->copy()->startOfMonth();
            if ($periodStart->lt($rangeStart)) {
                $periodStart = $rangeStart->copy();
            }

            $periodEnd = $monthCursor->copy()->endOfMonth();
            if ($periodEnd->gt($rangeEnd)) {
                $periodEnd = $rangeEnd->copy();
            }

            $mIncome = (float) Transaction::where('status', 'approved')
                ->where('type', 'Penerimaan')
                ->whereBetween('transaction_date', [
                    $periodStart->toDateString(),
                    $periodEnd->toDateString(),
                ])
                ->when($filterByAllocation, fn($q) => $q->where('fund_allocation_id', $posDanaId))
                ->sum('amount');

            $mExpense = (float) Transaction::where('status', 'approved')
                ->where('type', 'Pengeluaran')
                ->whereBetween('transaction_date', [
                    $periodStart->toDateString(),
                    $periodEnd->toDateString(),
                ])
                ->when($filterByAllocation, fn($q) => $q->where('fund_allocation_id', $posDanaId))
                ->sum('amount');

            $monthlyTrend[] = [
                'label' => $monthCursor->copy()->locale('id')->translatedFormat('M Y'),
                'income' => $mIncome,
                'expense' => $mExpense,
                'income_in_millions' => round($mIncome / 1000000, 1),
                'expense_in_millions' => round($mExpense / 1000000, 1),
            ];

            $monthCursor->addMonth();
        }

        return view('financial_reports.index', compact(
            'startDate',
            'endDate',
            'posDanaId',
            'allocations',
            'incomeCount',
            'totalIncome',
            'expenseCount',
            'totalExpense',
            'surplus',
            'surplusPercentage',
            'endingBalance',
            'categoriesBreakdown',
            'monthlyTrend'
        ));
    }

    // Mengekspor laporan keuangan periode terpilih ke Excel (.xlsx) berisi 2 sheet: Ringkasan & Rincian Transaksi.
    public function exportExcel(Request $request): StreamedResponse
    {
        ['start_date' => $startDate, 'end_date' => $endDate] = $this->validatedPeriod($request);
        $posDanaId = $request->input('pos_dana');

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        $filterByAllocation = !empty($posDanaId) && $posDanaId !== 'Semua';
        if ($filterByAllocation) {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->get();
        $totalIncome = (float) $transactions->where('type', 'Penerimaan')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'Pengeluaran')->sum('amount');
        $surplus = $totalIncome - $totalExpense;
        $endingBalance = $this->calculateEndingBalance($endDate, $posDanaId);
        $posDanaName = $filterByAllocation
            ? (FundAllocation::find($posDanaId)?->name ?? 'Pos Dana Terpilih')
            : 'Semua Pos Dana';
        $periodLabel = Carbon::parse($startDate)->format('d/m/Y') . ' s.d. ' . Carbon::parse($endDate)->format('d/m/Y');

        $spreadsheet = ExcelExport::createSpreadsheet('Laporan Keuangan NERAFIN', 'Ringkasan & Kategori');

        // Sheet 1: Ringkasan Eksekutif & Rekap per Kategori
        $summarySheet = $spreadsheet->getActiveSheet();
        $meta = [
            'Periode' => $periodLabel,
            'Pos Dana' => $posDanaName,
            'Dicetak pada' => now()->format('d/m/Y H:i'),
        ];
        $nextRow = ExcelExport::writeDocumentHeader($summarySheet, 'Laporan Keuangan - Ringkasan', $meta, 6);

        $kpiRows = [
            [1, 'Total Penerimaan', 'Penerimaan Disetujui', $transactions->where('type', 'Penerimaan')->count(), $totalIncome, ''],
            [2, 'Total Pengeluaran', 'Pengeluaran Disetujui', $transactions->where('type', 'Pengeluaran')->count(), $totalExpense, ''],
            [3, 'Surplus / (Defisit)', 'Selisih Bersih Periode', $transactions->count(), $surplus, ''],
        ];
        if ($endingBalance !== null) {
            $kpiRows[] = [4, 'Saldo Akhir Kas', 'Akumulasi s.d. Akhir Periode', '-', $endingBalance, ''];
        }

        $afterKpiRow = ExcelExport::writeTable(
            $summarySheet,
            $nextRow + 1,
            ['NO', 'INDIKATOR', 'KETERANGAN', 'JML TRANSAKSI', 'NOMINAL', 'CATATAN'],
            $kpiRows,
            [
                'centerCols' => [1, 4],
                'currencyCols' => [5],
                'freezeHeader' => false,
            ]
        );

        // Rekap per Kategori di bawah tabel KPI
        $categoryRows = [];
        $grouped = $transactions->groupBy('category_id');
        foreach ($grouped as $catId => $txs) {
            $cat = Category::find($catId);
            $catTotal = (float) $txs->sum('amount');
            $type = $txs->first()->type;
            $denominator = $type === 'Penerimaan' ? $totalIncome : $totalExpense;
            $portion = $denominator > 0 ? round(($catTotal / $denominator) * 100, 1) : 0;

            $categoryRows[] = [
                'name' => ExcelExport::cleanText($cat?->name, 'Lain-lain'),
                'type' => $type,
                'count' => $txs->count(),
                'total' => $catTotal,
                'portion' => $portion . '%',
            ];
        }
        usort($categoryRows, fn($a, $b) => $b['total'] <=> $a['total']);

        $catTableRows = [];
        foreach ($categoryRows as $idx => $cb) {
            $catTableRows[] = [$idx + 1, $cb['name'], $cb['type'], $cb['count'], $cb['total'], $cb['portion']];
        }

        ExcelExport::writeTable(
            $summarySheet,
            $afterKpiRow + 2,
            ['NO', 'NAMA KATEGORI', 'JENIS', 'JML TRANSAKSI', 'TOTAL REALISASI', 'PORSI'],
            $catTableRows,
            [
                'centerCols' => [1, 3, 4, 6],
                'currencyCols' => [5],
                'freezeHeader' => false,
            ]
        );

        // Sheet 2: Rincian Transaksi Approved
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Rincian Transaksi');
        $detailHeaders = ['NO', 'TANGGAL', 'KODE TRANSAKSI', 'JENIS', 'KATEGORI', 'POS DANA', 'JUMLAH', 'KETERANGAN'];
        $detailNextRow = ExcelExport::writeDocumentHeader($detailSheet, 'Laporan Keuangan - Rincian Transaksi', $meta, count($detailHeaders));

        $detailRows = [];
        foreach ($transactions as $idx => $t) {
            $detailRows[] = [
                $idx + 1,
                $t->transaction_date->format('d/m/Y'),
                $t->transaction_code,
                $t->type,
                ExcelExport::cleanText($t->category?->name),
                ExcelExport::cleanText($t->fundAllocation?->name),
                (float) $t->amount,
                ExcelExport::cleanText($t->description),
            ];
        }

        $summaryFooter = [
            ['', '', '', '', '', 'TOTAL PENERIMAAN', $totalIncome, ''],
            ['', '', '', '', '', 'TOTAL PENGELUARAN', $totalExpense, ''],
            ['', '', '', '', '', 'SURPLUS / (DEFISIT)', $surplus, ''],
        ];
        if ($endingBalance !== null) {
            $summaryFooter[] = ['', '', '', '', '', 'SALDO AKHIR KAS', $endingBalance, ''];
        }

        ExcelExport::writeTable($detailSheet, $detailNextRow + 1, $detailHeaders, $detailRows, [
            'centerCols' => [1, 2, 3, 4],
            'currencyCols' => [7],
            'wrapCols' => [8],
            'summaryRows' => $summaryFooter,
        ]);

        $spreadsheet->setActiveSheetIndex(0);
        $fileName = 'Laporan_Keuangan_NERAFIN_' . date('Ymd_His') . '.xlsx';

        return ExcelExport::stream($spreadsheet, $fileName);
    }

    // Menghasilkan file PDF A4 siap arsip/cetak menggunakan DomPDF.
    public function exportPdf(Request $request): Response
    {
        ['start_date' => $startDate, 'end_date' => $endDate] = $this->validatedPeriod($request);
        $posDanaId = $request->input('pos_dana');

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        $filterByAllocation = !empty($posDanaId) && $posDanaId !== 'Semua';
        if ($filterByAllocation) {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->get();

        $totalIncome = (float) $transactions->where('type', 'Penerimaan')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'Pengeluaran')->sum('amount');
        $surplus = $totalIncome - $totalExpense;

        $endingBalance = $this->calculateEndingBalance($endDate, $posDanaId);
        $posDanaName = $filterByAllocation
            ? (FundAllocation::find($posDanaId)?->name ?? 'Pos Dana Terpilih')
            : 'Semua Pos Dana';

        // Rekap per Kategori
        $categoriesBreakdown = [];
        $grouped = $transactions->groupBy('category_id');

        foreach ($grouped as $catId => $txs) {
            $cat = Category::find($catId);
            $catTotal = (float) $txs->sum('amount');
            $type = $txs->first()->type;
            $denominator = $type === 'Penerimaan' ? $totalIncome : $totalExpense;
            $portion = $denominator > 0 ? round(($catTotal / $denominator) * 100, 1) : 0;

            $categoriesBreakdown[] = [
                'name' => $cat?->name ?? 'Lain-lain',
                'type' => $type,
                'count' => $txs->count(),
                'total' => $catTotal,
                'portion' => $portion,
            ];
        }

        usort($categoriesBreakdown, fn($a, $b) => $b['total'] <=> $a['total']);

        $fileName = "Laporan_Keuangan_NERAFIN_{$startDate}_{$endDate}.pdf";

        return Pdf::loadView('financial_reports.pdf', compact(
            'startDate',
            'endDate',
            'posDanaName',
            'transactions',
            'totalIncome',
            'totalExpense',
            'surplus',
            'endingBalance',
            'categoriesBreakdown'
        ))->setPaper('a4', 'portrait')->stream($fileName);
    }

    // Menghitung saldo kas global sampai tanggal akhir periode (null jika difilter per satu pos dana).
    private function calculateEndingBalance(string $endDate, ?string $posDanaId): ?float
    {
        if ($posDanaId !== null && $posDanaId !== '' && $posDanaId !== 'Semua') {
            return null;
        }

        $balanceDate = Carbon::parse($endDate);
        $year = $balanceDate->year;
        $initialBalance = (float) (OpeningBalance::where('year', $year)->value('amount') ?? 0);

        $yearToDateTransactions = Transaction::where('status', 'approved')
            ->whereYear('transaction_date', $year)
            ->whereDate('transaction_date', '<=', $balanceDate->toDateString());

        $income = (float) (clone $yearToDateTransactions)
            ->where('type', 'Penerimaan')
            ->sum('amount');
        $expense = (float) (clone $yearToDateTransactions)
            ->where('type', 'Pengeluaran')
            ->sum('amount');

        return $initialBalance + $income - $expense;
    }

    // Memvalidasi rentang tanggal laporan (default: awal tahun berjalan hingga hari ini).
    private function validatedPeriod(Request $request): array
    {
        return validator(
            [
                'start_date' => $request->input('start_date', now()->startOfYear()->toDateString()),
                'end_date' => $request->input('end_date', now()->toDateString()),
            ],
            [
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            ]
        )->validate();
    }
}
