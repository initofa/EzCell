<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\TechnicianProfile;
use App\Services\FinanceReportService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(FinanceReportService $report): View
    {
        $profiles = TechnicianProfile::query()->with('user')->get();

        return view('admin.dashboard', [
            'kpis' => $report->kpis(),
            'pendingTechnicians' => $profiles->where('verification_status', VerificationStatus::Pending)->values(),
            'capacity' => $profiles->where('verification_status', VerificationStatus::Approved)->sortByDesc('active_orders_count')->values(),
        ]);
    }
}
