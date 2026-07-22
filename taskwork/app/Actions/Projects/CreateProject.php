<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class CreateProject
{
    /**
     * Create a project with its default board column, its group conversation
     * and the initial member list (creator is always the manager).
     *
     * @param  array{name: string, color: string, avatar_text?: ?string, description?: ?string, member_ids?: array<int>}  $data
     */
    public function handle(Workspace $workspace, User $creator, array $data): Project
    {
        return DB::transaction(function () use ($workspace, $creator, $data) {
            $project = Project::create([
                'workspace_id' => $workspace->id,
                'name' => $data['name'],
                'color' => $data['color'],
                'avatar_text' => filled($data['avatar_text'] ?? null)
                    ? $data['avatar_text']
                    : mb_substr($data['name'], 0, 2),
                'description' => $data['description'] ?? null,
                'created_by' => $creator->id,
            ]);

            $project->boardColumns()->create([
                'title' => 'برای انجام',
                'color' => '#2b90d9',
                'position' => 0,
                'is_default' => true,
            ]);

            $memberIds = collect($data['member_ids'] ?? [])
                ->reject(fn ($id) => (int) $id === $creator->id)
                // Only workspace members may join a project.
                ->filter(fn ($id) => $workspace->members()->where('user_id', $id)->exists())
                ->values();

            $project->members()->create(['user_id' => $creator->id, 'role' => 'manager']);
            foreach ($memberIds as $userId) {
                $project->members()->create(['user_id' => $userId, 'role' => 'member']);
            }

            $conversation = $project->conversation()->create([
                'workspace_id' => $workspace->id,
                'type' => 'project',
                'name' => $data['name'],
                'color' => $data['color'],
                'created_by' => $creator->id,
            ]);

            foreach ($memberIds->push($creator->id) as $userId) {
                $conversation->participants()->create([
                    'user_id' => $userId,
                    'role' => $userId === $creator->id ? 'owner' : 'member',
                    'joined_at' => now(),
                ]);
            }

            return $project;
        });
    }
}
