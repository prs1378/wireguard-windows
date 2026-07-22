<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceInvitationController extends Controller
{
    /**
     * Regenerate the workspace invite link: revoke the active one, mint a new
     * multi-use token valid for 7 days that joins people as regular members.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Workspace $workspace */
        $workspace = app('workspace');

        Gate::authorize('administer', $workspace);

        $workspace->invitations()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $workspace->invitations()->create([
            'token' => Str::random(48),
            'created_by' => $request->user()->id,
            'role' => 'member',
            'expires_at' => now()->addDays(7),
        ]);

        return back();
    }

    public function show(string $token): Response
    {
        $invitation = WorkspaceInvitation::with(['workspace', 'createdBy'])
            ->where('token', $token)
            ->first();

        if ($invitation === null || ! $invitation->isUsable()) {
            return Inertia::render('invitations/Show', ['invalid' => true]);
        }

        return Inertia::render('invitations/Show', [
            'invalid' => false,
            'token' => $token,
            'workspaceName' => $invitation->workspace->name,
            'inviterName' => $invitation->createdBy?->name,
            'alreadyMember' => auth()->check() && $invitation->workspace
                ->members()->where('user_id', auth()->id())->exists(),
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = WorkspaceInvitation::with('workspace')
            ->where('token', $token)
            ->first();

        abort_if($invitation === null || ! $invitation->isUsable(), 404);

        $invitation->workspace->members()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['role' => $invitation->role],
        );

        $invitation->increment('uses_count');

        $request->session()->put('current_workspace_id', $invitation->workspace->id);

        return to_route('dashboard');
    }
}
