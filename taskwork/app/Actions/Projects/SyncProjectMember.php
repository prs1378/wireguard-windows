<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adding/removing a project member keeps the project conversation in sync.
 */
class SyncProjectMember
{
    public function add(Project $project, User $user, string $role = 'member'): void
    {
        DB::transaction(function () use ($project, $user, $role) {
            $project->members()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);

            $project->conversation?->participants()->firstOrCreate(
                ['user_id' => $user->id],
                ['role' => 'member', 'joined_at' => now()],
            );
        });
    }

    public function remove(Project $project, User $user): void
    {
        DB::transaction(function () use ($project, $user) {
            $project->members()->where('user_id', $user->id)->delete();
            $project->conversation?->participants()->where('user_id', $user->id)->delete();
        });
    }
}
