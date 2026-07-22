<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkspaceMember;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        if ($task->creator_id === $user->id
            || $task->assignees()->whereKey($user->id)->exists()
            || $task->completers()->whereKey($user->id)->exists()) {
            return true;
        }

        if ($task->project_id !== null) {
            return $user->can('view', $task->project ?? Project::find($task->project_id));
        }

        return $this->isWorkspaceManager($user, $task);
    }

    /**
     * Editing: creator, an assignee, a project manager, or a workspace admin.
     */
    public function update(User $user, Task $task): bool
    {
        if ($task->creator_id === $user->id || $task->assignees()->whereKey($user->id)->exists()) {
            return true;
        }

        if ($task->project_id !== null && $user->can('update', $task->project ?? Project::find($task->project_id))) {
            return true;
        }

        return $this->isWorkspaceManager($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    private function isWorkspaceManager(User $user, Task $task): bool
    {
        return WorkspaceMember::query()
            ->where('workspace_id', $task->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }
}
