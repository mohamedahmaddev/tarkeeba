<?php

use App\Http\Controllers\Admin\AttributeAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MergeController;
use App\Http\Controllers\Admin\FormulaModerationController;
use App\Http\Controllers\Admin\HouseAdminController;
use App\Http\Controllers\Admin\MakerAdminController;
use App\Http\Controllers\Admin\ReportAdminController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\SectionAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SaveController;
use App\Http\Controllers\SavedController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\EnglishPathController;
use App\Http\Controllers\ExperimentController;
use App\Http\Controllers\FormulaController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\TraderController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OilController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/post-history/{type}/{id}', [\App\Http\Controllers\PostEditController::class, 'history'])->whereNumber('id')->name('post-edits.history');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lang/{locale}', [LocaleController::class, 'update'])->name('locale.update');

// A shareable English URL: /en and /en/anything land on the same page in English.
Route::get('/en/{path?}', EnglishPathController::class)->where('path', '.*')->name('english.path');

Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
Route::get('/questions/{question}', [QuestionController::class, 'show'])->name('questions.show');
Route::get('/tags', [TagController::class, 'index'])->name('tags.index')->middleware('section:section_tags');
Route::get('/tags/{tag}', [TagController::class, 'show'])->name('tags.show');

Route::get('/sections', [SectionController::class, 'index'])->name('sections.index')->middleware('section:section_sections');
Route::get('/sections/{slug}', [SectionController::class, 'show'])->name('sections.show');

Route::get('/oils', [OilController::class, 'index'])->name('oils.index')->middleware('section:section_oils');
Route::get('/alcohols', [\App\Http\Controllers\AlcoholController::class, 'index'])->name('alcohols.index')->middleware('section:section_alcohols');
Route::get('/tips', [\App\Http\Controllers\TipController::class, 'index'])->name('tips.index')->middleware('section:section_tips');
Route::get('/alcohols/brand/{slug}', [\App\Http\Controllers\AlcoholController::class, 'brand'])->name('alcohols.brand');
Route::get('/alcohols/type/{slug}', [\App\Http\Controllers\AlcoholController::class, 'type'])->name('alcohols.type');
Route::get('/oils/{slug}', [OilController::class, 'show'])->name('oils.show');

Route::get('/formulas', [FormulaController::class, 'index'])->name('formulas.index')->middleware('section:section_formulas');
Route::get('/formulas/{formula}', [FormulaController::class, 'show'])->name('formulas.show');
Route::get('/formulas/{formula}/batches/{batchSlug}', [BatchController::class, 'show'])->scopeBindings()->name('batches.show');

Route::get('/experiments', [ExperimentController::class, 'index'])->name('experiments.index');
Route::get('/experiments/{experiment}', [ExperimentController::class, 'show'])->name('experiments.show');

Route::get('/lookup/oils', [LookupController::class, 'oils'])->middleware('throttle:search')->name('lookup.oils');
Route::get('/lookup/offers', [LookupController::class, 'offers'])->middleware('throttle:search')->name('lookup.offers');

Route::get('/houses', [HouseController::class, 'index'])->name('houses.index')->middleware('section:section_houses');
Route::get('/houses/{slug}', [HouseController::class, 'show'])->name('houses.show');

Route::get('/traders', [TraderController::class, 'index'])->name('traders.index')->middleware('section:section_traders');
Route::redirect('/shops', '/traders');
Route::get('/codes', [\App\Http\Controllers\CodeController::class, 'index'])->name('codes.index')->middleware('section:section_codes');
Route::get('/codes/{code}', [\App\Http\Controllers\CodeController::class, 'show'])->name('codes.show');
Route::get('/guide/troubleshooting', [\App\Http\Controllers\GuideController::class, 'troubleshooting'])->name('guide.troubleshooting');

Route::get('/people', [PersonController::class, 'index'])->name('people.index')->middleware('section:section_people');
Route::get('/people/{user:username}', [PersonController::class, 'show'])->name('people.show');

Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:search')->name('search.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth-attempts');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:auth-attempts');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth-attempts')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:auth-attempts')->name('password.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/saved', [SavedController::class, 'index'])->name('saved.index');
    Route::post('/saves/{type}/{id}', [SaveController::class, 'toggle'])->middleware('throttle:reviews')->name('saves.toggle');
    Route::post('/follow/{user}', [FollowController::class, 'toggle'])->middleware('throttle:reviews')->name('follows.toggle');
    Route::post('/questions/{question}/follow', [\App\Http\Controllers\QuestionFollowController::class, 'toggle'])->middleware('throttle:reviews')->name('question-follows.toggle');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/clear', [NotificationController::class, 'clear'])->name('notifications.clear');
});

Route::middleware(['auth', 'not-banned'])->group(function () {
    Route::get('/formulas/create/new', [FormulaController::class, 'create'])->name('formulas.create');
    Route::post('/formulas', [FormulaController::class, 'store'])->middleware('throttle:posting')->name('formulas.store');
    Route::get('/formulas/{formula}/edit', [FormulaController::class, 'edit'])->name('formulas.edit');
    Route::put('/formulas/{formula}', [FormulaController::class, 'update'])->middleware('throttle:posting')->name('formulas.update');
    Route::delete('/formulas/{formula}', [FormulaController::class, 'destroy'])->name('formulas.destroy');

    Route::get('/formulas/{formula}/batches/create/new', [BatchController::class, 'create'])->name('batches.create');
    Route::post('/formulas/{formula}/batches', [BatchController::class, 'store'])->middleware('throttle:posting')->name('batches.store');
    Route::get('/formulas/{formula}/batches/{batchSlug}/edit', [BatchController::class, 'edit'])->name('batches.edit');
    Route::put('/formulas/{formula}/batches/{batchSlug}', [BatchController::class, 'update'])->middleware('throttle:posting')->name('batches.update');
    Route::delete('/formulas/{formula}/batches/{batchSlug}', [BatchController::class, 'destroy'])->name('batches.destroy');
    Route::post('/formulas/{formula}/batches/{batchSlug}/observations', [BatchController::class, 'storeObservation'])->middleware('throttle:reviews')->name('observations.store');
    Route::post('/formulas/{formula}/experiments', [ExperimentController::class, 'attach'])->middleware('throttle:posting')->name('experiments.attach');

    Route::get('/oils/create/new', [OilController::class, 'create'])->name('oils.create');
    Route::post('/oils', [OilController::class, 'store'])->middleware('throttle:posting')->name('oils.store');
    Route::post('/oils/{slug}/offers', [OilController::class, 'storeOffer'])->middleware('throttle:posting')->name('oils.offers.store');

    Route::get('/houses/create/new', [HouseController::class, 'create'])->name('houses.create');
    Route::post('/houses', [HouseController::class, 'store'])->middleware('throttle:posting')->name('houses.store');

    Route::get('/questions/create/new', [QuestionController::class, 'create'])->name('questions.create');
    Route::post('/questions', [QuestionController::class, 'store'])->middleware('throttle:posting')->name('questions.store');
    Route::get('/questions/{question}/retag', [\App\Http\Controllers\QuestionRetagController::class, 'edit'])->name('questions.retag.edit');
    Route::patch('/questions/{question}/retag', [\App\Http\Controllers\QuestionRetagController::class, 'update'])->middleware('throttle:reviews')->name('questions.retag.update');
    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->middleware('throttle:posting')->name('questions.update');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('/questions/{question}/duplicate-ballot', [\App\Http\Controllers\DuplicateBallotController::class, 'store'])->middleware('throttle:reviews')->name('duplicate-ballots.store');
    Route::post('/questions/{question}/duplicate', [QuestionController::class, 'markDuplicate'])->name('questions.duplicate');
    Route::delete('/questions/{question}/duplicate', [QuestionController::class, 'unmarkDuplicate'])->name('questions.unduplicate');

    Route::post('/questions/{question}/answers', [AnswerController::class, 'store'])->middleware('throttle:posting')->name('answers.store');
    Route::post('/questions/{question}/answers/{answer}/accept', [AnswerController::class, 'accept'])->name('answers.accept');
    Route::delete('/answers/{answer}', [AnswerController::class, 'destroy'])->name('answers.destroy');

    Route::post('/comments/{type}/{id}', [\App\Http\Controllers\CommentController::class, 'store'])->middleware('throttle:posting')->name('comments.store');
    Route::delete('/comments/{comment}', [\App\Http\Controllers\CommentController::class, 'destroy'])->name('comments.destroy');

    Route::post('/votes/{type}/{id}', VoteController::class)->middleware('throttle:reviews')->name('votes.store');

    Route::post('/reviews/{type}/{id}', [ReviewController::class, 'store'])->middleware('throttle:reviews')->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/post-edits/{type}/{id}', [\App\Http\Controllers\PostEditController::class, 'create'])->whereNumber('id')->name('post-edits.create');
    Route::post('/post-edits/{type}/{id}', [\App\Http\Controllers\PostEditController::class, 'store'])->whereNumber('id')->middleware('throttle:posting')->name('post-edits.store');
    Route::post('/reports/{type}/{id}', [ReportController::class, 'store'])->middleware('throttle:reviews')->name('reports.store');
    Route::get('/community-review', [\App\Http\Controllers\CommunityReviewController::class, 'index'])->name('community-review.index');
    Route::post('/community-review/{report}', [\App\Http\Controllers\CommunityReviewController::class, 'store'])->middleware('throttle:reviews')->name('community-review.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::patch('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('/questions', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'index'])->name('questions.index');
    Route::get('/questions/create', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'create'])->name('questions.create');
    Route::post('/questions', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'store'])->name('questions.store');
    Route::post('/questions/import', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'import'])->name('questions.import');
    Route::delete('/questions/{question}', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'destroy'])->name('questions.destroy');
    Route::post('/questions/{question}/answers', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'storeAnswer'])->name('questions.answers.store');
    Route::delete('/answers/{answer}', [\App\Http\Controllers\Admin\QuestionAdminController::class, 'destroyAnswer'])->name('answers.destroy');

    Route::get('/export', [\App\Http\Controllers\Admin\ExportController::class, 'index'])->name('export.index');
    Route::post('/export', [\App\Http\Controllers\Admin\ExportController::class, 'store'])->name('export.store');
    Route::get('/export/questions.json', [\App\Http\Controllers\Admin\ExportController::class, 'questionsJson'])->name('export.questions-json');
    Route::get('/export/questions.csv', [\App\Http\Controllers\Admin\ExportController::class, 'questionsCsv'])->name('export.questions-csv');
    Route::get('/export/answers.csv', [\App\Http\Controllers\Admin\ExportController::class, 'answersCsv'])->name('export.answers-csv');
    Route::get('/export/files/{file}', [\App\Http\Controllers\Admin\ExportController::class, 'downloadFile'])->where('file', '[A-Za-z0-9._-]+')->name('export.download');

    Route::get('/formulas', [FormulaModerationController::class, 'index'])->name('formulas.index');
    Route::patch('/formulas/{formula}/status', [FormulaModerationController::class, 'updateStatus'])->name('formulas.status');
    Route::delete('/formulas/{formula}', [FormulaModerationController::class, 'destroy'])->name('formulas.destroy');

    Route::get('/reviews', [ReviewModerationController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/status', [ReviewModerationController::class, 'updateStatus'])->name('reviews.status');
    Route::delete('/reviews/{review}', [ReviewModerationController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/post-edits', [\App\Http\Controllers\PostEditController::class, 'queue'])->name('post-edits.index');
    Route::patch('/post-edits/{postEdit}', [\App\Http\Controllers\PostEditController::class, 'review'])->name('post-edits.review');
    Route::get('/reports', [ReportAdminController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}', [ReportAdminController::class, 'handle'])->name('reports.handle');

    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/ban', [UserAdminController::class, 'ban'])->name('users.ban');
    Route::patch('/users/{user}/unban', [UserAdminController::class, 'unban'])->name('users.unban');

    Route::get('/sections', [SectionAdminController::class, 'index'])->name('sections.index');
    Route::post('/sections', [SectionAdminController::class, 'store'])->name('sections.store');
    Route::put('/sections/{section}', [SectionAdminController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SectionAdminController::class, 'destroy'])->name('sections.destroy');

    Route::get('/tips', [\App\Http\Controllers\Admin\TipAdminController::class, 'index'])->name('tips.index');
    Route::post('/tips', [\App\Http\Controllers\Admin\TipAdminController::class, 'store'])->name('tips.store');
    Route::patch('/tips/{tip}', [\App\Http\Controllers\Admin\TipAdminController::class, 'update'])->name('tips.update');
    Route::delete('/tips/{tip}', [\App\Http\Controllers\Admin\TipAdminController::class, 'destroy'])->name('tips.destroy');

    Route::get('/merge', [MergeController::class, 'index'])->name('merge.index');
    Route::post('/merge/oils', [MergeController::class, 'mergeOils'])->name('merge.oils');
    Route::post('/merge/offers', [MergeController::class, 'mergeOffers'])->name('merge.offers');

    Route::get('/attributes', [AttributeAdminController::class, 'index'])->name('attributes.index');
    Route::patch('/attributes/{definition}', [AttributeAdminController::class, 'promote'])->name('attributes.promote');

    Route::get('/makers', [MakerAdminController::class, 'index'])->name('makers.index');
    Route::post('/makers', [MakerAdminController::class, 'store'])->name('makers.store');
    Route::put('/makers/{maker}', [MakerAdminController::class, 'update'])->name('makers.update');
    Route::delete('/makers/{maker}', [MakerAdminController::class, 'destroy'])->name('makers.destroy');
    Route::get('/houses', [HouseAdminController::class, 'index'])->name('houses.index');
    Route::patch('/houses/{house}/verify', [HouseAdminController::class, 'toggleVerify'])->name('houses.verify');
    Route::delete('/houses/{house}', [HouseAdminController::class, 'destroy'])->name('houses.destroy');
});

Route::view('/rules', 'pages.rules')->name('pages.rules');
Route::view('/credits', 'pages.credits')->name('pages.credits');
Route::get('/areas', function () {
    $areas = collect(config('areas'))->map(function (array $area) {
        $area['makers_count'] = \App\Models\Maker::query()->where('area_slug', $area['slug'])->count();

        return $area;
    });

    return view('pages.areas', ['areas' => $areas]);
})->name('pages.areas');

Route::get('/makers', [\App\Http\Controllers\MakerController::class, 'index'])->name('makers.index');
Route::get('/makers/{slug}', [\App\Http\Controllers\MakerController::class, 'show'])->name('makers.show');
Route::post('/makers/{slug}/reviews', [\App\Http\Controllers\MakerController::class, 'review'])->middleware('auth')->name('makers.review');
Route::delete('/makers/{slug}/reviews', [\App\Http\Controllers\MakerController::class, 'deleteReview'])->middleware('auth')->name('makers.review.delete');
Route::post('/account/delete', [\App\Http\Controllers\AccountController::class, 'destroy'])->middleware('auth')->name('account.delete');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
