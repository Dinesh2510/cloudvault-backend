<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'password',
        'email_verified_at',
        'storage_limit_bytes',
        'storage_used_bytes',
    ];

    protected $hidden = [
        'id',
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'storage_limit_bytes' => 'integer',
            'storage_used_bytes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function favoriteFiles(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'favorites')->withPivot('created_at');
    }

    public function uploadSessions(): HasMany
    {
        return $this->hasMany(UploadSession::class);
    }

    public function hasAvailableStorage(int $bytes): bool
    {
        return ($this->storage_used_bytes + $bytes) <= $this->storage_limit_bytes;
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => !is_null($this->email_verified_at),
            'storage_limit_bytes' => $this->storage_limit_bytes,
            'storage_used_bytes' => $this->storage_used_bytes,
            'storage_available_bytes' => max(0, $this->storage_limit_bytes - $this->storage_used_bytes),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}