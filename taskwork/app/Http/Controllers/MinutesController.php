<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * «+ صورتجلسه»: a pinned system message on the project conversation.
 */
class MinutesController extends Controller
{
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless(
            $conversation->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'type' => 'system',
            'body' => 'صورتجلسه: '.$validated['body'],
        ]);

        $conversation->update(['pinned_message_id' => $message->id]);

        $message->load('user');
        broadcast(new MessageSent($message, MessageResource::make($message)->resolve($request)))->toOthers();

        return back();
    }
}
