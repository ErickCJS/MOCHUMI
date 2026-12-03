<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas API sin sesión. Las operaciones del panel web usan rutas del grupo web
// para conservar la autenticación por sesión de la aplicación original.
Route::middleware('auth:sanctum')->get('/user', fn (Request $request) => $request->user());
