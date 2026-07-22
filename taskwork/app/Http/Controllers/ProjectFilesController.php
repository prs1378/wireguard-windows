<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Support\Jalali;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * «مشاهده فایل‌ها»: every attachment across the project's tasks.
 */
class ProjectFilesController extends Controller
{
    public function __invoke(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $taskIds = $project->tasks()->withTrashed()->pluck('id');

        $files = Attachment::query()
            ->where('attachable_type', Task::class)
            ->whereIn('attachable_id', $taskIds)
            ->with('uploader:id,name')
            ->latest('id')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'original_name' => $a->original_name,
                'mime' => $a->mime,
                'size' => $a->size,
                'uploader' => $a->uploader?->name,
                'time' => Jalali::relative($a->created_at),
                'url' => route('attachments.download', $a->id),
            ]);

        return response()->json($files);
    }
}
