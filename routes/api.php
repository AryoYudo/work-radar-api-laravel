<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::put('/updateTask/{id}', [TaskController::class, 'updateTask']);
    Route::put('/updateStatus/{id}/done', [TaskController::class, 'updateStatus']);
    Route::delete('/deleteTasks/{id}', [TaskController::class, 'deleteTasks']);
    Route::get('/analitikTask', [TaskController::class, 'analitikTask']);
    Route::get('/calendar', [TaskController::class, 'calendar']);
    Route::get('/listData', [TaskController::class, 'listData']);
});