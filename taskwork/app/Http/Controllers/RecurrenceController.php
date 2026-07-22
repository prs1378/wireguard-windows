<?php

namespace App\Http\Controllers;

use App\Models\BoardColumn;
use App\Models\TaskRecurrence;
use App\Support\Jalali;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class RecurrenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = TaskRecurrence::query()
            ->where('created_by', $request->user()->id)
            ->with('project:id,name,color')
            ->latest('id')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'frequency' => $r->frequency,
                'time' => $r->time instanceof Carbon ? $r->time->format('H:i') : substr((string) $r->time, 0, 5),
                'day_of_month' => $r->day_of_month,
                'is_active' => $r->is_active,
                'next_run_jalali' => Jalali::date(Carbon::parse($r->next_run_at)),
                'project' => $r->project?->only(['id', 'name', 'color']),
                'assignees_count' => count($r->assignee_ids ?? []),
            ]);

        return response()->json($items);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'weight' => ['nullable', 'integer', 'between:1,5'],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'time' => ['required', 'date_format:H:i'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'assignee_ids' => ['array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $assignees = collect($validated['assignee_ids'] ?? [])->unique()->values();

        TaskRecurrence::create([
            'workspace_id' => app('workspace')->id,
            'project_id' => $validated['project_id'] ?? null,
            'board_column_id' => $validated['project_id'] !== null
                ? BoardColumn::where('project_id', $validated['project_id'])->where('is_default', true)->value('id')
                : null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'weight' => $validated['weight'] ?? 1,
            'assignee_ids' => $assignees->isEmpty() ? [$request->user()->id] : $assignees->all(),
            'frequency' => $validated['frequency'],
            'time' => $validated['time'],
            'day_of_month' => $validated['frequency'] === 'monthly' ? ($validated['day_of_month'] ?? 1) : null,
            'next_run_at' => today()->addDay(),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return back();
    }

    public function toggle(Request $request, TaskRecurrence $recurrence): RedirectResponse
    {
        abort_unless($recurrence->created_by === $request->user()->id, 403);
        $recurrence->update(['is_active' => ! $recurrence->is_active]);

        return back();
    }

    public function destroy(Request $request, TaskRecurrence $recurrence): RedirectResponse
    {
        abort_unless($recurrence->created_by === $request->user()->id, 403);
        $recurrence->delete();

        return back();
    }
}
