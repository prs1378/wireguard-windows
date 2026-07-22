<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Checklist items and comments living inside the task modal.
 */
class TaskItemsController extends Controller
{
    public function storeChecklistItem(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $validated = $request->validate(['title' => ['required', 'string', 'max:190']]);

        $task->checklistItems()->create([
            'title' => $validated['title'],
            'position' => ((int) $task->checklistItems()->max('position')) + 1,
        ]);

        return back();
    }

    public function updateChecklistItem(Request $request, ChecklistItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->task);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:190'],
            'is_done' => ['sometimes', 'boolean'],
        ]);

        $item->update($validated);

        return back();
    }

    public function destroyChecklistItem(ChecklistItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->task);

        $item->delete();

        return back();
    }

    public function storeComment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'reply_to_id' => ['nullable', 'integer', 'exists:task_comments,id'],
        ]);

        $task->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'reply_to_id' => $validated['reply_to_id'] ?? null,
        ]);

        return back();
    }
}
