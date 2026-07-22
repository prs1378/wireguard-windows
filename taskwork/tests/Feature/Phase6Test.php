<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Letter;
use App\Models\Note;
use App\Models\PollVote;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Hekmatinasser\Verta\Verta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6Test extends TestCase
{
    use RefreshDatabase;

    public function test_notes_crud_is_private_per_user(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)
            ->post('/notes', ['title' => 'ایده', 'body' => 'یادم باشد.', 'color' => '#fff9c4'])
            ->assertRedirect();

        $note = Note::withoutGlobalScopes()->firstWhere('user_id', $owner->id);
        $this->assertNotNull($note);

        // Pin toggles; strangers to the note get 403.
        $this->actingAs($owner)->post("/notes/{$note->id}/pin")->assertRedirect();
        $this->assertTrue($note->fresh()->is_pinned);
        $this->actingAs($mate)->post("/notes/{$note->id}/pin")->assertForbidden();
        $this->actingAs($mate)->delete("/notes/{$note->id}")->assertForbidden();

        // Own notes only on the page.
        $this->actingAs($mate)->get('/notes')
            ->assertInertia(fn ($page) => $page->component('notes/Index')->has('notes', 0));

        $this->actingAs($owner)->delete("/notes/{$note->id}")->assertRedirect();
        $this->assertSame(0, Note::withoutGlobalScopes()->count());
    }

    public function test_letter_serial_increments_within_jalali_year(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $to = User::factory()->create();
        $cc = User::factory()->create();
        $workspace->members()->create(['user_id' => $to->id, 'role' => 'member']);
        $workspace->members()->create(['user_id' => $cc->id, 'role' => 'member']);

        $year = (int) Verta::now()->format('Y');

        $this->actingAs($owner)->post('/letters', [
            'subject' => 'ابلاغیه اول',
            'body' => 'متن نامه.',
            'to_ids' => [$to->id],
            'cc_ids' => [$cc->id],
        ])->assertRedirect();

        $this->actingAs($owner)->post('/letters', [
            'subject' => 'ابلاغیه دوم',
            'body' => 'متن دوم.',
            'to_ids' => [$to->id],
        ])->assertRedirect();

        $numbers = Letter::withoutGlobalScopes()->orderBy('id')->pluck('number')->all();
        $this->assertSame(["{$year}/1", "{$year}/2"], $numbers);

        $first = Letter::withoutGlobalScopes()->orderBy('id')->first();
        $this->assertSame(
            ['cc', 'to'],
            $first->recipients()->orderBy('kind')->pluck('kind')->all(),
        );

        // Recipient sees it in inbox unread, opening marks it read.
        $this->actingAs($to)->get('/letters')
            ->assertInertia(fn ($page) => $page->component('letters/Index')
                ->has('inbox', 2)
                ->where('inbox.1.read', false));

        $this->actingAs($to)->get("/letters/{$first->id}")->assertOk();
        $this->assertNotNull($first->recipients()->firstWhere('user_id', $to->id)->read_at);

        // A workspace member who is neither sender nor recipient cannot open it.
        $outsider = User::factory()->create();
        $workspace->members()->create(['user_id' => $outsider->id, 'role' => 'member']);
        $this->actingAs($outsider)->get("/letters/{$first->id}")->assertForbidden();
    }

    public function test_poll_lifecycle_store_vote_and_revote(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)->post('/chat/groups', ['name' => 'هماهنگی', 'member_ids' => [$mate->id]]);
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('type', 'group');

        $this->actingAs($owner)->post("/conversations/{$conversation->id}/polls", [
            'question' => 'جلسه چه روزی؟',
            'options' => ['شنبه', 'دوشنبه'],
        ])->assertRedirect();

        $poll = $conversation->messages()->firstWhere('type', 'poll');
        $this->assertNotNull($poll);
        $this->assertSame(['شنبه', 'دوشنبه'], $poll->meta['options']);

        // Both participants vote; a revote replaces, never duplicates.
        $this->actingAs($owner)->post("/conversations/{$conversation->id}/messages/{$poll->id}/vote", ['option_index' => 0]);
        $this->actingAs($mate)->post("/conversations/{$conversation->id}/messages/{$poll->id}/vote", ['option_index' => 1]);
        $this->actingAs($mate)->post("/conversations/{$conversation->id}/messages/{$poll->id}/vote", ['option_index' => 0]);

        $this->assertSame(2, PollVote::where('message_id', $poll->id)->count());
        $this->assertSame(0, PollVote::where('message_id', $poll->id)->firstWhere('user_id', $mate->id)->option_index);

        // Out-of-range option is rejected.
        $this->actingAs($owner)
            ->post("/conversations/{$conversation->id}/messages/{$poll->id}/vote", ['option_index' => 5])
            ->assertSessionHasErrors('option_index');

        // Non-participants cannot vote.
        $stranger = User::factory()->create();
        $workspace->members()->create(['user_id' => $stranger->id, 'role' => 'member']);
        $this->actingAs($stranger)
            ->post("/conversations/{$conversation->id}/messages/{$poll->id}/vote", ['option_index' => 0])
            ->assertForbidden();
    }

    public function test_minutes_become_pinned_system_message(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'سایت', 'color' => '#2b90d9']);
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('type', 'project');

        $this->actingAs($owner)->post("/conversations/{$conversation->id}/minutes", [
            'body' => 'تحویل فاز اول تا پایان ماه.',
        ])->assertRedirect();

        $message = $conversation->messages()->firstWhere('type', 'system');
        $this->assertNotNull($message);
        $this->assertStringStartsWith('صورتجلسه:', $message->body);
        $this->assertSame($message->id, $conversation->fresh()->pinned_message_id);

        // The pinned text is exposed to the chat page.
        $this->actingAs($owner)->get('/chat?c='.$conversation->id)
            ->assertInertia(fn ($page) => $page->where('active.pinned', $message->body));
    }

    public function test_chat_project_deeplink_opens_project_conversation(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'اپ موبایل', 'color' => '#2b90d9']);
        $project = Project::withoutGlobalScopes()->firstWhere('name', 'اپ موبایل');
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('project_id', $project->id);

        $this->actingAs($owner)->get('/chat?project='.$project->id)
            ->assertInertia(fn ($page) => $page->component('chat/Index')->where('active.id', $conversation->id));
    }

    public function test_calendar_tab_scopes_tasks_to_requested_range(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();

        $inRange = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'در بازه', 'due_date' => today()->addDays(3),
        ]);
        $inRange->assignees()->sync([$owner->id]);

        $outOfRange = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'خارج بازه', 'due_date' => today()->addMonths(2),
        ]);
        $outOfRange->assignees()->sync([$owner->id]);

        $noDue = Task::create([
            'workspace_id' => $workspace->id, 'creator_id' => $owner->id,
            'title' => 'بدون مهلت',
        ]);
        $noDue->assignees()->sync([$owner->id]);

        $from = today()->toDateString();
        $to = today()->addDays(10)->toDateString();

        $this->actingAs($owner)->get("/tasks?tab=calendar&from={$from}&to={$to}")
            ->assertInertia(fn ($page) => $page->component('tasks/Index')
                ->where('tab', 'calendar')
                ->has('tasks.data', 1)
                ->where('tasks.data.0.title', 'در بازه'));
    }

    public function test_reports_and_monitoring_pages_render(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->get('/reports')
            ->assertInertia(fn ($page) => $page->component('reports/Index')->has('cards')->has('members'));

        $this->actingAs($owner)->get('/monitoring')
            ->assertInertia(fn ($page) => $page->component('monitoring/Index'));
    }
}
