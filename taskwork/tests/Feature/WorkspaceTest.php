<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_workspace_makes_creator_owner_and_switches_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/workspaces', ['name' => 'رایان']);

        $response->assertRedirect(route('dashboard', absolute: false));

        $workspace = Workspace::firstWhere('name', 'رایان');
        $this->assertNotNull($workspace);
        $this->assertSame('owner', $workspace->members()->firstWhere('user_id', $user->id)->role);
        $this->assertSame($workspace->id, session('current_workspace_id'));
    }

    public function test_user_without_workspace_is_redirected_to_create_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('workspaces.create', absolute: false));
    }

    public function test_switching_to_a_foreign_workspace_is_forbidden(): void
    {
        $member = $this->withWorkspace();
        $foreign = $this->withWorkspace();
        $foreignWorkspace = $foreign->workspaces()->first();

        $this->actingAs($member)
            ->post("/workspaces/{$foreignWorkspace->id}/switch")
            ->assertForbidden();
    }

    public function test_tenant_models_are_scoped_to_the_bound_workspace(): void
    {
        $userA = $this->withWorkspace();
        $userB = $this->withWorkspace();
        $workspaceA = $userA->workspaces()->first();
        $workspaceB = $userB->workspaces()->first();

        Project::create([
            'workspace_id' => $workspaceA->id, 'name' => 'الف',
            'color' => '#111111', 'avatar_text' => 'ال', 'created_by' => $userA->id,
        ]);
        Project::create([
            'workspace_id' => $workspaceB->id, 'name' => 'ب',
            'color' => '#222222', 'avatar_text' => 'ب', 'created_by' => $userB->id,
        ]);

        app()->instance('workspace', $workspaceA);
        $this->assertSame(['الف'], Project::pluck('name')->all());
        app()->instance('workspace', $workspaceB);
        $this->assertSame(['ب'], Project::pluck('name')->all());
        app()->forgetInstance('workspace');
    }

    public function test_invitation_flow(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces()->first();

        // Owner mints a link; a plain member may not.
        $this->actingAs($owner)->post('/workspace/invitations')->assertRedirect();
        $invitation = $workspace->invitations()->whereNull('revoked_at')->first();
        $this->assertNotNull($invitation);

        $member = User::factory()->create();
        $this->actingAs($member)->post("/invite/{$invitation->token}")
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertTrue($workspace->members()->where('user_id', $member->id)->exists());
        $this->assertSame(1, $invitation->fresh()->uses_count);

        // Accepting twice stays idempotent.
        $this->actingAs($member)->post("/invite/{$invitation->token}");
        $this->assertSame(1, $workspace->members()->where('user_id', $member->id)->count());

        // Members cannot mint links for the workspace.
        $this->actingAs($member)->post('/workspace/invitations')->assertForbidden();

        // Expired links are rejected.
        $expired = $workspace->invitations()->create([
            'token' => Str::random(48), 'created_by' => $owner->id,
            'role' => 'member', 'expires_at' => now()->subDay(),
        ]);
        $this->actingAs(User::factory()->create())
            ->post("/invite/{$expired->token}")->assertNotFound();
    }

    public function test_member_management_rules(): void
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces()->first();
        $ownerRow = $workspace->members()->firstWhere('user_id', $owner->id);

        $memberUser = User::factory()->create();
        $memberRow = $workspace->members()->create(['user_id' => $memberUser->id, 'role' => 'member']);

        // Owner can promote and edit others.
        $this->actingAs($owner)->patch("/members/{$memberRow->id}", ['role' => 'admin'])->assertRedirect();
        $this->assertSame('admin', $memberRow->fresh()->role);

        // A member cannot change roles, not even their own.
        $other = User::factory()->create();
        $otherRow = $workspace->members()->create(['user_id' => $other->id, 'role' => 'member']);
        $this->actingAs($other)->patch("/members/{$otherRow->id}", ['role' => 'admin'])->assertForbidden();

        // ...but can edit their own job title.
        $this->actingAs($other)->patch("/members/{$otherRow->id}", ['job_title' => 'حسابدار'])->assertRedirect();
        $this->assertSame('حسابدار', $otherRow->fresh()->job_title);

        // The owner row is immutable and unremovable.
        $this->actingAs($owner)->patch("/members/{$ownerRow->id}", ['role' => 'member'])->assertForbidden();
        $this->actingAs($owner)->delete("/members/{$ownerRow->id}")->assertForbidden();

        // Removal works for normal members.
        $this->actingAs($owner)->delete("/members/{$otherRow->id}")->assertRedirect();
        $this->assertNull($otherRow->fresh());

        // Members of another workspace are invisible (404 via binding scope).
        $foreignOwner = $this->withWorkspace();
        $foreignRow = $foreignOwner->workspaces()->first()->members()->first();
        $this->actingAs($owner)->patch("/members/{$foreignRow->id}", ['job_title' => 'x'])->assertNotFound();
    }
}
