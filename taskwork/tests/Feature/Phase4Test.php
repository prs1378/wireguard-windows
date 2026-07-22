<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskCompletedByOther;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase4Test extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counters_match_seeded_state(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);
        app()->instance('workspace', $workspace);

        $make = fn (array $attrs) => Task::create(array_merge([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id, 'title' => 't'.uniqid(),
        ], $attrs));

        // today (due today, mine) + delayed (mine) + followup (assigned to mate)
        $make(['due_date' => today()])->assignees()->sync([$owner->id]);
        $make(['due_date' => today()->subDays(2)])->assignees()->sync([$owner->id]);
        $make([])->assignees()->sync([$mate->id]);

        app()->forgetInstance('workspace');

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertInertia(
            fn ($page) => $page->component('Dashboard')
                ->where('counters.today', 1)
                ->where('counters.delayed', 1)
                ->where('counters.followups', 1)
                ->has('myTasks.data', 2)
                ->has('followupTasks.data', 1)
        );
    }

    public function test_assignment_and_completion_notifications(): void
    {
        Notification::fake();

        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        // Assigning mate on create notifies them (but not the creator).
        $this->actingAs($owner)->post('/tasks', [
            'title' => 'کار واگذاری',
            'assignee_ids' => [$mate->id],
        ])->assertRedirect();

        Notification::assertSentTo($mate, TaskAssigned::class);
        Notification::assertNotSentTo($owner, TaskAssigned::class);

        // Completion by the assignee notifies the creator.
        $task = Task::withoutGlobalScope('workspace')->firstWhere('title', 'کار واگذاری');
        app()->instance('workspace', $workspace);
        $this->actingAs($mate)->post("/tasks/{$task->id}/complete")->assertRedirect();
        Notification::assertSentTo($owner, TaskCompletedByOther::class);
        app()->forgetInstance('workspace');
    }

    public function test_notifications_endpoint_and_mark_all_read(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($mate); // ensure mate belongs to workspace session-wise
        $this->actingAs($owner)->post('/tasks', ['title' => 'اعلان‌دار', 'assignee_ids' => [$mate->id]]);

        $this->actingAs($mate)->get('/notifications')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.kind', 'task_assigned');

        $this->actingAs($mate)->post('/notifications/read-all')->assertRedirect();
        $this->actingAs($mate)->get('/notifications')->assertJsonPath('unread', 0);
    }
}
