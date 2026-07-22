<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('workspaces/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspace = DB::transaction(function () use ($validated, $request) {
            $workspace = Workspace::create([
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($validated['name']),
                'owner_id' => $request->user()->id,
            ]);

            $workspace->members()->create([
                'user_id' => $request->user()->id,
                'role' => 'owner',
            ]);

            return $workspace;
        });

        $request->session()->put('current_workspace_id', $workspace->id);

        return to_route('dashboard');
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless(
            $workspace->members()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $request->session()->put('current_workspace_id', $workspace->id);

        return to_route('dashboard');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;

        for ($i = 2; Workspace::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
