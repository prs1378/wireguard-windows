<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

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
        return $this->belongsToMany(\App\Models\ConversationUser::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ConversationUser::class);
    }
}
