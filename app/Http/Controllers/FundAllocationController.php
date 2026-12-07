<?php

namespace App\Http\Controllers;

use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FundAllocationController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', 2026);

        $allocations = FundAllocation::where('year', $year)->orderBy('id')->get();

        $openingBalance = OpeningBalance::where('year', $year)->first();
        if (!$openingBalance) {
            $openingBalance = new OpeningBalance([
                'year' => $year,
                'date' => "{$year}-01-01",
                'amount' => 0,
                'description' => "Saldo awal tahun buku {$year}.",
            ]);
        }

        return view('fund_allocations.index', compact('allocations', 'openingBalance', 'year'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama alokasi dana wajib diisi.',
            'budget_amount.required' => 'Jumlah anggaran wajib diisi.',
            'budget_amount.min' => 'Jumlah anggaran tidak boleh bernilai negatif.',
        ]);

        $nextNum = FundAllocation::where('year', $validated['year'])->count() + 1;
        $validated['code'] = sprintf('AL-%d-%03d', $validated['year'], $nextNum);

        FundAllocation::create($validated);

        return redirect()->route('fund-allocations.index', ['year' => $validated['year']])
            ->with('success', 'Alokasi dana berhasil ditambahkan.');
    }

    public function update(Request $request, FundAllocation $fundAllocation): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama alokasi dana wajib diisi.',
            'budget_amount.required' => 'Jumlah anggaran wajib diisi.',
        ]);

        $fundAllocation->update($validated);

        return redirect()->route('fund-allocations.index', ['year' => $fundAllocation->year])
            ->with('success', 'Alokasi dana berhasil diperbarui.');
    }

    public function updateOpeningBalance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ], [
            'date.required' => 'Tanggal saldo awal wajib diisi.',
            'amount.required' => 'Jumlah saldo awal wajib diisi.',
            'amount.min' => 'Jumlah saldo awal tidak boleh negatif.',
        ]);

        if ((int) substr((string) $validated['date'], 0, 4) !== (int) $validated['year']) {
            return back()->withErrors([
                'date' => 'Tanggal saldo awal harus berada dalam tahun buku yang dipilih.',
            ])->withInput();
        }

        OpeningBalance::updateOrCreate(
            ['year' => $validated['year']],
            [
                'date' => $validated['date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
            ]
        );

        return redirect()->route('fund-allocations.index', ['year' => $validated['year']])
            ->with('success', 'Saldo awal tahun buku berhasil disimpan.');
    }
}
