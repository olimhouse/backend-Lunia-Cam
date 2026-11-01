<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'created_by',
        'type',
        'name',
        'preview_url',
        'asset_url',
        'is_limited',
        'available_from',
        'available_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_limited' => 'boolean',
            'is_active' => 'boolean',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function photosAsFrame(): HasMany
    {
        return $this->hasMany(Photo::class, 'frame_id');
    }

    public function photosAsEffect(): HasMany
    {
        return $this->hasMany(Photo::class, 'effect_id');
    }
}

