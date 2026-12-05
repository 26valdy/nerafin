<?php

namespace App\Http\Controllers;

use App\Models\FundAllocation;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $currentDate = now();
        $year = $currentDate->year;
        $currentMonth = $currentDate->month;
        $monthName = $currentDate->copy()->locale('id')->translatedFormat('F');
        $today = $currentDate->toDateString();

        // Opening Balance
        $openingBalance = OpeningBalance::where('year', $year)->first();
        $initialAmount = $openingBalance ? (float) $openingBalance->amount : 0.0;

        // Approved Transactions totals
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

        // Current month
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

        // Pending Transactions
        $pendingQuery = Transaction::where('status', 'pending');
        $pendingCount = $pendingQuery->count();
        $pendingTotalAmount = (float) $pendingQuery->sum('amount');

        // Recent transactions (last 5)
        $recentTransactions = Transaction::with(['category', 'fundAllocation', 'assessor'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Fund Allocations for the current year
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

    public function ketuaIndex(Request $request): View
    {
        $currentDate = now();
        $year = $currentDate->year;
        $today = $currentDate->toDateString();
        $monthName = $currentDate->copy()->locale('id')->translatedFormat('F');

        // Opening Balance
        $openingBalance = OpeningBalance::where('year', $year)->first();
        $initialAmount = $openingBalance ? (float) $openingBalance->amount : 0.0;

        // YTD Approved totals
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

        $currentBalance = $initialAmount + $ytdIncome - $ytdExpense;

        // Pending
        $pendingQuery = Transaction::where('status', 'pending');
        $pendingCount = $pendingQuery->count();
        $pendingTotalAmount = (float) $pendingQuery->sum('amount');

        // Recent Pending Transactions for Approval
        $pendingTransactions = Transaction::with(['category', 'fundAllocation', 'creator', 'assessor', 'assessorSaving'])
            ->where('status', 'pending')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Expense ratio: Expense / Income * 100
        $expenseRatio = $ytdIncome > 0 ? round(($ytdExpense / $ytdIncome) * 100, 1) : 0;

        // Recent decisions (Approved / Rejected)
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
            'monthName'
        ));
    }
}
