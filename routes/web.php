<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StreamController;
use App\Http\Controllers\StreamControlController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| This file defines the routes for the streaming system.
| '/' redirects to the main stream view page.
| 'StreamController' handles viewing and checking stream status.
| 'StreamControlController' handles starting, stopping, and checking
| the FFmpeg process that pushes video to MediaMTX.
|
*/

// Default route → redirect to stream page
Route::get('/', function () {
    return redirect('/stream');
});

// Main stream view
Route::get('/stream', [StreamController::class, 'index'])
    ->name('stream.index');

// Stream online/offline status (checks MediaMTX API)
Route::get('/stream/status', [StreamController::class, 'status'])
    ->name('stream.status');

// Stream control actions
Route::prefix('/stream/control')->group(function () {
    Route::get('/start', [StreamControlController::class, 'start'])
        ->name('stream.control.start');

    Route::get('/stop', [StreamControlController::class, 'stop'])
        ->name('stream.control.stop');

    Route::get('/status', [StreamControlController::class, 'status'])
        ->name('stream.control.status');
    Route::get('/stream/control/highlight', [StreamControlController::class, 'highlight'])
        ->name('stream.control.highlight');
});


Route::get('/env-debug', function () {

    return [
        'cwd' => getcwd(),
        'work_dir_config' => config('stream.linux.work_dir'),
        'script_config' => config('stream.linux.script'),
    ];
});


