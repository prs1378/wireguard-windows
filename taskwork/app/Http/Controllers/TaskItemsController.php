<?php

namespace App\Http\Controllers;

use App\Events\ProjectActivity;
use App\Models\ChecklistItem;
use App\Models\Task;
use App\Support\ProjectChat;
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
        Gate::authorize('contribute', $task);

        $validated = $request->validate(['title' => ['required', 'string', 'max:190']]);

        $task->checklistItems()->create([
            'title' => $validated['title'],
            'position' => ((int) $task->checklistItems()->max('position')) + 1,
        ]);

        ProjectActivity::ping($task->project_id, 'checklist-changed');

        return back();
    }

    public function updateChecklistItem(Request $request, ChecklistItem $item): RedirectResponse
    {
        Gate::authorize('contribute', $item->task);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:190'],
            'is_done' => ['sometimes', 'boolean'],
        ]);

        $item->update($validated);

        ProjectActivity::ping($item->task?->project_id, 'checklist-changed');

        return back();
    }

    public function destroyChecklistItem(ChecklistItem $item): RedirectResponse
    {
        Gate::authorize('contribute', $item->task);

        $projectId = $item->task?->project_id;
        $item->delete();

        ProjectActivity::ping($projectId, 'checklist-changed');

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

        // Mirror the comment into the project group chat as a reply to the
        // task's anchor message (spec: comments show up in the conversation).
        ProjectChat::postCommentReply($task, $request->user(), $validated['body'], $request);

        ProjectActivity::ping($task->project_id, 'task-commented');

        return back();
    }
}
