<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Label;
use App\Models\Task;
use App\Models\TaskRecurrence;
use App\Notifications\ReminderFired;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    public function test_reminders_dispatch_notifies_assignees_once(): void
    {
        Notification::fake();

        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();

        $task = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'یادآوری‌دار', 'reminder_at' => now()->subMinute(),
        ]);
        $task->assignees()->sync([$owner->id]);

        // A future reminder must NOT fire.
        $future = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'آینده', 'reminder_at' => now()->addHour(),
        ]);
        $future->assignees()->sync([$owner->id]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        Notification::assertSentTo($owner, ReminderFired::class, 1);
        $this->assertTrue($task->fresh()->reminder_sent);
        $this->assertFalse($future->fresh()->reminder_sent);

        // Second run: nothing new.
        $this->artisan('reminders:dispatch')->assertSuccessful();
        Notification::assertSentToTimes($owner, ReminderFired::class, 1);
    }

    public function test_daily_recurrence_spawns_task_tomorrow_and_advances(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();

        $recurrence = TaskRecurrence::create([
            'workspace_id' => $workspace->id,
            'title' => 'پیگیری مجدد',
            'weight' => 2,
            'assignee_ids' => [$owner->id],
            'frequency' => 'daily',
            'time' => '08:00',
            'next_run_at' => today()->addDay(),
            'is_active' => true,
            'created_by' => $owner->id,
        ]);

        // Nothing today.
        $this->artisan('recurrences:spawn')->assertSuccessful();
        $this->assertSame(0, Task::withoutGlobalScope('workspace')->where('recurrence_id', $recurrence->id)->count());

        // Travel to tomorrow → task spawns with the 08:00 reminder.
        $this->travel(1)->days();
        $this->artisan('recurrences:spawn')->assertSuccessful();

        $spawned = Task::withoutGlobalScope('workspace')->firstWhere('recurrence_id', $recurrence->id);
        $this->assertNotNull($spawned);
        $this->assertSame('پیگیری مجدد', $spawned->title);
        $this->assertSame('08:00', $spawned->reminder_at->format('H:i'));
        $this->assertSame([$owner->id], $spawned->assignees()->pluck('users.id')->all());
        $this->assertSame(today()->addDay()->toDateString(), $recurrence->fresh()->next_run_at->toDateString());

        // Same day again: no duplicate.
        $this->artisan('recurrences:spawn')->assertSuccessful();
        $this->assertSame(1, Task::withoutGlobalScope('workspace')->where('recurrence_id', $recurrence->id)->count());

        $this->travelBack();
    }

    public function test_message_to_task_conversion_links_both_ways(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'فروش', 'color' => '#1a5f96']);
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('type', 'project');

        $this->actingAs($owner)->post("/conversations/{$conversation->id}/messages", ['body' => 'تماس با سعید شاکری']);
        $message = $conversation->messages()->first();

        $this->actingAs($owner)
            ->post("/conversations/{$conversation->id}/messages/{$message->id}/to-task")
            ->assertRedirect();

        $message->refresh();
        $this->assertSame('task', $message->type);
        $this->assertNotNull($message->task_id);

        $task = Task::withoutGlobalScope('workspace')->find($message->task_id);
        $this->assertSame('تماس با سعید شاکری', $task->title);
        $this->assertSame($conversation->project_id, $task->project_id);

        // Converting twice fails.
        $this->actingAs($owner)
            ->post("/conversations/{$conversation->id}/messages/{$message->id}/to-task")
            ->assertStatus(422);
    }

    public function test_labels_and_search(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();

        $this->actingAs($owner)->post('/labels', ['title' => 'فوری‌ها', 'color' => '#be123c'])->assertRedirect();
        $label = Label::withoutGlobalScopes()->firstWhere('title', 'فوری‌ها');
        $this->assertNotNull($label);

        $this->actingAs($owner)->post('/tasks', [
            'title' => 'پیگیری امورات سایت جدید',
            'label_ids' => [$label->id],
        ]);
        $task = Task::withoutGlobalScope('workspace')->firstWhere('title', 'پیگیری امورات سایت جدید');
        $this->assertSame([$label->id], $task->labels()->pluck('labels.id')->all());

        // Label filter on the tasks page.
        $this->actingAs($owner)->get('/tasks?label='.$label->id)->assertOk()->assertInertia(
            fn ($page) => $page->has('tasks.data', 1)
        );

        // Global search finds the task.
        $this->actingAs($owner)->get('/search?q=سایت جدید')
            ->assertOk()
            ->assertJsonPath('tasks.0.title', 'پیگیری امورات سایت جدید');
    }
}
