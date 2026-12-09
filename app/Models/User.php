<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'locale', 'bio', 'avatar_color'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use CanResetPassword, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'banned_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_seeded' => 'boolean',
            'is_team' => 'boolean',
            'is_community_account' => 'boolean',
            'observations_count' => 'integer',
            'reputation' => 'integer',
            'rating_avg' => 'float',
            'questions_count' => 'integer',
            'answers_count' => 'integer',
            'accepted_answers_count' => 'integer',
        ];
    }

    public function formulas(): HasMany
    {
        return $this->hasMany(Formula::class, 'author_id');
    }

    public function oils(): HasMany
    {
        return $this->hasMany(Oil::class, 'created_by');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(OilOffer::class, 'created_by');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class, 'author_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class, 'author_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('awarded_at');
    }

    public function topBadges(int $limit = 3)
    {
        return $this->badges->sortByDesc(fn ($badge) => match ($badge->tier) {
            'gold' => 3,
            'silver' => 2,
            default => 1,
        })->take($limit);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';

        return $first.$second;
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public function url(): string
    {
        return route('people.show', $this->username);
    }

    public function tier(): string
    {
        $rep = $this->reputation;

        return match (true) {
            $rep >= 600 => 'master',
            $rep >= 300 => 'expert',
            $rep >= 120 => 'contributor',
            $rep >= 40 => 'member',
            default => 'newcomer',
        };
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Unread in-app alerts, safe to call even before the notifications table exists.
     */
    public function unreadAlertsCount(): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            return 0;
        }

        return $this->unreadNotifications()->count();
    }

    public function followers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Follow::class, 'followed_id');
    }

    public function following(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Follow::class, 'follower_id');
    }
}
