<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedLink extends Model
{
    use HasUuids;

    protected $table = 'shared_links';

    protected $fillable = [
        'user_id',
        'file_id',
        'token',
        'password_hash',
        'allow_download',
        'expires_at',
        'download_count',
        'is_active',
    ];

    protected $casts = [
        'allow_download' => 'boolean',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'download_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
