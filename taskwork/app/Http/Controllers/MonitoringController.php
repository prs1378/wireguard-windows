<?php

namespace App\Http\Controllers;

use App\Models\PresenceSession;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectStatsService;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function __invoke(Request $request, ProjectStatsService $stats): Response
    {
        Gate::authorize('manage', app('workspace'));

        $projects = Project::where('is_archived', false)->get()
            ->map(function ($p) use ($stats, $request) {
                $s = $stats->forProject($p, $request->user());

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'color' => $p->color,
                    'avatar_text' => $p->avatar_text,
                    'segments' => $s['overall'],
                    'delayed_count' => $p->tasks()->delayed()->count(),
                ];
            });

        // Per-member task progress («روند پیشرفت») — live, updates as tasks tick.
        $memberProgress = app('workspace')->members()->with('user')->get()
            ->filter(fn ($m) => $m->user !== null)
            ->map(function ($m) {
                $base = Task::assignedTo($m->user);

                $done = (clone $base)->completed()->count();
                $open = (clone $base)->open()->count();
                $delayed = (clone $base)->delayed()->count();
                $total = $done + $open;

                return [
                    'name' => $m->user->name,
                    'initials' => $m->user->initials(),
                    'avatar_url' => $m->user->avatarUrl(),
                    'avatar_color' => $m->user->avatar_color,
                    'done' => $done,
                    'open' => $open,
                    'delayed' => $delayed,
                    'total' => $total,
                    'percent' => $total === 0 ? 0 : (int) round(($done / $total) * 100),
                ];
            })
            ->sortByDesc('percent')
            ->values();

        // Today's presence spans per member (8:00–17:00 window in the UI).
        $sessions = PresenceSession::whereDate('started_at', today())->get()->groupBy('user_id');

        $presence = app('workspace')->members()->with('user')->get()
            ->filter(fn ($m) => $m->user !== null)
            ->map(fn ($m) => [
                'name' => $m->user->name,
                'initials' => $m->user->initials(),
                'avatar_url' => $m->user->avatarUrl(),
                'avatar_color' => $m->user->avatar_color,
                'online' => $m->user->last_seen_at !== null && $m->user->last_seen_at->gt(now()->subMinutes(2)),
                'last_seen' => Jalali::relative($m->user->last_seen_at),
                'spans' => ($sessions[$m->user->id] ?? collect())->map(fn ($s) => [
                    'from' => $s->started_at->format('H:i'),
                    'to' => ($s->ended_at ?? now())->format('H:i'),
                    'from_h' => $s->started_at->hour + $s->started_at->minute / 60,
                    'to_h' => ($s->ended_at ?? now())->hour + ($s->ended_at ?? now())->minute / 60,
                ])->values(),
            ])
            ->values();

        return Inertia::render('monitoring/Index', compact('projects', 'presence', 'memberProgress'));
    }
}
