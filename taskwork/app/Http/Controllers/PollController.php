<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\PollVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless(
            $conversation->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'options' => ['required', 'array', 'min:2', 'max:9'],
            'options.*' => ['string', 'max:190'],
        ]);

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'type' => 'poll',
            'body' => $validated['question'],
            'meta' => ['options' => array_values($validated['options'])],
        ]);

        $message->load('user');
        broadcast(new MessageSent($message, MessageResource::make($message)->resolve($request)))->toOthers();

        return back();
    }

    public function vote(Request $request, Conversation $conversation, int $message): RedirectResponse
    {
        abort_unless(
            $conversation->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $msg = $conversation->messages()->where('type', 'poll')->findOrFail($message);

        $validated = $request->validate([
            'option_index' => ['required', 'integer', 'min:0', 'max:'.(count($msg->meta['options'] ?? []) - 1)],
        ]);

        PollVote::updateOrCreate(
            ['message_id' => $msg->id, 'user_id' => $request->user()->id],
            ['option_index' => $validated['option_index']],
        );

        return back();
    }
}
