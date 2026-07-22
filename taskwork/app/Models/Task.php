<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'workspace_id',
        'project_id',
        'board_column_id',
        'creator_id',
        'title',
        'description',
        'weight',
        'priority',
        'start_date',
        'due_date',
        'reminder_at',
        'reminder_sent',
        'position',
        'completed_at',
        'completed_by',
        'recurrence_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'position' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
            'reminder_at' => 'datetime',
            'reminder_sent' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->orderBy('id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(TaskView::class);
    }

    /**
     * The people responsible for doing the task (task_user pivot).
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Explicit completion exception list; empty = default role-based rules.
     */
    public function completers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_completers');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function boardColumn(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(TaskRecurrence::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('completed_at');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereNotNull('completed_at');
    }

    /**
     * Delay is computed, never stored: open + due date in the past.
     */
    public function scopeDelayed(Builder $query): Builder
    {
        return $query->whereNull('completed_at')->whereDate('due_date', '<', today());
    }

    public function scopeAssignedTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('assignees', fn (Builder $q) => $q->whereKey($user->id));
    }

    /**
     * «پیگیری از دیگران»: tasks I created whose assignees are other people.
     */
    public function scopeFollowUpsOf(Builder $query, User $user): Builder
    {
        return $query->where('creator_id', $user->id)
            ->whereNull('completed_at')
            ->whereHas('assignees', fn (Builder $q) => $q->whereKeyNot($user->id));
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isDelayed(): bool
    {
        return ! $this->isCompleted()
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function daysDelay(): int
    {
        return $this->isDelayed() ? (int) $this->due_date->diffInDays(today()) : 0;
    }

    /**
     * Completion permission: with an explicit completers list only those users
     * may complete; otherwise assignees may, and the workspace owner/admins and
     * project managers always may.
     */
    public function canBeCompletedBy(User $user): bool
    {
        $workspaceRole = WorkspaceMember::query()
            ->where('workspace_id', $this->workspace_id)
            ->where('user_id', $user->id)
            ->value('role');

        if (in_array($workspaceRole, ['owner', 'admin'], true)) {
            return true;
        }

        if ($this->project_id !== null) {
            $isManager = ProjectMember::query()
                ->where('project_id', $this->project_id)
                ->where('user_id', $user->id)
                ->where('role', 'manager')
                ->exists();

            if ($isManager) {
                return true;
            }
        }

        if ($this->completers()->exists()) {
            return $this->completers()->whereKey($user->id)->exists();
        }

        return $this->assignees()->whereKey($user->id)->exists();
    }
}
