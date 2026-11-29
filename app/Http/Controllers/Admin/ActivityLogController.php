<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->isInternal(), 403);

        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'user_id' => 'nullable|integer|exists:users,id',
            'action' => 'nullable|string|max:80',
            'account_type' => 'nullable|in:internal,external',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ]);

        $logs = ActivityLog::query()
            ->with('user')
            ->when($filters['q'] ?? null, fn ($query, string $term) => $query->where(fn ($group) => $group
                ->where('actor_name', 'like', '%'.$term.'%')
                ->orWhere('subject_label', 'like', '%'.$term.'%')
                ->orWhere('description', 'like', '%'.$term.'%')))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['account_type'] ?? null, fn ($query, $type) => $query->where('account_type', $type))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'actions' => ActivityLogger::actionOptions(),
            'actionLabels' => collect(ActivityLogger::actionOptions())->pluck('label', 'value')->all(),
        ]);
    }

    public function show(ActivityLog $activity_log): JsonResponse
    {
        abort_unless(auth()->user()->isInternal(), 403);

        return response()->json([
            'id' => $activity_log->id,
            'created_at' => $activity_log->created_at?->format('d M Y H:i:s'),
            'actor_name' => $activity_log->actor_name,
            'actor_role' => $activity_log->actor_role,
            'account_type' => $activity_log->account_type,
            'action' => $this->activity->titleFor($activity_log->action),
            'description' => $activity_log->description,
            'subject_label' => $activity_log->subject_label ?: '-',
            'ip_address' => $activity_log->ip_address ?: '-',
            'user_agent' => $activity_log->user_agent ?: '-',
            'changed_fields' => $activity_log->changed_fields ?: [],
            'old_values' => $activity_log->old_values ?: [],
            'new_values' => $activity_log->new_values ?: [],
        ]);
    }
}
