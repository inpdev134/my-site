<?php

use App\Http\Controllers\LeadController;
use App\Http\Middleware\EnsureSameOrigin;
use Illuminate\Support\Facades\Route;

Route::post('/lead', [LeadController::class, 'store'])
    ->middleware(EnsureSameOrigin::class);
Route::post('/lead.php', [LeadController::class, 'store'])
    ->middleware(EnsureSameOrigin::class);
