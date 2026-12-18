<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Folder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'parent_folder_id',
        'is_vault',
        'name',
    ];

    protected $hidden = ['id', 'user_id', 'parent_folder_id'];

    protected function casts(): array
    {
        return [
            'is_vault' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Folder $folder) {
            if (empty($folder->uuid)) {$folder->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_folder_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_folder_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'parent_id' => $this->parent?->uuid,
            'is_vault' => (bool) $this->is_vault,
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
