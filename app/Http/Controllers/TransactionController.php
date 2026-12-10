<?php

namespace App\Http\Controllers;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use App\Models\Category;
use App\Models\FundAllocation;
use App\Models\Transaction;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Controller transaksi untuk Bendahara: daftar, pengajuan transaksi baru, detail, unduh bukti, dan ekspor CSV.
class TransactionController extends Controller
{
    // Menampilkan riwayat transaksi dengan filter pencarian, jenis, status, dan periode.
    public function index(Request $request): View
    {
        $query = Transaction::with(['category', 'fundAllocation', 'assessor', 'creator']);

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

        if ($request->filled('type') && $request->type !== 'Semua jenis') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'Semua status') {
            $query->where('status', strtolower($request->status));
        }

        if ($request->filled('period')) {
            // Format periode: YYYY-MM
            $parts = explode('-', $request->period);
            if (count($parts) === 2) {
                $query->whereYear('transaction_date', $parts[0])
                      ->whereMonth('transaction_date', $parts[1]);
            }
        }

        $transactions = $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    // Menampilkan form pengajuan transaksi baru dengan data master yang aktif.
    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $allocations = FundAllocation::where('is_active', true)->orderBy('name')->get();
        $assessors = Assessor::with('savings')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('transactions.create', compact('categories', 'allocations', 'assessors'));
    }

    // Memvalidasi dan menyimpan pengajuan transaksi baru dengan status awal pending.
    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'transaction_date' => ['required', 'date'],
            'type' => ['required', 'in:Penerimaan,Pengeluaran'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'description' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
            'fund_allocation_id' => [
                'nullable',
                Rule::exists('fund_allocations', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'assessor_id' => [
                'nullable',
                Rule::exists('assessors', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'saving_used_amount' => ['nullable', 'numeric', 'min:0'],
            'proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];

        $messages = [
            'transaction_date.required' => 'Tanggal wajib diisi.',
            'type.required' => 'Jenis transaksi wajib dipilih.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'description.required' => 'Keterangan wajib diisi.',
            'amount.required' => 'Jumlah transaksi wajib diisi.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
        ];

        $validated = $request->validate($rules, $messages);

        // Validasi bisnis 1: jenis kategori harus sesuai jenis transaksi, dan pos dana harus aktif di tahun transaksi
        $category = Category::find($validated['category_id']);
        if (!$category || !$category->is_active) {
            return back()->withErrors(['category_id' => 'Kategori yang dipilih tidak aktif atau tidak valid.'])->withInput();
        }

        if ($category->type !== $validated['type']) {
            return back()->withErrors([
                'category_id' => "Kategori \"{$category->name}\" hanya untuk jenis {$category->type}.",
            ])->withInput();
        }

        $transactionYear = Carbon::parse($validated['transaction_date'])->year;

        if (!empty($validated['fund_allocation_id'])) {
            $fundAllocation = FundAllocation::find($validated['fund_allocation_id']);
            if (!$fundAllocation || !$fundAllocation->is_active) {
                return back()->withErrors([
                    'fund_allocation_id' => 'Pos dana yang dipilih tidak aktif atau tidak valid.',
                ])->withInput();
            }

            if ((int) $fundAllocation->year !== $transactionYear) {
                return back()->withErrors([
                    'fund_allocation_id' => "Pos dana {$fundAllocation->name} tidak berlaku untuk tahun {$transactionYear}.",
                ])->withInput();
            }
        }

        if (!empty($validated['assessor_id'])) {
            $assessor = Assessor::find($validated['assessor_id']);
            if (!$assessor || !$assessor->is_active) {
                return back()->withErrors([
                    'assessor_id' => 'Asesor yang dipilih tidak aktif atau tidak valid.',
                ])->withInput();
            }
        }

        // Validasi bisnis 2: pemakaian tabungan asesor hanya untuk pengeluaran dan tidak boleh melebihi saldo/nominal transaksi
        $savingUsed = (float) ($validated['saving_used_amount'] ?? 0);
        $assessorSavingId = null;

        if ($savingUsed > 0) {
            if ($validated['type'] !== 'Pengeluaran') {
                return back()->withErrors([
                    'saving_used_amount' => 'Tabungan asesor hanya dapat digunakan untuk transaksi pengeluaran.',
                ])->withInput();
            }

            if ($savingUsed > (float) $validated['amount']) {
                return back()->withErrors([
                    'saving_used_amount' => 'Jumlah penggunaan tabungan tidak boleh melebihi jumlah transaksi.',
                ])->withInput();
            }

            if (empty($validated['assessor_id'])) {
                return back()->withErrors(['assessor_id' => 'Asesor harus dipilih jika menggunakan tabungan asesor.'])->withInput();
            }

            $assessor = Assessor::with('savings')->find($validated['assessor_id']);
            $saving = $assessor ? $assessor->savings()->where('year', $transactionYear)->first() : null;
            $available = $saving ? (float) $saving->ending_balance : 0.0;

            if ($savingUsed > $available) {
                return back()->withErrors([
                    'saving_used_amount' => 'Melebihi saldo tabungan Rp ' . number_format($available, 0, ',', '.') . '.',
                ])->withInput();
            }

            $assessorSavingId = $saving?->id;
        }

        // Simpan file bukti transaksi ke disk lokal (non-publik) jika diunggah
        $proofDoc = null;
        if ($request->hasFile('proof_file')) {
            $proofDoc = $request->file('proof_file')->store('proofs', 'local');
            if ($proofDoc === false) {
                throw new \RuntimeException('Bukti transaksi gagal disimpan.');
            }
        }

        Transaction::create([
            'transaction_date' => $validated['transaction_date'],
            'type' => $validated['type'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'category_id' => $validated['category_id'],
            'fund_allocation_id' => $validated['fund_allocation_id'] ?? null,
            'assessor_id' => $validated['assessor_id'] ?? null,
            'assessor_saving_id' => $assessorSavingId,
            'saving_used_amount' => $savingUsed,
            'proof_document' => $proofDoc,
            'status' => 'pending',
            'created_by' => Auth::id() ?? 1,
        ]);

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan dan diajukan untuk persetujuan Ketua.');
    }

    // Menampilkan halaman detail transaksi beserta relasi terkait.
    public function show(Transaction $transaction): View
    {
        $transaction->load(['category', 'fundAllocation', 'assessor', 'assessorSaving', 'creator', 'approver']);
        return view('transactions.show', compact('transaction'));
    }

    // Mengunduh file bukti transaksi dari storage lokal setelah memvalidasi path agar aman dari path traversal.
    public function proof(Transaction $transaction): StreamedResponse
    {
        abort_unless($transaction->proof_document, 404);

        $path = $transaction->proof_document;
        $proofName = substr($path, strlen('proofs/'));
        abort_unless(
            str_starts_with($path, 'proofs/')
            && $proofName !== ''
            && basename($proofName) === $proofName
            && !str_contains($proofName, '\\'),
            404
        );
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    // Mengekspor daftar transaksi terfilter ke format Excel (.xlsx) berstandar korporat.
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'Riwayat_Transaksi_NERAFIN_' . date('Ymd_His') . '.xlsx';

        $query = Transaction::with(['category', 'fundAllocation', 'assessor', 'creator']);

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

        if ($request->filled('type') && $request->type !== 'Semua jenis') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'Semua status') {
            $query->where('status', strtolower($request->status));
        }

        if ($request->filled('period')) {
            $parts = explode('-', $request->period);
            if (count($parts) === 2) {
                $query->whereYear('transaction_date', $parts[0])
                      ->whereMonth('transaction_date', $parts[1]);
            }
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->get();
        $typeLabel = $request->input('type') ?: 'Semua jenis';
        $statusLabel = $request->input('status') ?: 'Semua status';
        $periodLabel = $request->input('period') ?: 'Semua periode';

        $spreadsheet = ExcelExport::createSpreadsheet('Riwayat Transaksi Keuangan', 'Riwayat Transaksi');
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['NO', 'ID TRANSAKSI', 'TANGGAL', 'JENIS', 'KATEGORI', 'POS DANA', 'JUMLAH', 'STATUS', 'KETERANGAN'];
        $nextRow = ExcelExport::writeDocumentHeader($sheet, 'Riwayat Transaksi Keuangan', [
            'Filter' => "Jenis: {$typeLabel} | Status: {$statusLabel} | Periode: {$periodLabel}",
            'Dicetak pada' => now()->format('d/m/Y H:i'),
        ], count($headers));

        $rows = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($transactions as $idx => $t) {
            $amount = (float) $t->amount;
            if ($t->type === 'Penerimaan') {
                $totalIncome += $amount;
            } else {
                $totalExpense += $amount;
            }

            $rows[] = [
                $idx + 1,
                $t->transaction_code,
                $t->transaction_date->format('d/m/Y'),
                $t->type,
                ExcelExport::cleanText($t->category?->name),
                ExcelExport::cleanText($t->fundAllocation?->name),
                $amount,
                ucfirst($t->status),
                ExcelExport::cleanText($t->description),
            ];
        }

        ExcelExport::writeTable($sheet, $nextRow + 1, $headers, $rows, [
            'centerCols' => [1, 2, 3, 4, 8],
            'currencyCols' => [7],
            'wrapCols' => [9],
            'summaryRows' => [
                ['', '', '', '', '', 'TOTAL PENERIMAAN', $totalIncome, '', ''],
                ['', '', '', '', '', 'TOTAL PENGELUARAN', $totalExpense, '', ''],
                ['', '', '', '', '', 'SELISIH BERSIH', $totalIncome - $totalExpense, '', ''],
            ],
        ]);

        return ExcelExport::stream($spreadsheet, $fileName);
    }
}
