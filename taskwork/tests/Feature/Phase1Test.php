<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Hekmatinasser\Verta\Verta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1Test extends TestCase
{
    use RefreshDatabase;

    private function ownerWithWorkspace(): User
    {
        return $this->withWorkspace();
    }

    public function test_creating_a_project_creates_default_column_and_conversation(): void
    {
        $owner = $this->ownerWithWorkspace();
        $mate = User::factory()->create();
        $owner->workspaces->first()->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)->post('/projects', [
            'name' => 'فروش',
            'color' => '#1a5f96',
            'member_ids' => [$mate->id],
        ])->assertRedirect();

        $project = Project::withoutGlobalScope('workspace')->firstWhere('name', 'فروش');
        $this->assertNotNull($project);
        $this->assertSame('فر', $project->avatar_text);

        $default = $project->boardColumns()->where('is_default', true)->first();
        $this->assertNotNull($default);
        $this->assertSame('برای انجام', $default->title);

        $conversation = $project->conversation;
        $this->assertNotNull($conversation);
        $this->assertSame('project', $conversation->type);
        $this->assertSame(2, $conversation->participants()->count());

        $this->assertSame('manager', $project->members()->firstWhere('user_id', $owner->id)->role);
    }

    public function test_task_can_be_created_with_all_fields_and_jalali_display(): void
    {
        Storage::fake('public');
        $owner = $this->ownerWithWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'سایت', 'color' => '#2b90d9']);
        $project = Project::withoutGlobalScope('workspace')->firstWhere('name', 'سایت');

        $this->actingAs($owner)->post('/tasks', [
            'title' => 'پیگیری امورات سایت جدید',
            'description' => 'توضیح تستی',
            'weight' => 3,
            'priority' => 'very_urgent',
            'start_date' => '2026-07-20',
            'due_date' => '2026-07-25',
            'reminder_at' => '2026-07-22 08:00:00',
            'project_id' => $project->id,
            'checklist' => ['قدم اول', 'قدم دوم'],
            'attachments' => [UploadedFile::fake()->create('doc.pdf', 100)],
        ])->assertRedirect();

        $task = Task::withoutGlobalScope('workspace')->firstWhere('title', 'پیگیری امورات سایت جدید');
        $this->assertNotNull($task);
        $this->assertSame($project->boardColumns()->where('is_default', true)->value('id'), $task->board_column_id);
        $this->assertSame([$owner->id], $task->assignees()->pluck('users.id')->all());
        $this->assertSame(2, $task->checklistItems()->count());
        $this->assertSame(1, $task->attachments()->count());

        // Jalali rendering in the detail payload.
        app()->instance('workspace', $owner->workspaces->first());
        $expected = Verta::instance($task->due_date)->format('Y/m/d');
        $this->actingAs($owner)->getJson("/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('due_date_jalali', $expected)
            ->assertJsonPath('reminder_time', '08:00');
    }

    public function test_followups_scope_only_contains_my_tasks_assigned_to_others(): void
    {
        $owner = $this->ownerWithWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);
        app()->instance('workspace', $workspace);

        $make = function (array $attrs) use ($workspace, $owner) {
            return Task::create(array_merge([
                'workspace_id' => $workspace->id,
                'creator_id' => $owner->id,
                'title' => 't'.uniqid(),
            ], $attrs));
        };

        $followed = $make([]);
        $followed->assignees()->sync([$mate->id]);

        $mine = $make([]);
        $mine->assignees()->sync([$owner->id]);

        $done = $make(['completed_at' => now(), 'completed_by' => $mate->id]);
        $done->assignees()->sync([$mate->id]);

        $ids = Task::followUpsOf($owner)->pluck('id')->all();
        $this->assertSame([$followed->id], $ids);

        app()->forgetInstance('workspace');
    }

    public function test_delay_grouping_flags(): void
    {
        $owner = $this->ownerWithWorkspace();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        $delayed = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'دیرشده', 'due_date' => today()->subDays(5),
        ]);
        $today = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'امروزی', 'due_date' => today(),
        ]);

        $this->assertTrue($delayed->isDelayed());
        $this->assertSame(5, $delayed->daysDelay());
        $this->assertFalse($today->isDelayed());
        $this->assertSame([$delayed->id], Task::delayed()->pluck('id')->all());

        app()->forgetInstance('workspace');
    }

    public function test_completion_permission_rules(): void
    {
        $owner = $this->ownerWithWorkspace();
        $workspace = $owner->workspaces->first();
        $assignee = User::factory()->create();
        $bystander = User::factory()->create();
        $exception = User::factory()->create();
        foreach ([$assignee, $bystander, $exception] as $u) {
            $workspace->members()->create(['user_id' => $u->id, 'role' => 'member']);
        }
        app()->instance('workspace', $workspace);

        $task = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id, 'title' => 'کار',
        ]);
        $task->assignees()->sync([$assignee->id]);

        $this->assertTrue($task->canBeCompletedBy($assignee));   // مسئول
        $this->assertTrue($task->canBeCompletedBy($owner));      // owner میزکار
        $this->assertFalse($task->canBeCompletedBy($bystander)); // عضو عادی

        // Explicit completers override the assignee rule.
        $task->completers()->sync([$exception->id]);
        $this->assertFalse($task->fresh()->canBeCompletedBy($assignee));
        $this->assertTrue($task->fresh()->canBeCompletedBy($exception));

        // HTTP: bystander gets 403 on complete.
        $this->actingAs($bystander)->post("/tasks/{$task->id}/complete")->assertForbidden();
        $this->actingAs($exception)->post("/tasks/{$task->id}/complete")->assertRedirect();
        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertSame($exception->id, $task->fresh()->completed_by);

        app()->forgetInstance('workspace');
    }

    public function test_attachment_upload_and_download(): void
    {
        Storage::fake('public');
        $owner = $this->ownerWithWorkspace();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        $task = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id, 'title' => 'با پیوست',
        ]);
        $task->assignees()->sync([$owner->id]);

        $this->actingAs($owner)->post("/tasks/{$task->id}/attachments", [
            'files' => [UploadedFile::fake()->create('گزارش.pdf', 200, 'application/pdf')],
        ])->assertRedirect();

        $attachment = $task->attachments()->first();
        $this->assertNotNull($attachment);
        Storage::disk('public')->assertExists($attachment->path);

        // Persian filenames survive via the RFC 5987 filename* header.
        $response = $this->actingAs($owner)->get("/attachments/{$attachment->id}");
        $response->assertOk();
        $this->assertStringContainsString(
            rawurlencode('گزارش.pdf'),
            $response->headers->get('content-disposition', ''),
        );

        // Outsiders may not download.
        $stranger = $this->withWorkspace();
        $this->actingAs($stranger)->get("/attachments/{$attachment->id}")->assertForbidden();

        app()->forgetInstance('workspace');
    }

    public function test_soft_deleted_task_disappears_from_lists(): void
    {
        $owner = $this->ownerWithWorkspace();
        $workspace = $owner->workspaces->first();
        app()->instance('workspace', $workspace);

        $task = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id, 'title' => 'حذفی',
        ]);

        $this->actingAs($owner)->delete("/tasks/{$task->id}")->assertRedirect();
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
        $this->assertSame(0, Task::count());

        app()->forgetInstance('workspace');
    }
}
