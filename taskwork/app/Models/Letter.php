<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Letter extends Model
{
    use BelongsToWorkspace, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'workspace_id',
        'number',
        'year_jalali',
        'seq',
        'subject',
        'body',
        'from_user_id',
        'reply_to_id',
        'forwarded_from_id',
        'status',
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
            'year_jalali' => 'integer',
            'from_user_id' => 'integer',
            'reply_to_id' => 'integer',
            'forwarded_from_id' => 'integer',
        ];
    }

    public function letterRecipients(): HasMany
    {
        return $this->hasMany(LetterRecipient::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(LetterRecipient::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    public function forwardedFrom(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }
}
