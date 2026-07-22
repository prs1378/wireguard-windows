<?php

namespace App\Http\Controllers;

use App\Models\BoardColumn;
use App\Models\Conversation;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * «+ وظیفه» inside chat: converts a message into a task with a two-way link.
 */
class MessageTaskController extends Controller
{
    public function store(Request $request, Conversation $conversation, int $message): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $conversation->participants()->where('user_id', $user->id)->exists(),
            403
        );

        $msg = $conversation->messages()->findOrFail($message);
        abort_if($msg->task_id !== null, 422);
        abort_if(blank($msg->body), 422);

        DB::transaction(function () use ($conversation, $msg, $user) {
            $projectId = $conversation->project_id;
            $columnId = $projectId === null
                ? null
                : BoardColumn::where('project_id', $projectId)->where('is_default', true)->value('id');

            $task = Task::create([
                'workspace_id' => $conversation->workspace_id,
                'project_id' => $projectId,
                'board_column_id' => $columnId,
                'creator_id' => $user->id,
                'title' => str($msg->body)->limit(180)->toString(),
            ]);

            $task->assignees()->sync([$msg->user_id ?? $user->id]);
            $msg->update(['task_id' => $task->id, 'type' => 'task']);
        });

        return back();
    }
}
