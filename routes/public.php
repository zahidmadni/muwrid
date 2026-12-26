<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomepageController;
use App\Services\HomepageContent;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomepageController::class, 'show'])->name('home');
Route::get('/help', [HomepageController::class, 'help'])->name('help');
foreach (['categories', 'industries', 'features', 'how-it-works', 'faq'] as $page) {
    Route::get('/'.$page, [HomepageController::class, 'section'])->name($page);
}
foreach (config('buying-guides') as $sector => $guide) {
    if (isset($guide['slug'])) {
        Route::get('/'.$guide['slug'], [HomepageController::class, 'industry'])
            ->defaults('sector', $sector)
            ->name('industries.'.$sector);
        Route::post('/'.$guide['slug'].'/inquiry', [HomepageController::class, 'industryInquiry'])
            ->defaults('sector', $sector)
            ->middleware('throttle:6,1')
            ->name('industries.'.$sector.'.inquiry');
    }
}
foreach (HomepageContent::INQUIRY_ROUTES as $type => $page) {
    Route::get('/'.$page, [HomepageController::class, 'contact'])->defaults('inquiry', $type)->name($page);
}
Route::get('/pricing', [HomepageController::class, 'pricing'])->name('pricing');
Route::post('/quote-draft', [HomepageController::class, 'draftQuote'])
    ->middleware('throttle:12,1')
    ->name('home.quote-draft');
Route::post('/inquiries/{type}', [HomepageController::class, 'submit'])
    ->whereIn('type', ['contact', 'quote', 'demo', 'supplier'])
    ->middleware('throttle:6,1')
    ->name('home.inquiries');
foreach (['terms', 'privacy-policy', 'return-policy'] as $page) {
    Route::get('/'.$page, [HomepageController::class, 'legal'])->name($page);
}
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset', compact('token')))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
