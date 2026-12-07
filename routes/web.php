<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FormulaModerationController;
use App\Http\Controllers\Admin\HouseAdminController;
use App\Http\Controllers\Admin\ReportAdminController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\SectionAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\FormulaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OilController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lang/{locale}', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
Route::get('/sections/{slug}', [SectionController::class, 'show'])->name('sections.show');

Route::get('/oils', [OilController::class, 'index'])->name('oils.index');
Route::get('/oils/{slug}', [OilController::class, 'show'])->name('oils.show');

Route::get('/formulas', [FormulaController::class, 'index'])->name('formulas.index');
Route::get('/formulas/{formula}', [FormulaController::class, 'show'])->name('formulas.show');

Route::get('/houses', [HouseController::class, 'index'])->name('houses.index');
Route::get('/houses/{slug}', [HouseController::class, 'show'])->name('houses.show');

Route::get('/people', [PersonController::class, 'index'])->name('people.index');
Route::get('/people/{username}', [PersonController::class, 'show'])->name('people.show');

Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:search')->name('search.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth-attempts');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:auth-attempts');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'not-banned'])->group(function () {
    Route::get('/formulas/create/new', [FormulaController::class, 'create'])->name('formulas.create');
    Route::post('/formulas', [FormulaController::class, 'store'])->middleware('throttle:posting')->name('formulas.store');
    Route::get('/formulas/{formula}/edit', [FormulaController::class, 'edit'])->name('formulas.edit');
    Route::put('/formulas/{formula}', [FormulaController::class, 'update'])->middleware('throttle:posting')->name('formulas.update');
    Route::delete('/formulas/{formula}', [FormulaController::class, 'destroy'])->name('formulas.destroy');

    Route::get('/oils/create/new', [OilController::class, 'create'])->name('oils.create');
    Route::post('/oils', [OilController::class, 'store'])->middleware('throttle:posting')->name('oils.store');
    Route::post('/oils/{slug}/offers', [OilController::class, 'storeOffer'])->middleware('throttle:posting')->name('oils.offers.store');

    Route::get('/houses/create/new', [HouseController::class, 'create'])->name('houses.create');
    Route::post('/houses', [HouseController::class, 'store'])->middleware('throttle:posting')->name('houses.store');

    Route::post('/reviews/{type}/{id}', [ReviewController::class, 'store'])->middleware('throttle:reviews')->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::post('/reports/{type}/{id}', [ReportController::class, 'store'])->name('reports.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/formulas', [FormulaModerationController::class, 'index'])->name('formulas.index');
    Route::patch('/formulas/{formula}/status', [FormulaModerationController::class, 'updateStatus'])->name('formulas.status');
    Route::delete('/formulas/{formula}', [FormulaModerationController::class, 'destroy'])->name('formulas.destroy');

    Route::get('/reviews', [ReviewModerationController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/status', [ReviewModerationController::class, 'updateStatus'])->name('reviews.status');
    Route::delete('/reviews/{review}', [ReviewModerationController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/reports', [ReportAdminController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}', [ReportAdminController::class, 'handle'])->name('reports.handle');

    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/ban', [UserAdminController::class, 'ban'])->name('users.ban');
    Route::patch('/users/{user}/unban', [UserAdminController::class, 'unban'])->name('users.unban');

    Route::get('/sections', [SectionAdminController::class, 'index'])->name('sections.index');
    Route::post('/sections', [SectionAdminController::class, 'store'])->name('sections.store');
    Route::put('/sections/{section}', [SectionAdminController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SectionAdminController::class, 'destroy'])->name('sections.destroy');

    Route::get('/houses', [HouseAdminController::class, 'index'])->name('houses.index');
    Route::patch('/houses/{house}/verify', [HouseAdminController::class, 'toggleVerify'])->name('houses.verify');
    Route::delete('/houses/{house}', [HouseAdminController::class, 'destroy'])->name('houses.destroy');
});

Route::view('/rules', 'pages.rules')->name('pages.rules');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
