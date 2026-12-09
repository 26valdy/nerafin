<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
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

    // Mengekspor rincian transaksi laporan keuangan periode terpilih ke CSV (format Excel).
    public function exportExcel(Request $request): StreamedResponse
    {
        ['start_date' => $startDate, 'end_date' => $endDate] = $this->validatedPeriod($request);
        $posDanaId = $request->input('pos_dana');

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if (!empty($posDanaId) && $posDanaId !== 'Semua') {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->get();

        $fileName = 'Laporan_Keuangan_LSP_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($transactions, $startDate, $endDate) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, ['LAPORAN KEUANGAN LSP KOMPETENSI NUSANTARA']);
            fputcsv($output, ["Periode: {$startDate} s.d. {$endDate}"]);
            fputcsv($output, []);

            fputcsv($output, ['NO', 'TANGGAL', 'KODE TRANSAKSI', 'JENIS', 'KATEGORI', 'POS DANA', 'JUMLAH (RP)', 'KETERANGAN']);

            $no = 1;
            $totalPenerimaan = 0;
            $totalPengeluaran = 0;

            foreach ($transactions as $t) {
                if ($t->type === 'Penerimaan') {
                    $totalPenerimaan += (float) $t->amount;
                } else {
                    $totalPengeluaran += (float) $t->amount;
                }

                fputcsv($output, [
                    $no++,
                    $t->transaction_date->format('d/m/Y'),
                    $t->transaction_code,
                    $t->type,
                    $t->category?->name ?? '-',
                    $t->fundAllocation?->name ?? '-',
                    number_format($t->amount, 0, ',', '.'),
                    $t->description,
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, ['', '', '', 'TOTAL PENERIMAAN', '', '', number_format($totalPenerimaan, 0, ',', '.')]);
            fputcsv($output, ['', '', '', 'TOTAL PENGELUARAN', '', '', number_format($totalPengeluaran, 0, ',', '.')]);
            fputcsv($output, ['', '', '', 'SURPLUS / (DEFISIT)', '', '', number_format($totalPenerimaan - $totalPengeluaran, 0, ',', '.')]);

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Menyiapkan tampilan cetak / PDF laporan keuangan beserta rekap per kategori.
    public function exportPdf(Request $request): View
    {
        ['start_date' => $startDate, 'end_date' => $endDate] = $this->validatedPeriod($request);
        $posDanaId = $request->input('pos_dana');

        $query = Transaction::with(['category', 'fundAllocation'])
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        if (!empty($posDanaId) && $posDanaId !== 'Semua') {
            $query->where('fund_allocation_id', $posDanaId);
        }

        $transactions = $query->orderBy('transaction_date')->get();

        $totalIncome = (float) $transactions->where('type', 'Penerimaan')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'Pengeluaran')->sum('amount');
        $surplus = $totalIncome - $totalExpense;

        $endingBalance = $this->calculateEndingBalance($endDate, $posDanaId);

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

        return view('financial_reports.pdf', compact(
            'startDate',
            'endDate',
            'transactions',
            'totalIncome',
            'totalExpense',
            'surplus',
            'endingBalance',
            'categoriesBreakdown'
        ));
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
