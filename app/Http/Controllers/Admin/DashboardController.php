<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\TrainingModule;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'users' => User::count(),
            'modules' => TrainingModule::count(),
            'payments' => Payment::where('status', 'success')->count(),
            'revenue' => Payment::where('status', 'success')->sum('amount'),
            'enrollments' => Enrollment::count(),
            'certificates' => \App\Models\Certificate::count(),
        ];

        $recentUsers = User::latest()->take(5)->get();
        $recentLogs = ActivityLog::with('user')->latest()->take(8)->get();

        $monthlyRevenue = Payment::where('status', 'success')
            ->where('created_at', '>=', now()->subMonths(6))
            ->get()
            ->groupBy(fn ($p) => $p->created_at->format('Y-m'))
            ->map(fn ($group) => $group->sum('amount'));

        $usersByRole = User::selectRaw('role, COUNT(*) as count')->groupBy('role')->pluck('count', 'role');

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentLogs', 'monthlyRevenue', 'usersByRole'));
    }
}
