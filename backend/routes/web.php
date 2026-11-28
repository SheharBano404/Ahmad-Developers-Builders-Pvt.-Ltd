<?php

use App\Http\Controllers\LeadExportController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/leads/export.csv', LeadExportController::class)->middleware('auth')->name('leads.export');

Route::get('/', function () {
    return view('welcome');
});
