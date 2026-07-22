<?php

namespace Tests\Feature;

use App\Actions\Tasks\MoveTask;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    private function makeProject(): array
    {
        $owner = $this->withWorkspace();
        $this->actingAs($owner)->post('/projects', ['name' => 'فروش', 'color' => '#1a5f96']);
        $project = Project::withoutGlobalScope('workspace')->firstWhere('name', 'فروش');

        return [$owner, $project];
    }

    public function test_weighted_progress_formula(): void
    {
        [$owner, $project] = $this->makeProject();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        // weights: done 3, delayed 1, in-progress 2, remaining 4 → total 10
        $make = fn (array $attrs) => Task::create(array_merge([
            'workspace_id' => $workspace->id, 'project_id' => $project->id,
            'creator_id' => $owner->id, 'title' => 't'.uniqid(),
        ], $attrs));

        $make(['weight' => 3, 'completed_at' => now(), 'completed_by' => $owner->id]);
        $make(['weight' => 1, 'due_date' => today()->subDay()]);
        $inProgress = $make(['weight' => 2]);
        $inProgress->checklistItems()->create(['title' => 'a', 'is_done' => true, 'position' => 0]);
        $make(['weight' => 4]);

        $stats = app(ProjectStatsService::class)->forProject($project, $owner);

        $this->assertSame(30, $stats['overall']['done']);
        $this->assertSame(10, $stats['overall']['delayed']);
        $this->assertSame(20, $stats['overall']['in_progress']);
        $this->assertSame(40, $stats['overall']['remaining']);
        $this->assertSame(10, $stats['overall']['total_weight']);

        app()->forgetInstance('workspace');
    }

    public function test_card_move_persists_and_reindexes(): void
    {
        [$owner, $project] = $this->makeProject();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        $default = $project->boardColumns()->where('is_default', true)->first();
        $this->actingAs($owner)->post("/projects/{$project->id}/columns", ['title' => 'تماس']);
        $target = $project->boardColumns()->firstWhere('title', 'تماس');

        $tasks = collect(range(0, 2))->map(fn ($i) => Task::create([
            'workspace_id' => $workspace->id, 'project_id' => $project->id,
            'board_column_id' => $default->id, 'creator_id' => $owner->id,
            'title' => "کار {$i}", 'position' => $i,
        ]));

        // Move the first card into the new column via HTTP.
        $this->actingAs($owner)
            ->patch("/tasks/{$tasks[0]->id}/move", ['board_column_id' => $target->id, 'position' => 0])
            ->assertRedirect();

        $this->assertSame($target->id, $tasks[0]->fresh()->board_column_id);
        // Source column reindexed 0,1 without gaps.
        $this->assertSame([0, 1], $project->tasks()->where('board_column_id', $default->id)
            ->orderBy('position')->pluck('position')->all());

        // Move within target column via the action directly.
        $second = Task::create([
            'workspace_id' => $workspace->id, 'project_id' => $project->id,
            'board_column_id' => $target->id, 'creator_id' => $owner->id,
            'title' => 'دوم', 'position' => 1,
        ]);
        app(MoveTask::class)->handle($second, $target->id, 0);
        $this->assertSame(
            ['دوم', 'کار 0'],
            $project->tasks()->where('board_column_id', $target->id)->orderBy('position')->pluck('title')->all(),
        );

        app()->forgetInstance('workspace');
    }

    public function test_deleting_column_moves_cards_to_default_and_default_is_protected(): void
    {
        [$owner, $project] = $this->makeProject();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        $default = $project->boardColumns()->where('is_default', true)->first();
        $this->actingAs($owner)->post("/projects/{$project->id}/columns", ['title' => 'موقت']);
        $temp = $project->boardColumns()->firstWhere('title', 'موقت');

        $task = Task::create([
            'workspace_id' => $workspace->id, 'project_id' => $project->id,
            'board_column_id' => $temp->id, 'creator_id' => $owner->id, 'title' => 'کارت',
        ]);

        $this->actingAs($owner)->delete("/columns/{$temp->id}")->assertRedirect();
        $this->assertSame($default->id, $task->fresh()->board_column_id);

        $this->actingAs($owner)->delete("/columns/{$default->id}")->assertForbidden();

        app()->forgetInstance('workspace');
    }
}
