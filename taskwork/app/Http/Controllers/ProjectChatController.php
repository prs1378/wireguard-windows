<?php

namespace App\Http\Controllers;

use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * JSON feed for the embedded chat on the «گروه پروژه» tab.
 */
class ProjectChatController extends Controller
{
    public function __invoke(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);
        $user = $request->user();

        $conversation = Conversation::firstOrCreate(
            ['type' => 'project', 'project_id' => $project->id],
            ['workspace_id' => $project->workspace_id, 'name' => $project->name, 'created_by' => $user->id],
        );

        // Everyone in the project participates in its conversation.
        $memberIds = $project->members()->pluck('user_id');
        $existing = $conversation->participants()->pluck('user_id');
        foreach ($memberIds->diff($existing) as $id) {
            $conversation->participants()->create(['user_id' => $id, 'joined_at' => now()]);
        }

        $messages = $conversation->messages()
            ->with(['user', 'replyTo.user'])
            ->latest('id')->limit(50)->get()
            ->reverse()->values();

        // Opening the tab reads the conversation.
        $conversation->participants()->where('user_id', $user->id)
            ->update(['last_read_message_id' => $messages->last()?->id ?? 0]);

        return response()->json([
            'id' => $conversation->id,
            'pinned' => $conversation->pinned_message_id === null
                ? null
                : $conversation->messages()->whereKey($conversation->pinned_message_id)->value('body'),
            'messages' => MessageResource::collection($messages)->resolve($request),
        ]);
    }
}
