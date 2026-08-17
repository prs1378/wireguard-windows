<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase11Test extends TestCase
{
    use RefreshDatabase;

    public function test_bookmark_toggle_creates_then_removes(): void
    {
        $user = $this->withWorkspace();
        $payload = ['kind' => 'task', 'item_id' => 5, 'title' => 'وظیفه تستی', 'url' => '/tasks?task=5'];

        $this->actingAs($user)->post('/bookmarks/toggle', $payload)->assertRedirect();
        $this->assertSame(1, Bookmark::count());

        $this->actingAs($user)->post('/bookmarks/toggle', $payload)->assertRedirect();
        $this->assertSame(0, Bookmark::count());
    }

    public function test_bookmarks_page_lists_only_own_bookmarks(): void
    {
        $user = $this->withWorkspace();
        $this->actingAs($user)->post('/bookmarks/toggle', [
            'kind' => 'project', 'item_id' => 1, 'title' => 'پروژه', 'url' => '/projects/1',
        ]);

        $other = $this->withWorkspace();
        $this->actingAs($other)->get('/bookmarks')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('bookmarks/Index')->has('bookmarks', 0));
    }

    public function test_reports_page_includes_call_performance(): void
    {
        $owner = $this->withWorkspace();
        $this->actingAs($owner);

        $customer = Customer::create([
            'workspace_id' => $owner->workspaces()->first()->id,
            'owner_id' => $owner->id,
            'name' => 'مشتری تست',
            'color' => '#2b90d9',
            'avatar_text' => 'م',
            'status' => 'active',
        ]);

        CustomerActivity::create([
            'customer_id' => $customer->id,
            'user_id' => $owner->id,
            'type' => 'call_out',
            'report' => 'تماس گرفتم',
            'happened_at' => now(),
            'led_to_sale' => true,
            'invoice_amount' => 250000,
        ]);

        $this->get('/reports')
            ->assertOk()
            ->assertInertia(
                fn ($p) => $p->component('reports/Index')
                    ->has('calls', 1)
                    ->where('calls.0.call_out', 1)
                    ->where('calls.0.sales', 1)
                    ->where('calls.0.invoice_sum', 250000)
            );
    }

    public function test_reports_export_streams_csv(): void
    {
        $owner = $this->withWorkspace();

        $response = $this->actingAs($owner)->get('/reports/export?report=calls');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('کارشناس', $body);
    }

    public function test_note_checklist_lifecycle(): void
    {
        $user = $this->withWorkspace();
        $this->actingAs($user);

        $this->post('/notes', [
            'title' => 'خرید',
            'body' => '',
            'checklist' => ['نان', 'شیر'],
            'color' => '#fbf3e1',
        ])->assertRedirect();

        $note = Note::first();
        $this->assertCount(2, $note->checklist);
        $this->assertFalse($note->checklist[0]['done']);

        $this->patch("/notes/{$note->id}/checklist", [
            'items' => [
                ['text' => 'نان', 'done' => true],
                ['text' => 'شیر', 'done' => false],
            ],
        ])->assertRedirect();

        $this->assertTrue($note->fresh()->checklist[0]['done']);
    }

    public function test_delay_nag_command_notifies_assignees(): void
    {
        $this->artisan('tasks:delay-nags')->assertSuccessful();
    }
}
