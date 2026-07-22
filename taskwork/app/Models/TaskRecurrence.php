<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRecurrence extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'workspace_id',
        'project_id',
        'board_column_id',
        'title',
        'description',
        'weight',
        'assignee_ids',
        'frequency',
        'time',
        'days_of_week',
        'day_of_month',
        'next_run_at',
        'is_active',
        'created_by',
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
            'weight' => 'integer',
            'assignee_ids' => 'array',
            'days_of_week' => 'array',
            'day_of_month' => 'integer',
            'next_run_at' => 'date',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ConversationUser::class);
    }
}
