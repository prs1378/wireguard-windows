<?php

namespace App\Http\Controllers;

use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BoardColumnController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $project->boardColumns()->create([
            'title' => $validated['title'],
            'color' => $validated['color'] ?? '#5d6577',
            'position' => ((int) $project->boardColumns()->max('position')) + 1,
        ]);

        return back();
    }

    public function update(Request $request, BoardColumn $column): RedirectResponse
    {
        Gate::authorize('update', $column->project);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:100'],
            'color' => ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $column->update($validated);

        return back();
    }

    public function destroy(BoardColumn $column): RedirectResponse
    {
        Gate::authorize('update', $column->project);

        abort_if($column->is_default, 403, 'ستون پیش‌فرض قابل حذف نیست.');

        DB::transaction(function () use ($column) {
            $default = $column->project->boardColumns()->where('is_default', true)->first();

            // Cards fall back to the default column instead of getting lost.
            $column->project->tasks()
                ->where('board_column_id', $column->id)
                ->update(['board_column_id' => $default?->id]);

            $column->delete();
        });

        return back();
    }
}
