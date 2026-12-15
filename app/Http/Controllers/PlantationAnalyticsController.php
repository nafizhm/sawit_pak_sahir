<?php

namespace App\Http\Controllers;

use App\Models\HarvestSale;
use App\Models\Worker;
use App\Models\WorkerShareSlip;
use App\PlantationAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlantationAnalyticsController extends Controller
{
    public function index(Request $request, PlantationAnalytics $analytics): View
    {
        Gate::authorize('menu-access', ['plantation_analytics', 'read']);
        $filters = $request->validate(['month' => 'nullable|date_format:Y-m', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'worker_id' => 'nullable|integer|exists:workers,id']);
        $month = $filters['month'] ?? today()->format('Y-m');
        $monthStart = Carbon::parse($month.'-01');
        $custom = ! empty($filters['from']) || ! empty($filters['to']);
        $from = $filters['from'] ?? $monthStart->toDateString();
        $to = $filters['to'] ?? $monthStart->copy()->endOfMonth()->toDateString();
        if ($to < $from || Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 366) {
            throw ValidationException::withMessages(['to' => 'Gunakan rentang tanggal berurutan, maksimal 366 hari.']);
        }
        $workers = Worker::query();
        $user = $request->user();
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $workers->whereKey($user->worker_id ?? 0);
        } elseif (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $workers->where(fn ($query) => $query->whereHas('assignments', fn ($query) => $query->where('supervisor_id', $user->supervisor_id ?? 0))
                ->orWhereIn('id', WorkerShareSlip::visibleTo($user)->select('worker_id')));
        }
        $workers = $workers->orderBy('name')->get(['id', 'name']);
        $workerId = isset($filters['worker_id']) ? (int) $filters['worker_id'] : null;
        if ($user->user_type === 'pekerja' && ! $user->is_super_admin) {
            $workerId ??= $user->worker_id;
        }
        abort_if($workerId !== null && ! $workers->contains('id', $workerId), 404);
        if ($custom) {
            $previousTo = Carbon::parse($from)->subDay();
            $previousFrom = $previousTo->copy()->subDays((int) Carbon::parse($from)->diffInDays(Carbon::parse($to)));
        } else {
            $previousFrom = $monthStart->copy()->subMonth();
            $previousTo = $previousFrom->copy()->endOfMonth();
        }
        $current = $analytics->summarize($user, $from, $to, $workerId);
        $previous = $analytics->summarize($user, $previousFrom->toDateString(), $previousTo->toDateString(), $workerId);
        $legacyCount = HarvestSale::visibleTo($user)->where('calculation_version', 'legacy_monthly')->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)
            ->when($workerId, fn ($query) => $query->whereHas('harvest', fn ($query) => $query->where('worker_id', $workerId)))->count();

        return view('admin.plantation-analytics', compact('current', 'previous', 'workers', 'workerId', 'from', 'to', 'month', 'previousFrom', 'previousTo', 'legacyCount'));
    }
}
