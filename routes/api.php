<?php

use App\Http\Controllers\RegionApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/regions')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/provinces', [RegionApiController::class, 'provinces'])->name('api.regions.provinces');
    Route::get('/provinces/{provinceId}/regencies', [RegionApiController::class, 'regencies'])
        ->where('provinceId', '[0-9]{2,10}')
        ->name('api.regions.regencies');
    Route::get('/regencies/{regencyId}/districts', [RegionApiController::class, 'districts'])
        ->where('regencyId', '[0-9]{2,10}(?:\\.[0-9]{2,10}){1,3}')
        ->name('api.regions.districts');
    Route::get('/districts/{districtId}/villages', [RegionApiController::class, 'villages'])
        ->where('districtId', '[0-9]{2,10}(?:\\.[0-9]{2,10}){1,3}')
        ->name('api.regions.villages');
});
