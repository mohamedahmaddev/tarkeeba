<?php

namespace App\Providers;

use App\Models\AttributeValue;
use App\Models\Batch;
use App\Models\Experiment;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\Review;
use App\Repositories\Contracts\FormulaRepositoryInterface;
use App\Repositories\Contracts\OilRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentOilRepository;
use App\Repositories\Eloquent\EloquentReviewRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FormulaRepositoryInterface::class, EloquentFormulaRepository::class);
        $this->app->bind(OilRepositoryInterface::class, EloquentOilRepository::class);
        $this->app->bind(ReviewRepositoryInterface::class, EloquentReviewRepository::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(SectionRepositoryInterface::class, EloquentSectionRepository::class);
    }

    public function boot(): void
    {
        foreach ([\App\Models\Question::class, \App\Models\Answer::class, \App\Models\Formula::class] as $model) {
            $model::created(function ($entity) {
                app(\App\Services\FollowerNotifier::class)->handle($entity);
            });
        }

        \App\Models\Answer::created(function (\App\Models\Answer $answer) {
            app(\App\Services\QuestionActivityNotifier::class)->answerPosted($answer);
        });

        Relation::enforceMorphMap([
            'formula' => Formula::class,
            'oil' => Oil::class,
            'offer' => OilOffer::class,
            'review' => Review::class,
            'batch' => Batch::class,
            'observation' => \App\Models\Observation::class,
            'experiment' => Experiment::class,
            'attribute' => AttributeValue::class,
            'revision' => \App\Models\Revision::class,
            'source' => \App\Models\Source::class,
            'question' => \App\Models\Question::class,
            'alcohol-brand' => \App\Models\AlcoholBrand::class,
            'alcohol-type' => \App\Models\AlcoholType::class,
            'answer' => \App\Models\Answer::class,
            'user' => \App\Models\User::class,
        ]);

        RateLimiter::for('posting', function (Request $request) {
            return Limit::perHour(8)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('reviews', function (Request $request) {
            return Limit::perHour(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth-attempts', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip());
        });

        RateLimiter::for('search', function (Request $request) {
            return Limit::perMinute(40)->by($request->user()?->id ?: $request->ip());
        });
    }
}
