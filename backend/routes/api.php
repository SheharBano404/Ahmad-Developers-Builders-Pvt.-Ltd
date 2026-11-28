<?php

use App\Http\Controllers\ContentController;
use App\Http\Controllers\EnquiryController;
use Illuminate\Support\Facades\Route;

Route::get('/content', [ContentController::class, 'all']);
Route::get('/{collection}', [ContentController::class, 'index'])
    ->whereIn('collection', ['properties', 'projects', 'services', 'insights', 'team', 'ceo', 'settings']);
Route::get('/{collection}/{slug}', [ContentController::class, 'show'])
    ->whereIn('collection', ['properties', 'projects', 'insights']);
Route::post('/enquiries', EnquiryController::class)->middleware('throttle:website-enquiries');
