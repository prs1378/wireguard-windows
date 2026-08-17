<?php

namespace App\Http\Controllers;

use App\Actions\Projects\CreateProject;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $projects = Project::query()
            ->where('is_archived', false)
            // Workspace owner/admins see every project; others only their own.
            ->unless(
                Gate::allows('manage', app('workspace')),
                fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('members', fn ($m) => $m->where('user_id', $request->user()->id))
                    // The creator always sees their own project, even if the
                    // membership row is somehow missing.
                    ->orWhere('created_by', $request->user()->id)),
            )
            ->with('members.user')
            ->withCount('tasks')
            ->withCount(['tasks as tasks_done_count' => fn ($q) => $q->whereNotNull('completed_at')])
            ->withSum('tasks as tasks_weight_sum', 'weight')
            ->withSum(['tasks as tasks_done_weight_sum' => fn ($q) => $q->whereNotNull('completed_at')], 'weight')
            ->withCount([
                'tasks as my_tasks_count' => fn ($q) => $q
                    ->whereHas('assignees', fn ($a) => $a->whereKey($request->user()->id)),
                'tasks as my_tasks_done_count' => fn ($q) => $q
                    ->whereNotNull('completed_at')
                    ->whereHas('assignees', fn ($a) => $a->whereKey($request->user()->id)),
            ])
            ->addSelect([
                'last_done_at' => Task::query()
                    ->withoutGlobalScope('workspace')
                    ->select('completed_at')
                    ->whereColumn('project_id', 'projects.id')
                    ->whereNotNull('completed_at')
                    ->latest('completed_at')
                    ->limit(1),
            ])
            ->orderBy('name')
            ->get();

        return Inertia::render('projects/Index', [
            'projects' => ProjectResource::collection($projects),
        ]);
    }

    public function store(StoreProjectRequest $request, CreateProject $action): RedirectResponse
    {
        $project = $action->handle(app('workspace'), $request->user(), $request->validated());

        return to_route('projects.show', $project)->with('success', 'پروژه «'.$project->name.'» ساخته شد.');
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $filter = $request->string('filter', 'open')->toString();

        $tasks = $project->tasks()
            ->when($filter === 'open', fn ($q) => $q->open())
            ->when($filter === 'done', fn ($q) => $q->completed())
            ->with(['assignees', 'labels', 'comments.user'])
            ->withCount(['checklistItems', 'comments', 'attachments'])
            ->withCount(['checklistItems as checklist_items_done_count' => fn ($q) => $q->where('is_done', true)])
            ->orderByRaw('completed_at is null desc')
            ->orderBy('position')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('projects/Show', [
            'project' => ProjectResource::make($project->load(['members.user', 'boardColumns'])),
            'tasks' => TaskResource::collection($tasks),
            'filter' => $filter,
            'canUpdate' => Gate::allows('update', $project),
            'stats' => app(ProjectStatsService::class)->forProject($project, $request->user()),
        ]);
    }

    public function update(StoreProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update($request->safe()->only(['name', 'color', 'avatar_text', 'description']));

        return back();
    }

    public function archive(Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update(['is_archived' => true]);

        return to_route('projects.index');
    }
}
