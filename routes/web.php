<?php

use App\Http\Controllers\authController;
use Illuminate\Support\Facades\Route;


Route::post("/register", [authController::class, "register"]);
Route::post("/login", [authController::class, "login"]);
Route::post("/logout", [authController::class, "logout"]);
Route::get("/dashboard", [authController::class, "dashboard"]);
Route::get("/users", [authController::class, "readAllUsers"]);
