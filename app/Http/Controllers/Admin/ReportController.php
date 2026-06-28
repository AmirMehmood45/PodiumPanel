<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        // Basic Reporting Dashboard
        
        // Income this month vs last month
        $incomeThisMonth = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', Carbon::now()->month)
            ->whereYear('paid_at', Carbon::now()->year)
            ->sum('total');

        $incomeLastMonth = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', Carbon::now()->subMonth()->month)
            ->whereYear('paid_at', Carbon::now()->subMonth()->year)
            ->sum('total');

        // New Clients this month
        $newClientsThisMonth = User::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // Tickets opened this month
        $ticketsThisMonth = Ticket::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // Monthly Income Chart Data (Last 6 Months)
        $monthlyIncome = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $total = Invoice::where('status', 'paid')
                ->whereMonth('paid_at', $month->month)
                ->whereYear('paid_at', $month->year)
                ->sum('total');
            $monthlyIncome[$month->format('M Y')] = $total;
        }

        return view('admin.reports.index', compact(
            'incomeThisMonth', 
            'incomeLastMonth', 
            'newClientsThisMonth', 
            'ticketsThisMonth',
            'monthlyIncome'
        ));
    }
}
