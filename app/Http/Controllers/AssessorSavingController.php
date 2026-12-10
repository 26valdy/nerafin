<?php

namespace App\Http\Controllers;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use App\Support\ExcelExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
// Model untuk mengambil transaksi penggunaan tabungan asesor.
use App\Models\Transaction;

// Controller pengelolaan tabungan asesor per tahun buku (setoran, pemakaian, dan ekspor).
class AssessorSavingController extends Controller
{
    // Menampilkan rekap tabungan asesor per tahun beserta opsi tahun dan ringkasan saldo.
    public function index(Request $request): View
    {
        // Validasi bulan yang dipilih, lalu gunakan bulan berjalan jika tidak ada pilihan.
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $year = (int) $request->input('year', now()->year);
        $month = (int) ($validated['month'] ?? now()->month);
        $search = $request->input('search');
        $yearOptions = AssessorSaving::query()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn($savingYear) => (int) $savingYear)
            ->push(now()->year)
            ->push($year)
            ->unique()
            ->sortDesc()
            ->values();

        $query = Assessor::with(['savings' => function ($q) use ($year) {
            $q->where('year', $year);
        }]);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $assessors = $query->orderBy('id')->get();

        // Rekap penggunaan tabungan yang sudah disetujui untuk bulan dan tahun terpilih.
        $monthlyUsage = Transaction::query()
            ->where('status', 'approved')
            ->whereNotNull('approved_at')
            ->whereYear('approved_at', $year)
            ->whereMonth('approved_at', $month)
            ->whereNotNull('assessor_saving_id')
            ->where('saving_used_amount', '>', 0)
            ->get(['assessor_id', 'saving_used_amount'])
            ->groupBy('assessor_id')
            ->map(fn($transactions) => (float) $transactions->sum('saving_used_amount'));

        // Ringkasan total simpanan, pemakaian, dan saldo akhir pada tahun terpilih
        $totalSaved = (float) AssessorSaving::where('year', $year)->sum('saved_amount');
        $totalUsed = (float) AssessorSaving::where('year', $year)->sum('used_amount');
        $endingBalance = max(0, $totalSaved - $totalUsed);

        $activeAssessorsCount = Assessor::where('is_active', true)->count();
        $totalAssessorsCount = Assessor::count();

        // Daftar seluruh asesor aktif untuk pilihan dropdown pada modal input
        $allActiveAssessors = Assessor::where('is_active', true)->orderBy('name')->get();

        return view('assessor_savings.index', compact(
            'assessors',
            'year',
            'yearOptions',
            'search',
            'totalSaved',
            'totalUsed',
            'endingBalance',
            'activeAssessorsCount',
            'totalAssessorsCount',
            'allActiveAssessors',
            // Kirim pilihan bulan dan rekap penggunaannya ke halaman.
            'month',
            'monthlyUsage',
        ));
    }

    // Mencatat penambahan atau pemakaian tabungan asesor (dengan validasi saldo cukup).
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'assessor_id' => ['required', 'exists:assessors,id'],
            'year' => ['required', 'integer'],
            'action_type' => ['required', 'in:add_saving,record_usage'],
            'amount' => ['required', 'numeric', 'min:1'],
        ], [
            'assessor_id.required' => 'Asesor wajib dipilih.',
            'year.required' => 'Tahun wajib diisi.',
            'amount.required' => 'Jumlah dana wajib diisi.',
            'amount.min' => 'Jumlah harus lebih besar dari 0.',
        ]);

        $saving = AssessorSaving::firstOrCreate(
            ['assessor_id' => $validated['assessor_id'], 'year' => $validated['year']],
            ['saved_amount' => 0, 'used_amount' => 0]
        );

        if ($validated['action_type'] === 'record_usage') {
            if ($validated['amount'] > $saving->ending_balance) {
                return back()->withErrors([
                    'amount' => 'Penggunaan melebihi saldo tabungan yang tersedia (Rp ' . number_format($saving->ending_balance, 0, ',', '.') . ').',
                ])->withInput();
            }

            $saving->increment('used_amount', $validated['amount']);
            $msg = 'Penggunaan tabungan asesor berhasil dicatat.';
        } else {
            $saving->increment('saved_amount', $validated['amount']);
            $msg = 'Penambahan tabungan asesor berhasil dicatat.';
        }

        return redirect()->route('assessor-savings.index', ['year' => $validated['year']])
            ->with('success', $msg);
    }

    // Mengekspor rekap tabungan asesor tahun terpilih ke file Excel (.xlsx) berstandar korporat.
    public function export(Request $request): StreamedResponse
    {
        $year = (int) $request->input('year', now()->year);
        $fileName = "Rekap_Tabungan_Asesor_{$year}_" . date('Ymd_His') . '.xlsx';

        $assessors = Assessor::with(['savings' => function ($q) use ($year) {
            $q->where('year', $year);
        }])->orderBy('id')->get();

        $spreadsheet = ExcelExport::createSpreadsheet("Rekap Tabungan Asesor {$year}", "Tabungan {$year}");
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['NO', 'KODE', 'NAMA ASESOR', 'TAHUN', 'TABUNGAN', 'PENGGUNAAN', 'SALDO AKHIR', 'STATUS'];
        $nextRow = ExcelExport::writeDocumentHeader($sheet, "Rekap Tabungan Asesor Tahun {$year}", [
            'Tahun Buku' => (string) $year,
            'Dicetak pada' => now()->format('d/m/Y H:i'),
        ], count($headers));

        $rows = [];
        $totalSaved = 0.0;
        $totalUsed = 0.0;
        $totalBalance = 0.0;

        foreach ($assessors as $idx => $a) {
            $saving = $a->savings->first();
            $saved = $saving ? (float) $saving->saved_amount : 0.0;
            $used = $saving ? (float) $saving->used_amount : 0.0;
            $balance = max(0.0, $saved - $used);

            $totalSaved += $saved;
            $totalUsed += $used;
            $totalBalance += $balance;

            $rows[] = [
                $idx + 1,
                $a->formatted_code,
                ExcelExport::cleanText($a->name),
                $year,
                $saved,
                $used,
                $balance,
                $a->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        ExcelExport::writeTable($sheet, $nextRow + 1, $headers, $rows, [
            'centerCols' => [1, 2, 4, 8],
            'currencyCols' => [5, 6, 7],
            'wrapCols' => [3],
            'summaryRows' => [
                ['', '', 'TOTAL KESELURUHAN', $year, $totalSaved, $totalUsed, $totalBalance, ''],
            ],
        ]);

        return ExcelExport::stream($spreadsheet, $fileName);
    }
}
