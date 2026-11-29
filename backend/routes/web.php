<?php

use App\Http\Controllers\LeadExportController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/leads/export.csv', LeadExportController::class)->middleware('auth')->name('leads.export');

Route::get('/{path?}', SiteController::class)
    ->where('path', '(?!(?:api|admin|uploads|assets|adb|contact-icons|livewire(?:-[^/]+)?)(?:/|$)).*');
