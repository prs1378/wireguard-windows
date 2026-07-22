<?php

namespace App\Http\Controllers;

use App\Models\Label;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        Label::firstOrCreate(
            ['workspace_id' => app('workspace')->id, 'title' => $validated['title']],
            ['color' => $validated['color'] ?? '#2b90d9'],
        );

        return back();
    }

    public function destroy(Label $label): RedirectResponse
    {
        $label->tasks()->detach();
        $label->delete();

        return back();
    }
}
