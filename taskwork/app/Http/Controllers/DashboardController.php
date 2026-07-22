<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $withMeta = fn ($q) => $q
            ->with(['project', 'assignees', 'labels', 'comments.user'])
            ->withCount(['checklistItems', 'comments', 'attachments'])
            ->withCount(['checklistItems as checklist_items_done_count' => fn ($qq) => $qq->where('is_done', true)]);

        // Spec §6 dashboard counters for the current user.
        $today = Task::assignedTo($user)->open()
            ->where(fn ($q) => $q
                ->whereDate('due_date', today())
                ->orWhereDate('reminder_at', today()))
            ->count();

        $delayed = Task::assignedTo($user)->delayed()->count();
        $followups = Task::followUpsOf($user)->count();

        return Inertia::render('Dashboard', [
            'counters' => [
                'today' => $today,
                'delayed' => $delayed,
                'followups' => $followups,
            ],
            'myTasks' => TaskResource::collection(
                $withMeta(Task::assignedTo($user)->open())
                    ->orderByRaw('due_date is null')
                    ->orderBy('due_date')
                    ->limit(8)
                    ->get()
            ),
            'myTasksTotal' => Task::assignedTo($user)->open()->count(),
            'followupTasks' => TaskResource::collection(
                $withMeta(Task::followUpsOf($user))
                    ->orderByRaw('due_date is null')
                    ->orderBy('due_date')
                    ->limit(8)
                    ->get()
            ),
        ]);
    }
}
