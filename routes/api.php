<?php

use Illuminate\Support\Facades\Route;
use DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API\CPUStatsAPIController;
use DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API\GPUStatsAPIController;
use DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API\HDDStatsAPIController;
use DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API\RAMStatsAPIController;

Route::prefix('pironman5')->middleware(config('pironman5.api_middleware', ['api']))->group(function () {
    Route::prefix('system')->group(function() {
        Route::prefix('stats')->group(function() {
            Route::prefix('cpu')->group(function() {
                Route::get('load', [CPUStatsAPIController::class, 'coreLoads'])->name('pironman5.system.stats.cpu.loads');
                Route::get('temp', [CPUStatsAPIController::class, 'temp'])->name('pironman5.system.stats.cpu.temp');
                Route::get('log', [CPUStatsAPIController::class, 'log'])->name('pironman5.system.stats.cpu.log');
            });

            Route::prefix('gpu')->group(function() {
                Route::get('load', [GPUStatsAPIController::class, 'deviceLoad'])->name('pironman5.system.stats.gpu.load');
                Route::get('log', [GPUStatsAPIController::class, 'log'])->name('pironman5.system.stats.gpu.log');
            });

            Route::prefix('hdd')->group(function() {
                Route::get('disks', [HDDStatsAPIController::class, 'diskInfo'])->name('pironman5.system.stats.hdd.disks');
                Route::get('log', [HDDStatsAPIController::class, 'log'])->name('pironman5.system.stats.hdd.log');
            });

            Route::prefix('ram')->group(function() {
                Route::get('info', [RAMStatsAPIController::class, 'memoryInfo'])->name('pironman5.system.stats.ram.info');
                Route::get('log', [RAMStatsAPIController::class, 'log'])->name('pironman5.system.stats.ram.log');
            });
        });
    });
});
