<?php

namespace App\Http\Controllers;

use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\MoveTask;
use App\Events\ProjectActivity;
use App\Events\TaskMoved;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Resources\TaskDetailResource;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Notifications\TaskAssigned;
use App\Support\ProjectChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (($data['project_id'] ?? null) !== null) {
            $project = Project::findOrFail($data['project_id']);
            Gate::authorize('view', $project);

            // Fall back to the default column when none picked.
            $data['board_column_id'] ??= $project->boardColumns()->where('is_default', true)->value('id');
        } else {
            $data['board_column_id'] = null;
        }

        $task = DB::transaction(function () use ($data, $user, $request) {
            $task = Task::create([
                'workspace_id' => app('workspace')->id,
                'project_id' => $data['project_id'] ?? null,
                'board_column_id' => $data['board_column_id'],
                'creator_id' => $user->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'weight' => $data['weight'] ?? 1,
                'priority' => $data['priority'] ?? 'normal',
                'start_date' => $data['start_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'reminder_at' => $data['reminder_at'] ?? null,
            ]);

            // «مسؤول انجام: خودم» — creator is the default assignee.
            $assignees = collect($data['assignee_ids'] ?? [])->unique()->values();
            $task->assignees()->sync($assignees->isEmpty() ? [$user->id] : $assignees->all());

            foreach ($task->assignees()->whereKeyNot($user->id)->get() as $assignee) {
                $assignee->notify(new TaskAssigned($task, $user->name));
            }
            $task->completers()->sync(collect($data['completer_ids'] ?? [])->unique()->all());
            $task->labels()->sync(collect($data['label_ids'] ?? [])->unique()->all());

            foreach (array_values($data['checklist'] ?? []) as $position => $title) {
                $task->checklistItems()->create(['title' => $title, 'position' => $position]);
            }

            foreach ($request->file('attachments', []) as $file) {
                $task->attachments()->create([
                    'uploader_id' => $user->id,
                    'disk' => 'public',
                    'path' => $file->store('attachments', 'public'),
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize() ?: 0,
                ]);
            }

            return $task;
        });

        ProjectActivity::ping($task->project_id, 'task-created');
        ProjectChat::postTaskAnchor($task, $user, $request);

        return back()->with('status', 'task-created');
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        $task->load(['project', 'assignees', 'completers', 'creator', 'completedBy',
            'checklistItems', 'comments.user', 'attachments', 'labels'])
            ->loadCount(['checklistItems', 'comments', 'attachments'])
            ->loadCount(['checklistItems as checklist_items_done_count' => fn ($q) => $q->where('is_done', true)]);

        // Record the visit for the «بازدیدکنندگان وظیفه» popover.
        $task->views()->create(['user_id' => $request->user()->id, 'viewed_at' => now()]);

        return response()->json(TaskDetailResource::make($task));
    }

    public function update(StoreTaskRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validated();

        DB::transaction(function () use ($task, $data) {
            $task->update(collect($data)->only([
                'title', 'description', 'weight', 'priority',
                'start_date', 'due_date', 'reminder_at',
            ])->all());

            if (array_key_exists('assignee_ids', $data)) {
                $assignees = collect($data['assignee_ids'])->unique()->values();
                if ($assignees->isNotEmpty()) {
                    $task->assignees()->sync($assignees->all());
                }
            }

            if (array_key_exists('completer_ids', $data)) {
                $task->completers()->sync(collect($data['completer_ids'])->unique()->all());
            }

            if (array_key_exists('label_ids', $data)) {
                $task->labels()->sync(collect($data['label_ids'])->unique()->all());
            }
        });

        ProjectActivity::ping($task->project_id, 'task-updated');

        return back();
    }

    public function complete(Request $request, Task $task, CompleteTask $action): RedirectResponse
    {
        Gate::authorize('view', $task);

        $action->handle($task, $request->user());

        ProjectActivity::ping($task->project_id, 'task-completed');

        return back()->with('success', 'وظیفه «'.$task->title.'» انجام شد ✓');
    }

    public function reopen(Request $request, Task $task, CompleteTask $action): RedirectResponse
    {
        Gate::authorize('view', $task);

        $action->reopen($task, $request->user());

        ProjectActivity::ping($task->project_id, 'task-reopened');

        return back()->with('info', 'وظیفه دوباره باز شد.');
    }

    public function move(Request $request, Task $task, MoveTask $action): RedirectResponse
    {
        Gate::authorize('contribute', $task);

        $validated = $request->validate([
            'board_column_id' => ['required', 'integer', 'exists:board_columns,id'],
            'position' => ['required', 'integer', 'min:0'],
        ]);

        $column = BoardColumn::findOrFail($validated['board_column_id']);
        abort_unless($column->project_id === $task->project_id, 422);

        $fromColumnId = $task->board_column_id;
        $action->handle($task, $column->id, $validated['position']);

        broadcast(new TaskMoved(
            $task->project_id,
            $task->id,
            $fromColumnId,
            $column->id,
            $validated['position'],
        ))->toOthers();

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $projectId = $task->project_id;
        $task->delete();
        ProjectActivity::ping($projectId, 'task-deleted');

        return back()->with('success', 'وظیفه حذف شد.');
    }
}
