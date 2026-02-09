<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/secure-pdf', [PdfController::class, 'show']);
Route::get('/secure-image', [PdfController::class, 'image'])
    ->name('secure-image')
    ->middleware('signed');
Route::get('/secure-image-link', [PdfController::class, 'imageLink']);
