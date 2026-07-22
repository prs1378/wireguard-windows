<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Label;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Global «وظایف» page (spec §8.6) — phase 1 ships the first two tabs.
 */
class TasksPageController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = $request->string('tab', 'mine')->toString();
        $user = $request->user();

        $query = Task::query()
            ->with(['project', 'assignees', 'labels', 'comments.user'])
            ->withCount(['checklistItems', 'comments', 'attachments'])
            ->withCount(['checklistItems as checklist_items_done_count' => fn ($q) => $q->where('is_done', true)]);

        if ($request->filled('label')) {
            $query->whereHas('labels', fn ($q) => $q->whereKey($request->integer('label')));
        }

        if ($request->filled('project')) {
            $query->where('project_id', $request->integer('project'));
        }

        $sort = $request->string('sort', 'default')->toString();
        $order = function ($q) use ($sort) {
            return match ($sort) {
                'weight' => $q->orderByDesc('weight')->orderByDesc('id'),
                'due' => $q->orderByRaw('due_date is null')->orderBy('due_date'),
                default => $q->orderBy('due_date')->orderByDesc('id'),
            };
        };

        $tasks = match ($tab) {
            'calendar' => $query->assignedTo($user)
                ->whereNotNull('due_date')
                ->whereBetween('due_date', [
                    $request->date('from') ?? today()->startOfMonth(),
                    $request->date('to') ?? today()->endOfMonth(),
                ])
                ->orderBy('due_date')->get(),
            'followups' => $order($query->followUpsOf($user))->get(),
            'daily' => $query->completed()
                ->where(fn ($q) => $q->where('creator_id', $user->id)
                    ->orWhereHas('assignees', fn ($qq) => $qq->whereKey($user->id)))
                ->latest('completed_at')->limit(120)->get(),
            default => $order($query->assignedTo($user)->open())->get(),
        };

        $projects = Project::query()
            ->where('is_archived', false)
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->with(['boardColumns' => fn ($q) => $q->orderBy('position')])
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'color' => $p->color,
                'default_column_id' => $p->boardColumns->firstWhere('is_default', true)?->id,
            ]);

        return Inertia::render('tasks/Index', [
            'tab' => $tab,
            'tasks' => TaskResource::collection($tasks),
            'projects' => $projects,
            'labels' => Label::orderBy('title')->get(['id', 'title', 'color']),
            'filters' => [
                'label' => $request->integer('label') ?: null,
                'project' => $request->integer('project') ?: null,
                'sort' => $sort,
            ],
        ]);
    }
}
