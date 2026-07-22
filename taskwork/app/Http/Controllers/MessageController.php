<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Notifications\MentionedInMessage;
use App\Notifications\NewChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $conversation->participants()->where('user_id', $user->id)->exists(),
            403
        );

        $validated = $request->validate([
            'body' => ['required_without:file', 'nullable', 'string', 'max:5000'],
            'reply_to_id' => ['nullable', 'integer', 'exists:messages,id'],
            'file' => ['nullable', 'file', 'max:20480'],
        ]);

        $type = 'text';
        $meta = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $mime = $file->getMimeType() ?? 'application/octet-stream';
            $type = str_starts_with($mime, 'image/') ? 'image'
                : (str_starts_with($mime, 'video/') ? 'video' : 'file');
            $meta = [
                'path' => $file->store('chat', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $mime,
                'size' => $file->getSize() ?: 0,
            ];
        }

        $message = $conversation->messages()->create([
            'user_id' => $user->id,
            'type' => $type,
            'body' => $validated['body'] ?? null,
            'reply_to_id' => $validated['reply_to_id'] ?? null,
            'meta' => $meta,
        ]);

        // Sender has read their own message.
        $conversation->participants()->where('user_id', $user->id)
            ->update(['last_read_message_id' => $message->id]);

        $message->load(['user', 'replyTo.user']);
        broadcast(new MessageSent($message, MessageResource::make($message)->resolve($request)))->toOthers();

        // OS/phone push for everyone else in the conversation (queued).
        $excerpt = str($message->body ?? ($meta['original_name'] ?? 'پیوست'))->limit(80)->toString();
        $conversation->participants()->where('user_id', '!=', $user->id)
            ->with('user')->get()->pluck('user')->filter()
            ->each(fn ($u) => $u->notify(new NewChatMessage($user->name, $excerpt, $conversation->id)));

        // «@نام کامل» mentions notify the named participants.
        if (filled($message->body) && str_contains($message->body, '@')) {
            $title = $conversation->type === 'direct' ? 'گفتگوی خصوصی' : ($conversation->name ?? 'گفتگو');

            $conversation->participants()->where('user_id', '!=', $user->id)
                ->with('user:id,name,avatar,avatar_color')->get()
                ->pluck('user')->filter()
                ->filter(fn ($u) => str_contains($message->body, '@'.$u->name))
                ->each(fn ($u) => $u->notify(new MentionedInMessage($message, $user->name, $title)));
        }

        return back();
    }

    /**
     * Older messages for infinite scroll (JSON).
     */
    public function older(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless(
            $conversation->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $before = $request->integer('before');

        $items = $conversation->messages()
            ->with(['user', 'replyTo.user'])
            ->when($before > 0, fn ($q) => $q->where('id', '<', $before))
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values();

        return response()->json(MessageResource::collection($items)->resolve($request));
    }

    public function download(Request $request, Conversation $conversation, int $message): mixed
    {
        abort_unless(
            $conversation->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $msg = $conversation->messages()->findOrFail($message);
        abort_if($msg->meta === null || ! isset($msg->meta['path']), 404);

        return Storage::disk('public')
            ->download($msg->meta['path'], $msg->meta['original_name'] ?? 'file');
    }
}
