<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;


Route::middleware('api.key')->group(function(){

    // Agregar prefijo a las rutas que se van a usar
    Route::prefix('v1/user')->group(function() {

        Route::post('/signin',[UserController::class,'register']);
        
        Route::post('/login',[UserController::class,'login']);

    });

});