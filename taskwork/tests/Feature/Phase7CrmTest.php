<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7CrmTest extends TestCase
{
    use RefreshDatabase;

    /** owner + a plain member with NO access + a member granted access. */
    private function crmWorkspace(): array
    {
        $owner = $this->withWorkspace();
        $workspace = $owner->workspaces->first();

        $granted = User::factory()->create();
        $outsider = User::factory()->create();
        $workspace->members()->create(['user_id' => $granted->id, 'role' => 'member']);
        $workspace->members()->create(['user_id' => $outsider->id, 'role' => 'member']);

        return [$owner, $granted, $outsider, $workspace];
    }

    public function test_customer_acl_hides_files_from_unlisted_members(): void
    {
        [$owner, $granted, $outsider] = $this->crmWorkspace();

        $this->actingAs($owner)->post('/customers', [
            'name' => 'شرکت آریا تجارت',
            'contact_name' => 'آقای محمدی',
            'status' => 'pending',
            'tags' => ['عمده'],
        ])->assertRedirect();

        $customer = Customer::withoutGlobalScopes()->firstWhere('name', 'شرکت آریا تجارت');
        $this->assertSame($owner->id, $customer->owner_id);

        // Grant access to one member only.
        $this->actingAs($owner)->patch("/customers/{$customer->id}", [
            'name' => $customer->name,
            'status' => 'pending',
            'access_ids' => [$granted->id],
        ])->assertRedirect();

        // Owner + granted see it; the unlisted member gets 403 and an empty list.
        $this->actingAs($owner)->get("/customers/{$customer->id}")->assertOk();
        $this->actingAs($granted)->get("/customers/{$customer->id}")->assertOk();
        $this->actingAs($outsider)->get("/customers/{$customer->id}")->assertForbidden();

        $this->actingAs($outsider)->get('/customers')
            ->assertInertia(fn ($page) => $page->component('customers/Index')->has('customers', 0));
        $this->actingAs($granted)->get('/customers')
            ->assertInertia(fn ($page) => $page->has('customers', 1));

        // Only managers/file owner may edit; granted viewer cannot.
        $this->actingAs($granted)->patch("/customers/{$customer->id}", [
            'name' => 'دستکاری', 'status' => 'active',
        ])->assertForbidden();
    }

    public function test_call_report_with_led_to_sale_updates_value_and_last_contact(): void
    {
        [$owner] = $this->crmWorkspace();

        $this->actingAs($owner)->post('/customers', ['name' => 'پخش تبریز', 'status' => 'active']);
        $customer = Customer::withoutGlobalScopes()->firstWhere('name', 'پخش تبریز');

        // A led-to-sale report requires an invoice amount.
        $this->actingAs($owner)->post("/customers/{$customer->id}/activities", [
            'type' => 'call_out', 'report' => 'فروخته شد', 'led_to_sale' => true,
        ])->assertSessionHasErrors('invoice_amount');

        $this->actingAs($owner)->post("/customers/{$customer->id}/activities", [
            'type' => 'call_out',
            'report' => 'توافق نهایی انجام شد.',
            'led_to_sale' => true,
            'invoice_amount' => 25_000_000,
            'invoice_date' => today()->toDateString(),
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame(25_000_000, $customer->contracts_value);
        $this->assertNotNull($customer->last_contact_at);
        $this->assertTrue((bool) $customer->customerActivities()->first()->led_to_sale);

        // A plain call must not bump the contracts value.
        $this->actingAs($owner)->post("/customers/{$customer->id}/activities", [
            'type' => 'call_in', 'report' => 'پیگیری ساده.',
        ]);
        $this->assertSame(25_000_000, $customer->fresh()->contracts_value);
    }

    public function test_cheques_lifecycle_and_timeline_messages(): void
    {
        [$owner, $granted] = $this->crmWorkspace();

        $this->actingAs($owner)->post('/customers', ['name' => 'فروشگاه مرکزی', 'status' => 'active']);
        $customer = Customer::withoutGlobalScopes()->firstWhere('name', 'فروشگاه مرکزی');
        $this->actingAs($owner)->patch("/customers/{$customer->id}", [
            'name' => $customer->name, 'status' => 'active', 'debt' => 12_000_000,
            'access_ids' => [$granted->id],
        ]);
        $this->assertSame(12_000_000, $customer->fresh()->debt);

        $this->actingAs($granted)->post("/customers/{$customer->id}/cheques", [
            'amount' => 12_000_000,
            'due_date' => today()->addDays(30)->toDateString(),
            'description' => 'چک تسویه',
        ])->assertRedirect();

        $cheque = $customer->cheques()->first();
        $this->assertSame('pending', $cheque->status);

        $this->actingAs($granted)->patch("/cheques/{$cheque->id}", ['status' => 'passed'])->assertRedirect();
        $this->assertSame('passed', $cheque->fresh()->status);

        // Deleting cheques is manager/file-owner only.
        $this->actingAs($granted)->delete("/cheques/{$cheque->id}")->assertForbidden();
        $this->actingAs($owner)->delete("/cheques/{$cheque->id}")->assertRedirect();
        $this->assertSame(0, $customer->cheques()->count());

        // Timeline messages land on the file page for everyone with access.
        $this->actingAs($granted)->post("/customers/{$customer->id}/messages", ['body' => 'پرداخت انجام شد.']);
        $this->actingAs($owner)->get("/customers/{$customer->id}")
            ->assertInertia(fn ($page) => $page->component('customers/Show')
                ->has('timeline', 1)
                ->where('timeline.0.body', 'پرداخت انجام شد.')
                ->where('customer.debt', 12_000_000));
    }

    public function test_workspace_admin_sees_every_file_without_explicit_access(): void
    {
        [$owner, , , $workspace] = $this->crmWorkspace();

        $admin = User::factory()->create();
        $workspace->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

        $this->actingAs($owner)->post('/customers', ['name' => 'گروه البرز', 'status' => 'pending']);
        $customer = Customer::withoutGlobalScopes()->firstWhere('name', 'گروه البرز');

        $this->actingAs($admin)->get("/customers/{$customer->id}")->assertOk();
        $this->actingAs($admin)->get('/customers')
            ->assertInertia(fn ($page) => $page->has('customers', 1));

        // Cross-workspace isolation: a stranger workspace owner cannot reach it.
        $stranger = $this->withWorkspace();
        $this->actingAs($stranger)->get("/customers/{$customer->id}")->assertForbidden();
    }
}
