<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Label;
use App\Models\Project;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    private const COLORS = ['#2b90d9', '#1f9d63', '#e0a020', '#d95a2b', '#7b5cd6', '#d92b7b', '#1a5f96'];

    private const STATUS_LABELS = ['active' => 'فعال', 'pending' => 'در حال مذاکره', 'inactive' => 'غیرفعال'];

    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Customer::query()->visibleTo($user)->with('users:id');

        if (in_array($status = $request->string('status')->toString(), ['active', 'pending', 'inactive'], true)) {
            $query->where('status', $status);
        }

        if (($q = $request->string('q')->trim()->toString()) !== '') {
            $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('contact_name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('mobile', 'like', "%{$q}%"));
        }

        return Inertia::render('customers/Index', [
            'customers' => $query->latest('last_contact_at')->latest('id')->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'avatar_text' => $c->avatar_text,
                    'color' => $c->color,
                    'contact_name' => $c->contact_name,
                    'status' => $c->status,
                    'status_label' => self::STATUS_LABELS[$c->status] ?? $c->status,
                    'tags' => $c->tags ?? [],
                    'contracts_value' => $c->contracts_value,
                    'debt' => $c->debt,
                    'last_contact' => Jalali::relative($c->last_contact_at),
                ]),
            'filters' => ['status' => $status ?: 'all', 'q' => $q],
            'labels' => Label::orderBy('title')->get(['id', 'title', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,pending,inactive'],
            'tags' => ['array', 'max:6'],
            'tags.*' => ['string', 'max:30'],
        ]);

        $customer = Customer::create($validated + [
            'avatar_text' => mb_substr($validated['name'], 0, 2),
            'color' => self::COLORS[Customer::withoutGlobalScope('workspace')->count() % count(self::COLORS)],
            'owner_id' => $request->user()->id,
        ]);

        return to_route('customers.show', $customer)->with('success', 'پرونده مشتری ساخته شد.');
    }

    public function show(Request $request, Customer $customer): Response
    {
        Gate::authorize('view', $customer);
        $user = $request->user();

        $messages = $customer->customerMessages()->with(['user:id,name,avatar,avatar_color', 'task:id,title'])->get()
            ->map(fn ($m) => [
                'kind' => 'message',
                'id' => 'm'.$m->id,
                'body' => $m->body,
                'task' => $m->task?->only('id', 'title'),
                'user' => $m->user === null ? null : [
                    'id' => $m->user->id,
                    'name' => $m->user->name,
                    'initials' => $m->user->initials(),
                    'avatar_url' => $m->user->avatarUrl(),
                    'avatar_color' => $m->user->avatar_color,
                ],
                'time' => Jalali::time($m->created_at),
                'day_label' => Jalali::dayLabel($m->created_at),
                'date_key' => $m->created_at->toDateString(),
                'sort' => $m->created_at->timestamp,
            ]);

        $activities = $customer->customerActivities()->with('user:id,name,avatar,avatar_color')->get()
            ->map(fn ($a) => [
                'kind' => 'activity',
                'id' => 'a'.$a->id,
                'type' => $a->type,
                'type_label' => ['call_in' => 'تماس ورودی', 'call_out' => 'تماس خروجی', 'meeting' => 'جلسه', 'note' => 'یادداشت'][$a->type] ?? $a->type,
                'report' => $a->report,
                'led_to_sale' => (bool) $a->led_to_sale,
                'invoice_amount' => $a->invoice_amount,
                'invoice_date' => Jalali::date($a->invoice_date),
                'user' => $a->user === null ? null : [
                    'id' => $a->user->id,
                    'name' => $a->user->name,
                    'initials' => $a->user->initials(),
                    'avatar_url' => $a->user->avatarUrl(),
                    'avatar_color' => $a->user->avatar_color,
                ],
                'time' => Jalali::time($a->created_at),
                'day_label' => Jalali::dayLabel($a->created_at),
                'date_key' => $a->created_at->toDateString(),
                'sort' => $a->created_at->timestamp,
            ]);

        $projects = Project::query()
            ->where('is_archived', false)
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->with(['boardColumns' => fn ($q) => $q->orderBy('position')])
            ->orderBy('name')->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'color' => $p->color,
                'default_column_id' => $p->boardColumns->firstWhere('is_default', true)?->id,
            ]);

        return Inertia::render('customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'avatar_text' => $customer->avatar_text,
                'color' => $customer->color,
                'contact_name' => $customer->contact_name,
                'phone' => $customer->phone,
                'mobile' => $customer->mobile,
                'website' => $customer->website,
                'email' => $customer->email,
                'address' => $customer->address,
                'status' => $customer->status,
                'status_label' => self::STATUS_LABELS[$customer->status] ?? $customer->status,
                'tags' => $customer->tags ?? [],
                'contracts_value' => $customer->contracts_value,
                'debt' => $customer->debt,
                'last_contact' => Jalali::relative($customer->last_contact_at),
                'owner' => $customer->owner === null ? null : [
                    'id' => $customer->owner->id,
                    'name' => $customer->owner->name,
                    'initials' => $customer->owner->initials(),
                    'avatar_url' => $customer->owner->avatarUrl(),
                    'avatar_color' => $customer->owner->avatar_color,
                ],
                'access_ids' => $customer->users()->pluck('users.id'),
            ],
            'timeline' => $messages->concat($activities)->sortBy('sort')->values(),
            'cheques' => $customer->cheques()->orderBy('due_date')->get()
                ->map(fn ($ch) => [
                    'id' => $ch->id,
                    'amount' => $ch->amount,
                    'due_date' => $ch->due_date->toDateString(),
                    'due_date_jalali' => Jalali::date($ch->due_date),
                    'status' => $ch->status,
                    'description' => $ch->description,
                ]),
            'projects' => $projects,
            'labels' => Label::orderBy('title')->get(['id', 'title', 'color']),
            'canUpdate' => Gate::allows('update', $customer),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,pending,inactive'],
            'debt' => ['nullable', 'integer', 'min:0'],
            'tags' => ['array', 'max:6'],
            'tags.*' => ['string', 'max:30'],
            'access_ids' => ['array'],
            'access_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $customer->update(collect($validated)->except('access_ids')->all()
            + ['avatar_text' => mb_substr($validated['name'], 0, 2)]);

        if ($request->has('access_ids')) {
            // The file owner keeps access implicitly through the policy.
            $memberIds = app('workspace')->members()->pluck('user_id');
            $customer->users()->sync(collect($validated['access_ids'] ?? [])->intersect($memberIds)->values());
        }

        return back();
    }
}
