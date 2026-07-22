<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:20480'], // 20MB per spec §8.3
        ]);

        foreach ($request->file('files', []) as $file) {
            $task->attachments()->create([
                'uploader_id' => $request->user()->id,
                'disk' => 'public',
                'path' => $file->store('attachments', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize() ?: 0,
            ]);
        }

        return back();
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $attachable = $this->resolveAttachable($attachment);

        if ($attachable instanceof Task) {
            Gate::authorize('view', $attachable);
        } else {
            abort_unless($attachable !== null, 404);
        }

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $attachable = $this->resolveAttachable($attachment);

        abort_unless($attachable instanceof Task, 404);
        Gate::authorize('update', $attachable);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return back();
    }

    /**
     * Resolve the owning model outside tenant scopes; authorization decides
     * access, so cross-workspace requests must reach the policy (403, not 404).
     */
    private function resolveAttachable(Attachment $attachment): mixed
    {
        if ($attachment->attachable_type === Task::class) {
            return Task::withoutGlobalScope('workspace')->find($attachment->attachable_id);
        }

        return $attachment->attachable;
    }
}
