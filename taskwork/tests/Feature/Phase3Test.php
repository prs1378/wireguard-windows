<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class Phase3Test extends TestCase
{
    use RefreshDatabase;

    public function test_direct_conversation_is_created_once_and_reused(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)->post('/chat/direct', ['user_id' => $mate->id])
            ->assertRedirect();
        $this->actingAs($owner)->post('/chat/direct', ['user_id' => $mate->id]);

        $this->assertSame(1, Conversation::withoutGlobalScopes()->where('type', 'direct')->count());
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('type', 'direct');
        $this->assertSame(2, $conversation->participants()->count());

        // A user outside the workspace cannot be messaged.
        $stranger = User::factory()->create();
        $this->actingAs($owner)->post('/chat/direct', ['user_id' => $stranger->id])->assertForbidden();
    }

    public function test_messages_flow_with_unread_counters_and_read_receipts(): void
    {
        Event::fake([MessageSent::class]);

        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();
        $mate = User::factory()->create();
        $workspace->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)->post('/chat/direct', ['user_id' => $mate->id]);
        $conversation = Conversation::withoutGlobalScopes()->firstWhere('type', 'direct');

        $this->actingAs($owner)
            ->post("/conversations/{$conversation->id}/messages", ['body' => 'سلام! گزارش امروز؟'])
            ->assertRedirect();

        Event::assertDispatched(MessageSent::class);

        // Sender auto-reads; mate has 1 unread.
        $mateRow = $conversation->participants()->firstWhere('user_id', $mate->id);
        $this->assertNull($mateRow->last_read_message_id);

        // Mate opens the conversation → unread clears.
        $this->actingAs($mate)->get('/chat?c='.$conversation->id)->assertOk();
        $this->assertNotNull($mateRow->fresh()->last_read_message_id);

        // Non-participant cannot post.
        $other = User::factory()->create();
        $workspace->members()->create(['user_id' => $other->id, 'role' => 'member']);
        $this->actingAs($other)
            ->post("/conversations/{$conversation->id}/messages", ['body' => 'هک!'])
            ->assertForbidden();
    }

    public function test_project_conversation_appears_in_chat_and_group_creation_works(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'فروش', 'color' => '#1a5f96']);
        $project = Project::withoutGlobalScope('workspace')->firstWhere('name', 'فروش');

        $response = $this->actingAs($owner)->get('/chat');
        $response->assertOk()->assertInertia(
            fn ($page) => $page->component('chat/Index')
                ->has('conversations', 1)
                ->where('conversations.0.type', 'project')
                ->where('conversations.0.project_id', $project->id)
        );

        $mate = User::factory()->create();
        $owner->workspaces->first()->members()->create(['user_id' => $mate->id, 'role' => 'member']);

        $this->actingAs($owner)
            ->post('/chat/groups', ['name' => 'گزارش روزانه', 'member_ids' => [$mate->id]])
            ->assertRedirect();

        $group = Conversation::withoutGlobalScopes()->firstWhere('type', 'group');
        $this->assertSame('گزارش روزانه', $group->name);
        $this->assertSame(2, $group->participants()->count());
    }
}
