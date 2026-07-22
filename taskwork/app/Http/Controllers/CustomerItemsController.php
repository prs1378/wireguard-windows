<?php

namespace App\Http\Controllers;

use App\Models\Cheque;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Timeline items of a customer file: call reports («گزارش تماس»),
 * chat-style messages, and cheques («چک‌ها»).
 */
class CustomerItemsController extends Controller
{
    public function storeActivity(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $validated = $request->validate([
            'type' => ['required', 'in:call_in,call_out,meeting,note'],
            'report' => ['required', 'string', 'max:5000'],
            'led_to_sale' => ['boolean'],
            'invoice_amount' => ['nullable', 'required_if:led_to_sale,true', 'integer', 'min:0'],
            'invoice_date' => ['nullable', 'date'],
        ]);

        $ledToSale = (bool) ($validated['led_to_sale'] ?? false);

        $customer->customerActivities()->create([
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'report' => $validated['report'],
            'happened_at' => now(),
            'led_to_sale' => $ledToSale,
            'invoice_amount' => $ledToSale ? ($validated['invoice_amount'] ?? null) : null,
            'invoice_date' => $ledToSale ? ($validated['invoice_date'] ?? null) : null,
        ]);

        $customer->update([
            'last_contact_at' => now(),
            'contracts_value' => $customer->contracts_value + ($ledToSale ? (int) ($validated['invoice_amount'] ?? 0) : 0),
        ]);

        return back();
    }

    public function storeMessage(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
        ]);

        $customer->customerMessages()->create($validated + ['user_id' => $request->user()->id]);

        return back();
    }

    public function storeCheque(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $customer->cheques()->create($validated);

        return back();
    }

    public function updateCheque(Request $request, Cheque $cheque): RedirectResponse
    {
        Gate::authorize('view', $this->chequeCustomer($cheque));

        $validated = $request->validate([
            'status' => ['required', 'in:pending,passed,bounced'],
        ]);

        $cheque->update($validated);

        return back();
    }

    public function destroyCheque(Request $request, Cheque $cheque): RedirectResponse
    {
        Gate::authorize('update', $this->chequeCustomer($cheque));

        $cheque->delete();

        return back();
    }

    /**
     * Cheques are scoped through their customer; resolve it without the
     * workspace global scope so cross-workspace access hits the policy
     * (403) instead of a null customer.
     */
    private function chequeCustomer(Cheque $cheque): Customer
    {
        return Customer::withoutGlobalScope('workspace')->findOrFail($cheque->customer_id);
    }
}
