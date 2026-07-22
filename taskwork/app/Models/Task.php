<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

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
            'id' => 'integer',
            'workspace_id' => 'integer',
            'project_id' => 'integer',
            'board_column_id' => 'integer',
            'creator_id' => 'integer',
            'weight' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
            'reminder_at' => 'timestamp',
            'reminder_sent' => 'boolean',
            'completed_at' => 'timestamp',
            'completed_by' => 'integer',
            'recurrence_id' => 'integer',
        ];
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class);
    }

    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function taskViews(): HasMany
    {
        return $this->hasMany(TaskView::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\ConversationUser::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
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
        return $this->belongsTo(\App\Models\ConversationUser::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ConversationUser::class);
    }

    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(TaskRecurrence::class);
    }
}
