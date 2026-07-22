<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToWorkspace, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'workspace_id',
        'name',
        'avatar_text',
        'color',
        'contact_name',
        'phone',
        'mobile',
        'website',
        'email',
        'address',
        'status',
        'owner_id',
        'tags',
        'contracts_value',
        'debt',
        'last_contact_at',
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
            'owner_id' => 'integer',
            'tags' => 'array',
            'contracts_value' => 'integer',
            'debt' => 'integer',
            'last_contact_at' => 'timestamp',
        ];
    }

    /** Files the user is allowed to see (spec ACL): manager, file owner, or granted access. */
    public function scopeVisibleTo($query, User $user)
    {
        $isManager = WorkspaceMember::query()
            ->where('workspace_id', app('workspace')->id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        if ($isManager) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('owner_id', $user->id)
            ->orWhereHas('users', fn ($qq) => $qq->whereKey($user->id)));
    }

    public function customerActivities(): HasMany
    {
        return $this->hasMany(CustomerActivity::class);
    }

    public function customerMessages(): HasMany
    {
        return $this->hasMany(CustomerMessage::class);
    }

    public function cheques(): HasMany
    {
        return $this->hasMany(Cheque::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
