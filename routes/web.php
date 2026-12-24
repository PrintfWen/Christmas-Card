<?php

use App\Http\Controllers\ChristmasCardController;
use App\Http\Controllers\GreetingController;
use App\Http\Controllers\GreetingInboxController;
use App\Http\Controllers\ReactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', ChristmasCardController::class)->name('card');

Route::get('/reactions', [ReactionController::class, 'index'])
    ->middleware('throttle:reaction-state')
    ->name('reactions.index');

Route::post('/reactions', [ReactionController::class, 'store'])
    ->middleware('throttle:reactions')
    ->name('reactions.store');

Route::post('/greetings', [GreetingController::class, 'store'])
    ->middleware('throttle:greetings')
    ->name('greetings.store');

Route::get('/greetings', GreetingInboxController::class)
    ->middleware('greeting-inbox')
    ->name('greetings.inbox');
