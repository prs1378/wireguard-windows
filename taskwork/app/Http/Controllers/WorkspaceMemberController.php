<?php

namespace App\Http\Controllers;

use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkspaceMemberController extends Controller
{
    public function update(Request $request, WorkspaceMember $member): RedirectResponse
    {
        $workspace = app('workspace');
        abort_unless($member->workspace_id === $workspace->id, 404);

        $isSelf = $member->user_id === $request->user()->id;
        $canManage = Gate::allows('administer', $workspace);

        abort_unless($canManage || $isSelf, 403);

        $validated = $request->validate([
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status_message' => ['sometimes', 'nullable', 'string', 'max:190'],
            'role' => ['sometimes', Rule::in(['admin', 'member'])],
        ]);

        if (array_key_exists('role', $validated)) {
            // Role changes are for managers only, and the owner row is immutable.
            abort_unless($canManage, 403);
            abort_if($member->role === 'owner', 403);
        }

        $member->update($validated);

        return back();
    }

    public function destroy(Request $request, WorkspaceMember $member): RedirectResponse
    {
        $workspace = app('workspace');
        abort_unless($member->workspace_id === $workspace->id, 404);

        Gate::authorize('administer', $workspace);
        abort_if($member->role === 'owner', 403);
        abort_if($member->user_id === $request->user()->id, 403);

        $member->delete();

        return back();
    }
}
