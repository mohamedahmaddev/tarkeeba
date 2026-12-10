<?php

namespace App\Support;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Batch;
use App\Models\Formula;
use App\Models\Answer;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\Question;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns the {type} segment of a review or report URL into a real model.
 */
class ReviewTarget
{
    public static function resolve(string $type, string|int $id): Model
    {
        return match ($type) {
            'formula' => Formula::query()->findOrFail($id),
            'question' => Question::query()->findOrFail($id),
            'answer' => Answer::query()->findOrFail($id),
            'batch' => Batch::query()->findOrFail($id),
            'oil' => Oil::query()->findOrFail($id),
            'offer' => OilOffer::query()->findOrFail($id),
            'alcohol-brand' => AlcoholBrand::query()->findOrFail($id),
            'alcohol-type' => AlcoholType::query()->findOrFail($id),
            default => abort(404),
        };
    }
}
