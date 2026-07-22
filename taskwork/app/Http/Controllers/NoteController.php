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
            'body' => ['required', 'string', 'max:5000'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        Note::create($validated + ['user_id' => $request->user()->id]);

        return back()->with('success', 'یادداشت ذخیره شد.');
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
