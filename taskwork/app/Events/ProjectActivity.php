<?php

namespace App\Events;

use App\Services\ProjectStatsService;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Generic «something changed in this project» ping: task created/updated/
 * completed/deleted, checklist/comment changes… Listeners just refresh.
 */
class ProjectActivity implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $projectId, public string $kind = 'touch') {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('project.'.$this->projectId);
    }

    /** Fire-and-forget helper used across task controllers. */
    public static function ping(?int $projectId, string $kind = 'touch'): void
    {
        if ($projectId !== null) {
            // Stats caches must reflect the change immediately (monitoring page).
            ProjectStatsService::bump($projectId);
            broadcast(new self($projectId, $kind))->toOthers();
        }
    }
}
