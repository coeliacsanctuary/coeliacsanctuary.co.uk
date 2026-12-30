<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Collections\GetController as ApiCollectionGetController;
use App\Http\Controllers\Api\Collections\IndexController as ApiCollectionIndexController;
use Illuminate\Support\Facades\Route;

Route::get('/', ApiCollectionIndexController::class)->name('api.collections.index');
Route::get('{collection}', ApiCollectionGetController::class)->name('api.collections.show');
