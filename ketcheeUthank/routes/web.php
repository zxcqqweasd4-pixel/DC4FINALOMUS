<?php

use App\Http\Controllers\DailyCollectionReportController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/reports/daily-collection', [DailyCollectionReportController::class, 'index'])
    ->name('reports.daily-collection');

Route::get('/payments/create', [PaymentController::class, 'create'])
    ->name('payments.create');

Route::post('/payments', [PaymentController::class, 'store'])
    ->name('payments.store');
