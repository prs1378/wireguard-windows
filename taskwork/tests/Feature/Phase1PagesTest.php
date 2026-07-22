<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase1_pages_render(): void
    {
        $owner = $this->withWorkspace();

        $this->actingAs($owner)->post('/projects', ['name' => 'فروش', 'color' => '#1a5f96']);
        $project = Project::withoutGlobalScope('workspace')->firstWhere('name', 'فروش');

        $this->actingAs($owner)->get('/projects')->assertOk()
            ->assertInertia(fn ($page) => $page->component('projects/Index')->has('projects.data', 1));

        $this->actingAs($owner)->get("/projects/{$project->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('projects/Show')->where('filter', 'open'));

        $this->actingAs($owner)->get('/tasks')->assertOk()
            ->assertInertia(fn ($page) => $page->component('tasks/Index')->where('tab', 'mine')->has('projects', 1));

        $this->actingAs($owner)->get('/tasks?tab=followups')->assertOk()
            ->assertInertia(fn ($page) => $page->where('tab', 'followups'));

        // A member of another workspace cannot open my project (policy 403).
        $stranger = $this->withWorkspace();
        $this->actingAs($stranger)->get("/projects/{$project->id}")->assertForbidden();
    }
}
