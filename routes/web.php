<?php

use App\Http\Controllers\FormController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/forms/{form}', [FormController::class, 'show'])->name('forms.show');
Route::post('/forms/{form}/evaluate', [FormController::class, 'evaluate'])->name('forms.evaluate');
Route::post('/forms/{form}', [FormController::class, 'submit'])->name('forms.submit');
