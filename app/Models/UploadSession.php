// app/Models/UploadSession.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UploadSession extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'folder_id',
        'original_name',
        'mime_type',
        'total_size_bytes',
        'chunk_size_bytes',
        'total_chunks',
        'uploaded_chunks',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'total_size_bytes' => 'integer',
            'chunk_size_bytes' => 'integer',
            'total_chunks' => 'integer',
            'uploaded_chunks' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (UploadSession $session) {
            if (empty($session->uuid)) {
                $session->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}