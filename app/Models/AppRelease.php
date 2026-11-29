<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    protected $fillable = [
        'latest_version_code',
        'latest_version_name',
        'min_supported_version_code',
        'apk_url',
        'release_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latest_version_code' => 'integer',
            'min_supported_version_code' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}