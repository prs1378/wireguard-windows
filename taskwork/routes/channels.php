<?php

use App\Models\Conversation;
use App\Models\Project;
use Illuminate\Support\Facades\Broadcast;

/*
 * Spec §7 channel map.
 */

// Presence: online members panel («همکارانم»).
Broadcast::channel('workspace.{id}', function ($user, $id) {
    return $user->workspaces()->whereKey($id)->exists()
        ? [
            'id' => $user->id,
            'name' => $user->name,
            'initials' => $user->initials(),
            'avatar_color' => $user->avatar_color,
        ]
        : false;
});

// Private per-user: notifications + badge sync.
Broadcast::channel('user.{id}', fn ($user, $id) => (int) $user->id === (int) $id);

// Private per-conversation: messages, read receipts, typing whispers.
Broadcast::channel('conversation.{id}', function ($user, $id) {
    return Conversation::withoutGlobalScopes()
        ->whereKey($id)
        ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
        ->exists();
});

// Private per-project: live board/list sync.
Broadcast::channel('project.{id}', function ($user, $id) {
    return Project::withoutGlobalScopes()
        ->whereKey($id)
        ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
        ->exists();
});

// Presence: «جلسه آنلاین» room roster (WebRTC peer discovery).
// Room keys: p{projectId} or c{conversationId} — dot-free so they can double
// as PeerJS id prefixes.
Broadcast::channel('meet.{key}', function ($user, string $key) {
    $id = (int) substr($key, 1);

    $allowed = match ($key[0] ?? '') {
        'p' => Project::withoutGlobalScopes()->whereKey($id)
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))->exists(),
        'c' => Conversation::withoutGlobalScopes()->whereKey($id)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))->exists(),
        default => false,
    };

    return $allowed
        ? ['id' => $user->id, 'name' => $user->name, 'initials' => $user->initials(), 'avatar_color' => $user->avatar_color]
        : false;
});
