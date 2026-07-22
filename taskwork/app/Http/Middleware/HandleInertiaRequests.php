<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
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
                    'avatar_color' => $user->avatar_color,
                    'initials' => $user->initials(),
                ],
            ],
            'currentWorkspace' => $this->currentWorkspace($user, $workspace),
            'workspaces' => fn () => $user === null ? [] : $user->workspaces()
                ->get(['workspaces.id', 'name', 'slug'])
                ->map(fn (Workspace $w) => ['id' => $w->id, 'name' => $w->name, 'slug' => $w->slug]),
            'coworkers' => fn () => $this->coworkers($workspace),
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
     * Members of the current workspace for the «همکارانم» panel.
     *
     * @return array<int, array<string, mixed>>
     */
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
                'initials' => $member->user->initials(),
                'job_title' => $member->job_title,
                'status_message' => $member->status_message,
                'online' => $member->user->last_seen_at !== null
                    && $member->user->last_seen_at->gt(now()->subMinutes(2)),
            ])
            ->values()
            ->all();
    }
}
