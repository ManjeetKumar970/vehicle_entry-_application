<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('users.view'), 403);

        $actor = $request->user();
        $search = trim((string) $request->input('search'));
        $logName = trim((string) $request->input('log_name'));
        $event = trim((string) $request->input('event'));
        $causerId = $request->input('causer_id');
        $dateFrom = $request->input('date_from');
        $timeFrom = $request->input('time_from');
        $dateTo = $request->input('date_to');
        $timeTo = $request->input('time_to');

        $fromAt = $dateFrom ? "{$dateFrom} ".($timeFrom ?: '00:00').':00' : null;
        $toAt = $dateTo ? "{$dateTo} ".($timeTo ?: '23:59').':59' : null;

        $activities = Activity::query()
            ->with('causer')
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('company_id', $actor->company_id))
            ->when($actor->isSuperAdmin() && TenantContext::id() !== null, fn ($q) => $q->where(fn ($sub) => $sub->where('company_id', TenantContext::id())->orWhereNull('company_id')))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($logName !== '', fn ($q) => $q->where('log_name', $logName))
            ->when($event !== '', fn ($q) => $q->where('event', $event))
            ->when($causerId, fn ($q) => $q->where('causer_id', $causerId)->where('causer_type', User::class))
            ->when($fromAt, fn ($q) => $q->where('created_at', '>=', $fromAt))
            ->when($toAt, fn ($q) => $q->where('created_at', '<=', $toAt))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('company_id', $actor->company_id))
            ->orderBy('name')
            ->get(['id', 'name', 'username']);
        $logNames = Activity::query()->distinct()->pluck('log_name')->filter()->sort()->values();
        $events = Activity::query()->distinct()->pluck('event')->filter()->sort()->values();

        return view('admin.audit-logs.index', compact(
            'activities',
            'users',
            'logNames',
            'events',
            'search',
            'logName',
            'event',
            'causerId',
            'dateFrom',
            'timeFrom',
            'dateTo',
            'timeTo'
        ));
    }
}
