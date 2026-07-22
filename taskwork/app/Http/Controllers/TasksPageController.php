<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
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
            ->with(['project', 'assignees', 'comments.user'])
            ->withCount(['checklistItems', 'comments', 'attachments'])
            ->withCount(['checklistItems as checklist_items_done_count' => fn ($q) => $q->where('is_done', true)]);

        $tasks = match ($tab) {
            'followups' => $query->followUpsOf($user)
                ->orderBy('due_date')->orderByDesc('id')->get(),
            default => $query->assignedTo($user)->open()
                ->orderBy('due_date')->orderByDesc('id')->get(),
        };

        return Inertia::render('tasks/Index', [
            'tab' => $tab,
            'tasks' => TaskResource::collection($tasks),
        ]);
    }
}
