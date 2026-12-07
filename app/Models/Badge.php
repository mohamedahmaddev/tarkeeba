<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Badge extends Model
{
    protected $fillable = ['slug', 'name_ar', 'name_en', 'description_ar', 'description_en', 'icon', 'tier', 'threshold'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badges')->withPivot('awarded_at');
    }

    public function name(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_ar;
    }

    public function description(): string
    {
        return app()->getLocale() === 'en' ? $this->description_en : $this->description_ar;
    }
}
