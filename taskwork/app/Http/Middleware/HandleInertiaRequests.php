<?php

namespace App\Http\Middleware;

use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $workspace = app()->bound('workspace') ? app('workspace') : null;

        return array_merge(parent::share($request), [
            'name' => config('app.name'),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'mobile' => $user->mobile,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                    'avatar_url' => $user->avatar ? Storage::url($user->avatar) : null,
                    'avatar_color' => $user->avatar_color,
                    'initials' => $user->initials(),
                    'avatar_url' => $user->avatarUrl(),
                    'prefs' => $user->notificationPrefs(),
                ],
            ],
            'currentWorkspace' => $this->currentWorkspace($user, $workspace),
            'workspaces' => fn () => $user === null ? [] : $user->workspaces()
                ->get(['workspaces.id', 'name', 'slug'])
                ->map(fn (Workspace $w) => ['id' => $w->id, 'name' => $w->name, 'slug' => $w->slug]),
            'coworkers' => fn () => $this->coworkers($workspace),
            'unreadChats' => fn () => $this->unreadChats($user, $workspace),
            'taskBadges' => fn () => $this->taskBadges($user, $workspace),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'info' => $request->session()->get('info'),
            ],
            'meet' => config('services.meet'),
            'vapidPublicKey' => config('webpush.vapid.public_key'),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentWorkspace(?User $user, ?Workspace $workspace): ?array
    {
        if ($user === null || $workspace === null) {
            return null;
        }

        $membership = $workspace->memberFor($user);

        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'slug' => $workspace->slug,
            'logo' => $workspace->logo,
            'role' => $membership?->role,
            'job_title' => $membership?->job_title,
        ];
    }

    /**
     * Total unread chat messages for the topbar/nav badge.
     */
    private function unreadChats(?User $user, ?Workspace $workspace): int
    {
        if ($user === null || $workspace === null) {
            return 0;
        }

        return (int) DB::table('conversation_users')
            ->join('conversations', 'conversations.id', '=', 'conversation_users.conversation_id')
            ->join('messages', 'messages.conversation_id', '=', 'conversations.id')
            ->where('conversation_users.user_id', $user->id)
            ->where('conversations.workspace_id', $workspace->id)
            ->whereNull('messages.deleted_at')
            ->whereColumn('messages.id', '>', DB::raw('coalesce(conversation_users.last_read_message_id, 0)'))
            ->where(fn ($q) => $q->whereNull('messages.user_id')->orWhere('messages.user_id', '!=', $user->id))
            ->count();
    }

    /**
     * Members of the current workspace for the «همکارانم» panel.
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * Nav badges: red = my delayed open tasks, green = my tasks due today.
     *
     * @return array{delayed: int, today: int}
     */
    private function taskBadges(?User $user, ?Workspace $workspace): array
    {
        if ($user === null || $workspace === null) {
            return ['delayed' => 0, 'today' => 0];
        }

        return [
            'delayed' => Task::query()->assignedTo($user)->open()->delayed()->count(),
            'today' => Task::query()->assignedTo($user)->open()->whereDate('due_date', today())->count(),
        ];
    }

    private function coworkers(?Workspace $workspace): array
    {
        if ($workspace === null) {
            return [];
        }

        return $workspace->members()
            ->with('user')
            ->get()
            ->filter(fn ($member) => $member->user !== null)
            ->map(fn ($member) => [
                'id' => $member->user->id,
                'member_id' => $member->id,
                'name' => $member->user->name,
                'avatar_color' => $member->user->avatar_color,
                'avatar_url' => $member->user->avatar ? Storage::url($member->user->avatar) : null,
                'initials' => $member->user->initials(),
                'avatar_url' => $member->user->avatarUrl(),
                'job_title' => $member->job_title,
                'status_message' => $member->status_message,
                'online' => $member->user->last_seen_at !== null
                    && $member->user->last_seen_at->gt(now()->subMinutes(2)),
            ])
            ->values()
            ->all();
    }
}
