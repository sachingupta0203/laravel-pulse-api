<?php

use Illuminate\Support\Facades\Route;
use Sachin\PulseApi\Cards;
use Sachin\PulseApi\Http\Controllers\CardController;
use Sachin\PulseApi\Http\Controllers\ConfigController;
use Sachin\PulseApi\Http\Controllers\DashboardController;

// Prefix, domain and middleware come from PulseApiServiceProvider::registerRoutes().

Route::get('servers', CardController::class)->defaults('card', Cards\Servers::class)->name('servers');
Route::get('usage', CardController::class)->defaults('card', Cards\Usage::class)->name('usage');
Route::get('queues', CardController::class)->defaults('card', Cards\Queues::class)->name('queues');
Route::get('cache', CardController::class)->defaults('card', Cards\Cache::class)->name('cache');
Route::get('slow-queries', CardController::class)->defaults('card', Cards\SlowQueries::class)->name('slow-queries');
Route::get('slow-requests', CardController::class)->defaults('card', Cards\SlowRequests::class)->name('slow-requests');
Route::get('slow-jobs', CardController::class)->defaults('card', Cards\SlowJobs::class)->name('slow-jobs');
Route::get('slow-outgoing-requests', CardController::class)->defaults('card', Cards\SlowOutgoingRequests::class)->name('slow-outgoing-requests');
Route::get('exceptions', CardController::class)->defaults('card', Cards\Exceptions::class)->name('exceptions');

Route::get('dashboard', DashboardController::class)->name('dashboard');
Route::get('config', ConfigController::class)->name('config');
