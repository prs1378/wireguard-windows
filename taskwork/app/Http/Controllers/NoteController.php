<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        $notes = Note::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'checklist' => $n->checklist ?? [],
                'color' => $n->color,
                'is_pinned' => $n->is_pinned,
                'time' => Jalali::relative($n->created_at),
            ]);

        return Inertia::render('notes/Index', ['notes' => $notes]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['nullable', 'required_without:checklist', 'string', 'max:5000'],
            'checklist' => ['nullable', 'array', 'max:50'],
            'checklist.*' => ['string', 'max:190'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        Note::create([
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'] ?? '',
            'checklist' => collect($validated['checklist'] ?? [])
                ->map(fn ($text) => ['text' => $text, 'done' => false])
                ->values()
                ->all(),
            'color' => $validated['color'],
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'یادداشت ذخیره شد.');
    }

    /** Replace the note's checklist (add/toggle/remove from the card). */
    public function updateChecklist(Request $request, Note $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'items' => ['present', 'array', 'max:50'],
            'items.*.text' => ['required', 'string', 'max:190'],
            'items.*.done' => ['required', 'boolean'],
        ]);

        $note->update(['checklist' => $validated['items']]);

        return back();
    }

    public function togglePin(Request $request, Note $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 403);
        $note->update(['is_pinned' => ! $note->is_pinned]);

        return back();
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 403);
        $note->delete();

        return back();
    }
}
