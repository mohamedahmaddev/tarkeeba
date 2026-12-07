<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly StatsService $stats) {}

    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => $this->stats->overview(),
            'pendingFormulas' => Formula::query()->where('status', Formula::STATUS_PENDING)->count(),
            'openReports' => Report::query()->where('status', Report::STATUS_OPEN)->count(),
            'hiddenReviews' => Review::query()->where('status', Review::STATUS_HIDDEN)->count(),
            'bannedUsers' => User::query()->whereNotNull('banned_at')->count(),
            'latestUsers' => User::query()->latest()->limit(6)->get(),
            'latestPending' => Formula::query()->where('status', Formula::STATUS_PENDING)->latest()->limit(5)->with('author')->get(),
        ]);
    }
}
