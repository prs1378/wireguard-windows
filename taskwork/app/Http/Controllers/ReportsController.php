<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function __invoke(Request $request, ProjectStatsService $stats): Response
    {
        Gate::authorize('manage', app('workspace'));

        $cards = [
            'total' => Task::count(),
            'done' => Task::completed()->count(),
            'open' => Task::open()->count(),
            'delayed' => Task::delayed()->count(),
        ];

        $members = app('workspace')->members()->with('user')->get()
            ->filter(fn ($m) => $m->user !== null)
            ->map(function ($m) {
                $base = Task::assignedTo($m->user);

                return [
                    'name' => $m->user->name,
                    'initials' => $m->user->initials(),
                    'avatar_url' => $m->user->avatarUrl(),
                    'avatar_color' => $m->user->avatar_color,
                    'job_title' => $m->job_title,
                    'done' => (clone $base)->completed()->count(),
                    'open' => (clone $base)->open()->count(),
                    'delayed' => (clone $base)->delayed()->count(),
                ];
            })
            ->sortByDesc('done')
            ->values();

        $projects = Project::where('is_archived', false)->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'color' => $p->color,
                'percent' => $stats->weightedPercent($p),
            ]);

        return Inertia::render('reports/Index', compact('cards', 'members', 'projects'));
    }
}
