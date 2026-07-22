<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, \NotificationChannels\WebPush\HasPushSubscriptions, SoftDeletes;

    /**
     * Avatar palette — 10 distinct medium-saturation colors (design spec §2).
     */
    public const AVATAR_COLORS = [
        '#1a5f96', '#7c3aed', '#c026d3', '#ea580c', '#65a30d',
        '#0d9488', '#2b90d9', '#a16207', '#be123c', '#5d6577',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'mobile',
        'email',
        'password',
        'avatar',
        'avatar_color',
        'notification_prefs',
        'last_seen_at',
    ];

    /** Default per-user notification preferences (merged over stored values). */
    public const DEFAULT_NOTIFICATION_PREFS = [
        'sound_messages' => true,
        'sound_notifications' => true,
        'toast_messages' => true,
    ];

    /** @return array<string, bool> */
    public function notificationPrefs(): array
    {
        return array_merge(self::DEFAULT_NOTIFICATION_PREFS, (array) ($this->notification_prefs ?? []));
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'notification_prefs' => 'array',
        ];
    }

    public static function randomAvatarColor(): string
    {
        return self::AVATAR_COLORS[array_rand(self::AVATAR_COLORS)];
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->withPivot(['job_title', 'role', 'status_message'])
            ->withTimestamps();
    }

    /** Public URL of the uploaded avatar image (null → initials circle). */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::url($this->avatar) : null;
    }

    /** Broadcast notifications ride the same private channel the UI subscribes to. */
    public function receivesBroadcastNotificationsOn(): string
    {
        return 'user.'.$this->id;
    }

    /**
     * Two-letter initials used in colored avatar circles across the UI.
     */
    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];

        $first = mb_substr($parts[0] ?? '', 0, 1);
        $second = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return $first.$second;
    }
}
