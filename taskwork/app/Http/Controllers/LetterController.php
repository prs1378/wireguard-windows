<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\User;
use App\Notifications\LetterReceived;
use App\Support\Jalali;
use Hekmatinasser\Verta\Verta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LetterController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $brief = fn ($l, $direction) => [
            'id' => $l->id,
            'number' => $l->number,
            'subject' => $l->subject,
            'party' => $direction === 'inbox' ? $l->fromUser?->name : $l->recipients
                ->filter(fn ($r) => $r->kind === 'to')->map(fn ($r) => $r->user?->name)->filter()->implode('، '),
            'date' => Jalali::date($l->created_at),
            'read' => $direction === 'inbox'
                ? $l->recipients->firstWhere('user_id', $user->id)?->read_at !== null
                : true,
        ];

        $inbox = Letter::query()
            ->where('status', 'sent')
            ->whereHas('recipients', fn ($q) => $q->where('user_id', $user->id))
            ->with(['fromUser:id,name', 'recipients.user:id,name,avatar,avatar_color'])
            ->latest('id')->get()
            ->map(fn ($l) => $brief($l, 'inbox'));

        $sent = Letter::query()
            ->where('from_user_id', $user->id)
            ->with(['fromUser:id,name', 'recipients.user:id,name,avatar,avatar_color'])
            ->latest('id')->get()
            ->map(fn ($l) => $brief($l, 'sent'));

        return Inertia::render('letters/Index', ['inbox' => $inbox, 'sent' => $sent]);
    }

    public function show(Request $request, Letter $letter): mixed
    {
        $user = $request->user();
        $isRecipient = $letter->recipients()->where('user_id', $user->id)->exists();
        abort_unless($isRecipient || $letter->from_user_id === $user->id, 403);

        if ($isRecipient) {
            $letter->recipients()->where('user_id', $user->id)
                ->whereNull('read_at')->update(['read_at' => now()]);
        }

        return response()->json([
            'id' => $letter->id,
            'number' => $letter->number,
            'subject' => $letter->subject,
            'body' => $letter->body,
            'from' => $letter->fromUser?->name,
            'to' => $letter->recipients->filter(fn ($r) => $r->kind === 'to')
                ->map(fn ($r) => $r->user?->name)->filter()->values(),
            'cc' => $letter->recipients->filter(fn ($r) => $r->kind === 'cc')
                ->map(fn ($r) => $r->user?->name)->filter()->values(),
            'date' => Jalali::dateTime($letter->created_at),
            'reply_to_id' => $letter->reply_to_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:50000'],
            'to_ids' => ['required', 'array', 'min:1'],
            'to_ids.*' => ['integer', 'exists:users,id'],
            'cc_ids' => ['array'],
            'cc_ids.*' => ['integer', 'exists:users,id'],
            'reply_to_id' => ['nullable', 'integer', 'exists:letters,id'],
            'forwarded_from_id' => ['nullable', 'integer', 'exists:letters,id'],
        ]);

        $workspace = app('workspace');
        $user = $request->user();

        DB::transaction(function () use ($validated, $workspace, $user) {
            // Yearly Jalali serial: «۱۴۰۵/۱۲۶».
            $year = (int) Verta::now()->format('Y');

            $seq = (int) Letter::withoutGlobalScope('workspace')
                ->where('workspace_id', $workspace->id)
                ->where('year_jalali', $year)
                ->lockForUpdate()
                ->max('seq') + 1;

            $letter = Letter::create([
                'workspace_id' => $workspace->id,
                'number' => "{$year}/{$seq}",
                'year_jalali' => $year,
                'seq' => $seq,
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'from_user_id' => $user->id,
                'reply_to_id' => $validated['reply_to_id'] ?? null,
                'forwarded_from_id' => $validated['forwarded_from_id'] ?? null,
                'status' => 'sent',
            ]);

            $to = collect($validated['to_ids'])->unique();
            $cc = collect($validated['cc_ids'] ?? [])->unique()->diff($to);

            foreach ($to as $id) {
                $letter->recipients()->create(['user_id' => $id, 'kind' => 'to']);
            }
            foreach ($cc as $id) {
                $letter->recipients()->create(['user_id' => $id, 'kind' => 'cc']);
            }

            User::whereIn('id', $to->merge($cc))->get()
                ->each(fn ($u) => $u->notify(new LetterReceived($letter, $user->name)));
        });

        return back()->with('success', 'نامه ارسال شد.');
    }
}
