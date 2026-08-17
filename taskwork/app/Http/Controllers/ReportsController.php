<?php

namespace App\Http\Controllers;

use App\Models\CustomerActivity;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectStatsService;
use App\Support\Jalali;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(Request $request, ProjectStatsService $stats): Response
    {
        Gate::authorize('manage', app('workspace'));

        [$from, $to] = $this->callRange($request);

        $cards = [
            'total' => Task::count(),
            'done' => Task::completed()->count(),
            'open' => Task::open()->count(),
            'delayed' => Task::delayed()->count(),
        ];

        $projects = Project::where('is_archived', false)->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'color' => $p->color,
                'percent' => $stats->weightedPercent($p),
            ]);

        return Inertia::render('reports/Index', [
            'cards' => $cards,
            'members' => $this->memberRows(),
            'projects' => $projects,
            'calls' => $this->callRows($from, $to),
            'callFilters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'from_fa' => Jalali::date($from),
                'to_fa' => Jalali::date($to),
            ],
        ]);
    }

    /** CSV export («گزارش بگیره نه فقط نشون بده») — ?report=members|calls */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('manage', app('workspace'));

        $report = $request->string('report', 'members')->toString();
        [$from, $to] = $this->callRange($request);

        if ($report === 'calls') {
            $filename = 'call-report-'.$from->toDateString().'_'.$to->toDateString().'.csv';
            $header = ['کارشناس', 'تماس ورودی', 'تماس خروجی', 'جلسه حضوری', 'یادداشت', 'مجموع فعالیت', 'منجر به فروش', 'جمع فاکتور (تومان)'];
            $rows = $this->callRows($from, $to)->map(fn ($r) => [
                $r['name'], $r['call_in'], $r['call_out'], $r['meeting'], $r['note'], $r['total'], $r['sales'], $r['invoice_sum'],
            ]);
        } else {
            $filename = 'members-report-'.now()->toDateString().'.csv';
            $header = ['عضو', 'سمت', 'انجام شده', 'باز', 'دارای تاخیر'];
            $rows = $this->memberRows()->map(fn ($r) => [
                $r['name'], $r['job_title'] ?? '—', $r['done'], $r['open'], $r['delayed'],
            ]);
        }

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens the Persian text correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function callRange(Request $request): array
    {
        $from = $request->filled('from')
            ? rescue(fn () => Carbon::parse($request->string('from')->toString())->startOfDay(), report: false)
            : null;
        $to = $request->filled('to')
            ? rescue(fn () => Carbon::parse($request->string('to')->toString())->endOfDay(), report: false)
            : null;

        $to = $to ?? now()->endOfDay();
        $from = $from ?? $to->copy()->subDays(29)->startOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function memberRows()
    {
        return app('workspace')->members()->with('user')->get()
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
    }

    /** Per-agent CRM call performance inside the range («گزارش عملکرد کارشناس فروش»). */
    private function callRows(Carbon $from, Carbon $to)
    {
        return CustomerActivity::query()
            // Customer carries the workspace global scope, so this confines
            // the report to the current workspace's customers.
            ->whereHas('customer')
            ->whereBetween('happened_at', [$from, $to])
            ->with('user:id,name,avatar,avatar_color')
            ->get()
            ->groupBy('user_id')
            ->map(function ($acts) {
                $user = $acts->first()->user;

                return [
                    'name' => $user?->name ?? '—',
                    'initials' => $user?->initials() ?? '؟',
                    'avatar_url' => $user?->avatarUrl(),
                    'avatar_color' => $user?->avatar_color,
                    'call_in' => $acts->where('type', 'call_in')->count(),
                    'call_out' => $acts->where('type', 'call_out')->count(),
                    'meeting' => $acts->where('type', 'meeting')->count(),
                    'note' => $acts->where('type', 'note')->count(),
                    'total' => $acts->count(),
                    'sales' => $acts->where('led_to_sale', true)->count(),
                    'invoice_sum' => (int) $acts->where('led_to_sale', true)->sum('invoice_amount'),
                ];
            })
            ->sortByDesc('total')
            ->values();
    }
}
