<?php

use App\Http\Controllers\EstadoController;
use Illuminate\Support\Facades\Route;

// Mientras no exista otra pantalla, la dirección principal lleva a la página de estado (spec 001).
Route::redirect('/', '/estado');

Route::get('/estado', EstadoController::class)->name('estado');
