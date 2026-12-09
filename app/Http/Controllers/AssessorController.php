<?php

namespace App\Http\Controllers;

use App\Models\Assessor;
use App\Models\AssessorSaving;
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

    // Mengekspor daftar asesor beserta saldo tabungannya ke file CSV.
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'Data_Asesor_LSP_' . date('Ymd_His') . '.csv';

        $assessors = Assessor::with('savings')->orderBy('id')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($assessors) {
            $output = fopen('php://output', 'w');
            // Tulis UTF-8 BOM agar karakter terbaca rapi saat dibuka di Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, ['KODE', 'NAMA ASESOR', 'NO. REGISTRASI', 'BIDANG KOMPETENSI', 'SALDO TABUNGAN', 'STATUS']);

            foreach ($assessors as $a) {
                fputcsv($output, [
                    $a->formatted_code,
                    $a->name,
                    $a->no_registration ?? '-',
                    $a->competency_field ?? '-',
                    number_format($a->balance, 0, ',', '.'),
                    $a->is_active ? 'Aktif' : 'Nonaktif',
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
