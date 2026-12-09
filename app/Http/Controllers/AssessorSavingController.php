<?php

namespace App\Http\Controllers;

use App\Models\Assessor;
use App\Models\AssessorSaving;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Controller pengelolaan tabungan asesor per tahun buku (setoran, pemakaian, dan ekspor).
class AssessorSavingController extends Controller
{
    // Menampilkan rekap tabungan asesor per tahun beserta opsi tahun dan ringkasan saldo.
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);
        $search = $request->input('search');
        $yearOptions = AssessorSaving::query()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($savingYear) => (int) $savingYear)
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
            'allActiveAssessors'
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

    // Mengekspor rekap tabungan asesor tahun terpilih ke file CSV.
    public function export(Request $request): StreamedResponse
    {
        $year = (int) $request->input('year', now()->year);
        $fileName = "Rekap_Tabungan_Asesor_{$year}_" . date('Ymd_His') . '.csv';

        $assessors = Assessor::with(['savings' => function ($q) use ($year) {
            $q->where('year', $year);
        }])->orderBy('id')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($assessors, $year) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, ['ASESOR', 'TAHUN', 'TABUNGAN', 'PENGGUNAAN', 'SALDO AKHIR', 'STATUS']);

            foreach ($assessors as $a) {
                $saving = $a->savings->first();
                $saved = $saving ? (float) $saving->saved_amount : 0;
                $used = $saving ? (float) $saving->used_amount : 0;
                $balance = max(0, $saved - $used);

                fputcsv($output, [
                    $a->name,
                    $year,
                    number_format($saved, 0, ',', '.'),
                    number_format($used, 0, ',', '.'),
                    number_format($balance, 0, ',', '.'),
                    $a->is_active ? 'Aktif' : 'Nonaktif',
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
