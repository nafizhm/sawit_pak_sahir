<?php

namespace App\Http\Controllers;

use App\Models\Estate;
use App\Models\Plot;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activePlots = Plot::where('active', true)->whereHas('estate', fn (Builder $query) => $query->where('active', true));

        return view('admin.dashboard', [
            'estates' => Estate::where('active', true)->count(),
            'plots' => (clone $activePlots)->count(),
            'workers' => Worker::where('active', true)->count(),
            'unassigned' => $activePlots->whereDoesntHave('assignments', fn (Builder $query) => $query->onDate(today()->toDateString()))->count(),
        ]);
    }
}
