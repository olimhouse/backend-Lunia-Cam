<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'avatar_url'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'quota_used' => 'integer',
            'max_quota' => 'integer',
        ];
    }

    /**
     * Get user's cloud photos.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * Get user's custom created assets.
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'created_by');
    }

    /**
     * Calculate quota usage percentage for frontend progress bar.
     */
    protected function quotaPercentage(): Attribute
    {
        return Attribute::make(
            get: fn () => round(($this->quota_used / max($this->max_quota, 1)) * 100, 1)
        );
    }
}
