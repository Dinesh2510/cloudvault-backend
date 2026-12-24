<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class File extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'folder_id',
        'is_vault',
        'original_name',
        'storage_key',
        'thumbnail_key',
        'mime_type',
        'extension',
        'size_bytes',
        'checksum',
    ];

    protected $hidden = ['id', 'user_id', 'folder_id', 'storage_key', 'thumbnail_key'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'is_vault' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (File $file) {
            if (empty($file->uuid)) {$file->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withPivot('created_at');
    }

    public function detectCategory(): string
    {
        $mime = strtolower($this->mime_type);
        $ext = strtolower($this->extension);

        if (str_starts_with($mime, 'image/')) return 'image';
        if (str_starts_with($mime, 'video/')) return 'video';
        if (str_starts_with($mime, 'audio/')) return 'audio';
        if (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) return 'archive';
        if (in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'md'])) return 'document';

        return 'other';
    }

    public function formatBytes(): string
    {
        $bytes = max(0,$this->size_bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];$pow = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 **$pow), 2) . ' ' . $units[$pow];
    }

    public function toApiArray(bool $isFavorite = false): array
    {
        $baseUrl = rtrim(config('app.url'), '/');
        $category =$this->detectCategory();
        $isVault = (bool)$this->is_vault;
        $pathPrefix =$isVault ? '/api/v1/vault/files' : '/api/v1/files';

        return [
            'id' => $this->uuid,
            'name' => $this->original_name,
            'folder_id' => $this->folder?->uuid,
            'folder_name' => $this->folder?->name ?? ($isVault ? 'Personal Vault' : 'My CloudVault'),
            'is_vault' => $isVault,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'category' => $category,
            'size_bytes' => $this->size_bytes,
            'size_formatted' => $this->formatBytes(),
            'is_favorite' => $isVault ? false : $isFavorite,
            'thumbnail_url' => in_array($category, ['image', 'video'], true)
                ? "{$baseUrl}{$pathPrefix}/{$this->uuid}/thumbnail"
                : null,
            'preview_url' => "{$baseUrl}{$pathPrefix}/{$this->uuid}/preview",
            'download_url' => "{$baseUrl}{$pathPrefix}/{$this->uuid}/download",
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
