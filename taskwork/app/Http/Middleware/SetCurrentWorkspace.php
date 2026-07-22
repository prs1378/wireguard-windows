<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the user's current workspace from the session and binds it into the
 * container as 'workspace' so BelongsToWorkspace global scopes apply.
 *
 * Falls back to the first workspace the user is a member of. Users without any
 * workspace are redirected to the workspace creation page.
 */
class SetCurrentWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // Presence heartbeat, throttled to one write per minute.
        if ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinute())) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        $workspace = null;
        $currentId = $request->session()->get('current_workspace_id');

        if ($currentId !== null) {
            $workspace = $user->workspaces()->whereKey($currentId)->first();
        }

        $workspace ??= $user->workspaces()->orderBy('workspace_members.id')->first();

        if ($workspace === null) {
            if ($request->routeIs('workspaces.create', 'workspaces.store', 'invitations.*', 'logout')) {
                return $next($request);
            }

            return redirect()->route('workspaces.create');
        }

        $request->session()->put('current_workspace_id', $workspace->id);
        app()->instance('workspace', $workspace);

        return $next($request);
    }
}
