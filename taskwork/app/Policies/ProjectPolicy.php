<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkspaceMember;

class ProjectPolicy
{
    /**
     * Seeing a project requires project membership (workspace owner/admin
     * always see everything in their workspace).
     */
    public function view(User $user, Project $project): bool
    {
        return $this->isWorkspaceManager($user, $project)
            || $project->members()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, Project $project): bool
    {
        return $this->isWorkspaceManager($user, $project)
            || $project->members()
                ->where('user_id', $user->id)
                ->where('role', 'manager')
                ->exists();
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    private function isWorkspaceManager(User $user, Project $project): bool
    {
        return WorkspaceMember::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }
}
