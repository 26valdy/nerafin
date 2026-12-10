<?php

namespace App\Http\Controllers;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use App\Support\ExcelExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Controller master data asesor beserta saldo tabungan dan ekspor CSV.
class AssessorController extends Controller
{
    // Menampilkan daftar asesor terfilter beserta ringkasan total tabungan tahun berjalan.
    public function index(Request $request): View
    {
        $query = Assessor::with('savings');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('no_registration', 'like', "%{$search}%")
                  ->orWhere('competency_field', 'like', "%{$search}%");
            });
        }

        $assessors = $query->orderBy('id')->paginate(10)->withQueryString();

        $totalAssessors = Assessor::count();
        $activeAssessors = Assessor::where('is_active', true)->count();

        // Total saldo tabungan seluruh asesor pada tahun berjalan
        $year = now()->year;
        $totalSavings = AssessorSaving::where('year', $year)
            ->selectRaw('SUM(saved_amount - used_amount) as total')
            ->value('total') ?? 0;

        return view('assessors.index', compact(
            'assessors',
            'totalAssessors',
            'activeAssessors',
            'totalSavings',
            'year'
        ));
    }

    // Menyimpan asesor baru (otomatis generate kode ASR-XXX jika kosong) beserta saldo awal opsional.
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'no_registration' => ['nullable', 'string', 'max:100'],
            'competency_field' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'initial_saving' => ['nullable', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Nama asesor wajib diisi.',
            'is_active.required' => 'Status asesor wajib dipilih.',
        ]);

        if (empty($validated['code'])) {
            $nextId = Assessor::max('id') + 1;
            $validated['code'] = sprintf('ASR-%03d', $nextId);
        }

        $assessor = Assessor::create($validated);

        if (!empty($validated['initial_saving']) && $validated['initial_saving'] > 0) {
            AssessorSaving::create([
                'assessor_id' => $assessor->id,
                'year' => now()->year,
                'saved_amount' => $validated['initial_saving'],
                'used_amount' => 0,
            ]);
        }

        return redirect()->route('assessors.index')->with('success', 'Data asesor berhasil ditambahkan.');
    }

    // Memperbarui profil dan status aktif asesor.
    public function update(Request $request, Assessor $assessor): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'no_registration' => ['nullable', 'string', 'max:100'],
            'competency_field' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama asesor wajib diisi.',
            'is_active.required' => 'Status asesor wajib dipilih.',
        ]);

        $assessor->update($validated);

        return redirect()->route('assessors.index')->with('success', 'Data asesor berhasil diperbarui.');
    }

    // Mengubah status aktif/nonaktif asesor.
    public function toggleStatus(Assessor $assessor): RedirectResponse
    {
        $assessor->update(['is_active' => !$assessor->is_active]);
        $statusText = $assessor->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('assessors.index')->with('success', "Asesor {$assessor->name} berhasil {$statusText}.");
    }

    // Mengekspor daftar asesor beserta saldo tabungannya ke file Excel (.xlsx) berstandar korporat.
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'Data_Asesor_NERAFIN_' . date('Ymd_His') . '.xlsx';
        $assessors = Assessor::with('savings')->orderBy('id')->get();

        $spreadsheet = ExcelExport::createSpreadsheet('Data Master Asesor', 'Data Asesor');
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['NO', 'KODE', 'NAMA ASESOR', 'NO. REGISTRASI', 'BIDANG KOMPETENSI', 'SALDO TABUNGAN', 'STATUS'];
        $nextRow = ExcelExport::writeDocumentHeader($sheet, 'Data Master Asesor', [
            'Total Asesor' => $assessors->count() . ' orang',
            'Dicetak pada' => now()->format('d/m/Y H:i'),
        ], count($headers));

        $rows = [];
        $totalBalance = 0.0;

        foreach ($assessors as $idx => $a) {
            $balance = (float) $a->balance;
            $totalBalance += $balance;

            $rows[] = [
                $idx + 1,
                $a->formatted_code,
                ExcelExport::cleanText($a->name),
                ExcelExport::cleanText($a->no_registration),
                ExcelExport::cleanText($a->competency_field),
                $balance,
                $a->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        ExcelExport::writeTable($sheet, $nextRow + 1, $headers, $rows, [
            'centerCols' => [1, 2, 7],
            'currencyCols' => [6],
            'wrapCols' => [3, 5],
            'summaryRows' => [
                ['', '', '', '', 'TOTAL SALDO TABUNGAN', $totalBalance, ''],
            ],
        ]);

        return ExcelExport::stream($spreadsheet, $fileName);
    }
}
