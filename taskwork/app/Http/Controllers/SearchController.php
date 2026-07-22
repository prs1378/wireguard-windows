<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Simple LIKE-based global search (spec phase 5).
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['tasks' => [], 'projects' => [], 'messages' => []]);
        }

        $user = $request->user();
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';

        $tasks = Task::query()
            ->where('title', 'like', $like)
            ->where(fn ($query) => $query
                ->where('creator_id', $user->id)
                ->orWhereHas('assignees', fn ($qq) => $qq->whereKey($user->id))
                ->orWhereHas('project.members', fn ($qq) => $qq->where('user_id', $user->id)))
            ->limit(5)
            ->get(['id', 'title', 'project_id'])
            ->map(fn ($t) => ['id' => $t->id, 'title' => $t->title]);

        $projects = Project::query()
            ->where('name', 'like', $like)
            ->whereHas('members', fn ($qq) => $qq->where('user_id', $user->id))
            ->limit(5)
            ->get(['id', 'name', 'color'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'color' => $p->color]);

        $conversationIds = Conversation::query()
            ->whereHas('participants', fn ($qq) => $qq->where('user_id', $user->id))
            ->pluck('id');

        $messages = Message::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where('body', 'like', $like)
            ->latest('id')
            ->limit(5)
            ->get(['id', 'conversation_id', 'body'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'conversation_id' => $m->conversation_id,
                'body' => str($m->body)->limit(60)->toString(),
            ]);

        return response()->json(compact('tasks', 'projects', 'messages'));
    }
}
