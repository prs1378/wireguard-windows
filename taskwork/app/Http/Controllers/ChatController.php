<?php

namespace App\Http\Controllers;

use App\Events\MessageRead;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\PollVote;
use App\Models\User;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $jobTitles = app('workspace')->members()->pluck('job_title', 'user_id');

        $conversations = Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['participants.user'])
            ->withMax('messages as last_message_id', 'id')
            ->get()
            ->map(function (Conversation $c) use ($user, $jobTitles) {
                $me = $c->participants->firstWhere('user_id', $user->id);
                $last = $c->messages()->with('user')->latest('id')->first();
                $other = $c->type === 'direct'
                    ? $c->participants->firstWhere('user_id', '!=', $user->id)?->user
                    : null;

                return [
                    'id' => $c->id,
                    'type' => $c->type,
                    'project_id' => $c->project_id,
                    'title' => $c->type === 'direct' ? ($other?->name ?? '—') : $c->name,
                    'initials' => $c->type === 'direct'
                        ? ($other?->initials() ?? '')
                        : mb_substr($c->name ?? '', 0, 2),
                    'color' => $c->type === 'direct' ? $other?->avatar_color : ($c->color ?? '#2b90d9'),
                    'avatar_url' => $c->type === 'direct' ? $other?->avatarUrl() : null,
                    'subtitle' => $c->type === 'direct'
                        ? $jobTitles[$other?->id] ?? null
                        : str($last?->body ?? '')->limit(35)->toString(),
                    'participants_count' => $c->participants->count(),
                    'last_message_at' => $last?->created_at?->toIso8601String(),
                    'last_message_time' => $last === null ? null : Jalali::time($last->created_at),
                    'unread' => $c->messages()
                        ->where('id', '>', $me?->last_read_message_id ?? 0)
                        ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
                        ->count(),
                ];
            })
            ->sortByDesc('last_message_at')
            ->values();

        $active = null;
        $messages = [];

        // «گروه پروژه» deep-link: /chat?project={id} opens the project conversation.
        $activeId = $request->integer('c');
        if ($activeId === 0 && $request->filled('project')) {
            $activeId = (int) Conversation::query()
                ->where('type', 'project')
                ->where('project_id', $request->integer('project'))
                ->value('id');
        }

        if ($activeId > 0) {
            $conversation = Conversation::query()
                ->whereKey($activeId)
                ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
                ->with('participants.user')
                ->first();

            if ($conversation !== null) {
                $items = $conversation->messages()
                    ->with(['user', 'replyTo.user'])
                    ->latest('id')
                    ->limit(60)
                    ->get()
                    ->reverse()
                    ->values();

                $messages = MessageResource::collection($items)->resolve($request);

                $this->markRead($conversation, $user);

                $other = $conversation->type === 'direct'
                    ? $conversation->participants->firstWhere('user_id', '!=', $user->id)?->user
                    : null;

                $active = [
                    'id' => $conversation->id,
                    'type' => $conversation->type,
                    'project_id' => $conversation->project_id,
                    'title' => $conversation->type === 'direct' ? ($other?->name ?? '—') : $conversation->name,
                    'initials' => $conversation->type === 'direct'
                        ? ($other?->initials() ?? '')
                        : mb_substr($conversation->name ?? '', 0, 2),
                    'color' => $conversation->type === 'direct'
                        ? $other?->avatar_color
                        : ($conversation->color ?? '#2b90d9'),
                    'avatar_url' => $conversation->type === 'direct' ? $other?->avatarUrl() : null,
                    'participants_count' => $conversation->participants->count(),
                    'other_user_id' => $other?->id,
                    'project_id' => $conversation->project_id,
                    'created_by' => $conversation->created_by,
                    'participants' => $conversation->participants
                        ->filter(fn ($p) => $p->user !== null)
                        ->map(fn ($p) => [
                            'id' => $p->user->id,
                            'name' => $p->user->name,
                            'initials' => $p->user->initials(),
                            'avatar_url' => $p->user->avatarUrl(),
                            'avatar_color' => $p->user->avatar_color,
                        ])->values(),
                    'pinned' => $conversation->pinned_message_id === null
                        ? null
                        : $conversation->messages()->whereKey($conversation->pinned_message_id)->value('body'),
                    'reads' => $conversation->participants
                        ->map(fn ($p) => ['user_id' => $p->user_id, 'last_read_message_id' => $p->last_read_message_id])
                        ->values(),
                ];
            }
        }

        return Inertia::render('chat/Index', [
            'conversations' => $conversations,
            'active' => $active,
            'messages' => $messages,
        ]);
    }

    /**
     * Open (or create) the direct conversation with a coworker.
     */
    public function openDirect(Request $request): RedirectResponse
    {
        $validated = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $user = $request->user();
        $otherId = (int) $validated['user_id'];

        abort_if($otherId === $user->id, 422);
        abort_unless(
            app('workspace')->members()->where('user_id', $otherId)->exists(),
            403
        );

        $key = collect([$user->id, $otherId])->sort()->implode(':');

        $conversation = Conversation::firstWhere('direct_key', $key);

        if ($conversation === null) {
            $conversation = DB::transaction(function () use ($user, $otherId, $key) {
                $conversation = Conversation::create([
                    'workspace_id' => app('workspace')->id,
                    'type' => 'direct',
                    'direct_key' => $key,
                    'created_by' => $user->id,
                ]);

                foreach ([$user->id, $otherId] as $participantId) {
                    $conversation->participants()->create([
                        'user_id' => $participantId,
                        'role' => 'member',
                        'joined_at' => now(),
                    ]);
                }

                return $conversation;
            });
        }

        return to_route('chat.index', ['c' => $conversation->id]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $user = $request->user();

        $conversation = DB::transaction(function () use ($validated, $user) {
            $conversation = Conversation::create([
                'workspace_id' => app('workspace')->id,
                'type' => 'group',
                'name' => $validated['name'],
                'color' => '#7c3aed',
                'created_by' => $user->id,
            ]);

            $ids = collect($validated['member_ids'])
                ->filter(fn ($id) => app('workspace')->members()->where('user_id', $id)->exists())
                ->push($user->id)
                ->unique();

            foreach ($ids as $participantId) {
                $conversation->participants()->create([
                    'user_id' => $participantId,
                    'role' => $participantId === $user->id ? 'owner' : 'member',
                    'joined_at' => now(),
                ]);
            }

            return $conversation;
        });

        return to_route('chat.index', ['c' => $conversation->id]);
    }

    /** Group manager = creator or workspace owner/admin. */
    private function canManageGroup(Conversation $conversation, User $user): bool
    {
        return $conversation->created_by === $user->id
            || Gate::allows('manage', app('workspace'));
    }

    public function updateGroup(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->type === 'group', 404);
        abort_unless($this->canManageGroup($conversation, $request->user()), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $conversation->update($validated);

        return back()->with('success', 'گروه به‌روزرسانی شد.');
    }

    public function addParticipants(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->type === 'group', 404);
        abort_unless($this->canManageGroup($conversation, $request->user()), 403);

        $validated = $request->validate([
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer'],
        ]);

        $workspaceMemberIds = app('workspace')->members()->pluck('user_id');
        $existing = $conversation->participants()->pluck('user_id');

        foreach (collect($validated['member_ids'])->intersect($workspaceMemberIds)->diff($existing) as $id) {
            $conversation->participants()->create(['user_id' => $id, 'joined_at' => now()]);
        }

        return back()->with('success', 'اعضای جدید به گروه اضافه شدند.');
    }

    public function removeParticipant(Request $request, Conversation $conversation, int $user): RedirectResponse
    {
        abort_unless($conversation->type === 'group', 404);

        $isSelf = $user === $request->user()->id;
        abort_unless($isSelf || $this->canManageGroup($conversation, $request->user()), 403);
        abort_if($user === $conversation->created_by && ! $isSelf, 403);

        $conversation->participants()->where('user_id', $user)->delete();

        return $isSelf
            ? to_route('chat.index')->with('info', 'از گروه خارج شدید.')
            : back()->with('success', 'عضو از گروه حذف شد.');
    }

    public function destroyGroup(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->type === 'group', 404);
        abort_unless($this->canManageGroup($conversation, $request->user()), 403);

        DB::transaction(function () use ($conversation) {
            $conversation->update(['pinned_message_id' => null]);
            PollVote::whereIn('message_id', $conversation->messages()->pluck('id'))->delete();
            $conversation->messages()->delete();
            $conversation->participants()->delete();
            $conversation->delete();
        });

        return to_route('chat.index')->with('success', 'گروه حذف شد.');
    }

    private function markRead(Conversation $conversation, User $user): void
    {
        $lastId = $conversation->messages()->max('id');
        $me = $conversation->participants()->where('user_id', $user->id)->first();

        if ($me !== null && $lastId !== null && ($me->last_read_message_id ?? 0) < $lastId) {
            $me->update(['last_read_message_id' => $lastId]);
            broadcast(new MessageRead($conversation->id, $user->id, $lastId))->toOthers();
        }
    }
}
