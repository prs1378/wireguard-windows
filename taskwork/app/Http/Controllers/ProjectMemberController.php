<?php

namespace App\Http\Controllers;

use App\Actions\Projects\SyncProjectMember;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectMemberController extends Controller
{
    public function store(Request $request, Project $project, SyncProjectMember $sync): RedirectResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        // Only workspace members can join.
        abort_unless(
            app('workspace')->members()->where('user_id', $validated['user_id'])->exists(),
            422
        );

        $sync->add($project, User::findOrFail($validated['user_id']));

        return back();
    }

    public function destroy(Project $project, User $user, SyncProjectMember $sync): RedirectResponse
    {
        Gate::authorize('update', $project);

        // The creator/manager row of the project owner stays.
        abort_if($project->created_by === $user->id, 403);

        $sync->remove($project, $user);

        return back();
    }
}
