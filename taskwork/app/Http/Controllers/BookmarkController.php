<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookmarkController extends Controller
{
    private const KIND_LABELS = [
        'task' => 'وظیفه',
        'project' => 'پروژه',
        'customer' => 'مشتری',
        'letter' => 'نامه',
        'note' => 'یادداشت',
        'message' => 'پیام',
        'conversation' => 'گفتگو',
    ];

    public function index(Request $request): Response
    {
        $bookmarks = Bookmark::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'kind' => $b->kind,
                'kind_label' => self::KIND_LABELS[$b->kind] ?? $b->kind,
                'title' => $b->title,
                'url' => $b->url,
                'time' => Jalali::relative($b->created_at),
            ]);

        return Inertia::render('bookmarks/Index', ['bookmarks' => $bookmarks]);
    }

    /** Toggle: bookmark if absent, remove if present. */
    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kind' => ['required', 'in:'.implode(',', array_keys(self::KIND_LABELS))],
            'item_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:190'],
            'url' => ['required', 'string', 'max:500'],
        ]);

        $existing = Bookmark::query()
            ->where('user_id', $request->user()->id)
            ->where('kind', $validated['kind'])
            ->where('item_id', $validated['item_id'])
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return back()->with('info', 'نشان برداشته شد.');
        }

        Bookmark::create($validated + ['user_id' => $request->user()->id]);

        return back()->with('success', 'به نشان‌شده‌ها اضافه شد ★');
    }

    public function destroy(Request $request, Bookmark $bookmark): RedirectResponse
    {
        abort_unless($bookmark->user_id === $request->user()->id, 403);
        $bookmark->delete();

        return back()->with('info', 'نشان برداشته شد.');
    }
}
