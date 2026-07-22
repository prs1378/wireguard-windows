<?php

namespace App\Support;

use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Bridges tasks into the project group conversation: every project task gets
 * an anchor message; task comments arrive as replies to that anchor.
 */
class ProjectChat
{
    /** Post the «task created» anchor message. */
    public static function postTaskAnchor(Task $task, User $author, Request $request): void
    {
        $conversation = self::conversationFor($task);
        if ($conversation === null) {
            return;
        }

        $message = $conversation->messages()->create([
            'user_id' => $author->id,
            'type' => 'task',
            'body' => $task->title,
            'task_id' => $task->id,
        ]);

        self::broadcast($message, $request);
    }

    /** Mirror a task comment as a reply to the task's anchor message. */
    public static function postCommentReply(Task $task, User $author, string $body, Request $request): void
    {
        $conversation = self::conversationFor($task);
        if ($conversation === null) {
            return;
        }

        $anchor = $conversation->messages()
            ->where('type', 'task')->where('task_id', $task->id)->first();
        if ($anchor === null) {
            return;
        }

        $message = $conversation->messages()->create([
            'user_id' => $author->id,
            'type' => 'text',
            'body' => $body,
            'reply_to_id' => $anchor->id,
        ]);

        self::broadcast($message, $request);
    }

    private static function conversationFor(Task $task): ?Conversation
    {
        if ($task->project_id === null) {
            return null;
        }

        return Conversation::withoutGlobalScope('workspace')
            ->where('type', 'project')
            ->where('project_id', $task->project_id)
            ->first();
    }

    private static function broadcast($message, Request $request): void
    {
        $message->load(['user', 'replyTo.user']);
        broadcast(new MessageSent($message, MessageResource::make($message)->resolve($request)))->toOthers();
    }
}
