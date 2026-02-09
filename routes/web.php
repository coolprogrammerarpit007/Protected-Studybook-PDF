<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// 1. Show the Editor Form
Route::get('/pdf-editor', function () {
    return view('pdf-editor');
});

// 2. Handle the Form Submission (POST request)
Route::post('/secure-pdf', [PdfController::class, 'show'])->name('generate.pdf');

Route::get('/secure-pdf', [PdfController::class, 'show']);
Route::get('/secure-image', [PdfController::class, 'image'])
    ->name('secure-image')
    ->middleware('signed');
Route::get('/secure-image-link', [PdfController::class, 'imageLink']);
