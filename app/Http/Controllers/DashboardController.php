<?php

namespace App\Http\Controllers;

use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Controller dashboard untuk menyajikan ringkasan saldo, arus kas, dan status transaksi bagi Bendahara & Ketua.
class DashboardController extends Controller
{
    // Dashboard Bendahara: saldo kas berjalan, rekap bulan ini, transaksi pending, dan serapan pos dana.
    public function index(Request $request): View
    {
        $currentDate = now();
        $year = $currentDate->year;
        $currentMonth = $currentDate->month;
        $monthName = $currentDate->copy()->locale('id')->translatedFormat('F');
        $today = $currentDate->toDateString();

        // Ambil saldo awal tahun berjalan
        $openingBalance = OpeningBalance::where('year', $year)->first();
        $initialAmount = $openingBalance ? (float) $openingBalance->amount : 0.0;

        // Hitung total penerimaan & pengeluaran yang sudah disetujui hingga hari ini
        $totalApprovedIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $totalApprovedExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $currentBalance = $initialAmount + $totalApprovedIncome - $totalApprovedExpense;

        // Rekap penerimaan & pengeluaran khusus bulan berjalan
        $monthIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $currentMonth)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $monthExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $currentMonth)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        // Ringkasan transaksi yang masih menunggu persetujuan Ketua
        $pendingQuery = Transaction::where('status', 'pending');
        $pendingCount = $pendingQuery->count();
        $pendingTotalAmount = (float) $pendingQuery->sum('amount');

        // 5 transaksi terbaru untuk tabel aktivitas terkini
        $recentTransactions = Transaction::with(['category', 'fundAllocation', 'assessor'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Daftar pos alokasi dana pada tahun berjalan
        $allocations = FundAllocation::where('year', $year)->get();

        return view('dashboard.bendahara', compact(
            'currentBalance',
            'monthIncome',
            'monthExpense',
            'pendingCount',
            'pendingTotalAmount',
            'recentTransactions',
            'allocations',
            'year',
            'monthName'
        ));
    }

    // Dashboard Ketua: ringkasan Year-to-Date (YTD), rasio pengeluaran, antrean approval, dan keputusan terbaru.
    public function ketuaIndex(Request $request): View
    {
        $currentDate = now();
        $year = $currentDate->year;
        $today = $currentDate->toDateString();
        // Menentukan bulan berjalan untuk menghitung penerimaan dan pengeluaran bulanan.
        $currentMonth = $currentDate->month;
        $monthName = $currentDate->copy()->locale('id')->translatedFormat('F');

        // Saldo awal tahun berjalan
        $openingBalance = OpeningBalance::where('year', $year)->first();
        $initialAmount = $openingBalance ? (float) $openingBalance->amount : 0.0;

        // Total penerimaan & pengeluaran disetujui sepanjang tahun berjalan (YTD)
        $ytdIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $ytdExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        // Menghitung penerimaan dan pengeluaran yang sudah disetujui pada bulan berjalan.
        $monthIncome = (float) Transaction::where('status', 'approved')
            ->where('type', 'Penerimaan')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $currentMonth)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $monthExpense = (float) Transaction::where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $currentMonth)
            ->whereDate('transaction_date', '<=', $today)
            ->sum('amount');

        $currentBalance = $initialAmount + $ytdIncome - $ytdExpense;

        // Antrean transaksi pending
        $pendingQuery = Transaction::where('status', 'pending');
        $pendingCount = $pendingQuery->count();
        $pendingTotalAmount = (float) $pendingQuery->sum('amount');

        // 5 transaksi pending terbaru yang perlu ditinjau Ketua
        $pendingTransactions = Transaction::with(['category', 'fundAllocation', 'creator', 'assessor', 'assessorSaving'])
            ->where('status', 'pending')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Rasio pengeluaran terhadap penerimaan (%)
        $expenseRatio = $ytdIncome > 0 ? round(($ytdExpense / $ytdIncome) * 100, 1) : 0;

        // 4 keputusan persetujuan/penolakan terakhir
        $recentDecisions = Transaction::with(['category'])
            ->whereIn('status', ['approved', 'rejected'])
            ->orderByDesc('approved_at')
            ->orderByDesc('updated_at')
            ->take(4)
            ->get();

        return view('dashboard.ketua', compact(
            'currentBalance',
            'ytdIncome',
            'ytdExpense',
            'pendingCount',
            'pendingTotalAmount',
            'pendingTransactions',
            'expenseRatio',
            'recentDecisions',
            'year',
            'monthName',
            // Mengirim total transaksi bulanan ke tampilan dashboard Ketua.
            'monthIncome',
            'monthExpense',
        ));
    }
}
