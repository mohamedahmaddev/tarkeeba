<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['maker_id', 'user_id', 'rating', 'body'])]
class MakerReview extends Model
{
    public function maker(): BelongsTo
    {
        return $this->belongsTo(Maker::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
