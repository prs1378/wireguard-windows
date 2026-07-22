<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes every query to the current workspace and fills workspace_id on create.
 *
 * The current workspace is resolved by the SetCurrentWorkspace middleware and
 * bound in the container as 'workspace'. Queries made outside an HTTP request
 * (queued jobs, artisan commands) are NOT scoped automatically — pass the
 * workspace explicitly there.
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            if (app()->bound('workspace') && ($workspace = app('workspace')) !== null) {
                $builder->where($builder->getModel()->getTable().'.workspace_id', $workspace->id);
            }
        });

        static::creating(function (Model $model) {
            if ($model->getAttribute('workspace_id') === null
                && app()->bound('workspace') && ($workspace = app('workspace')) !== null) {
                $model->setAttribute('workspace_id', $workspace->id);
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class)->withoutGlobalScope('workspace');
    }
}
