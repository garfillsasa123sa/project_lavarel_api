<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AdminController;


/* =========================
   STUDENT
========================= */

Route::post('/booking', [BookingController::class, 'store']);

Route::get('/student/{student_code}', [
    StudentController::class,
    'show'
]);


/* =========================
   ADMIN
========================= */

Route::prefix('admin')->group(function () {

    /* rooms */

    Route::get(
        '/rooms',
        [AdminController::class,'rooms']
    );

    Route::put(
        '/rooms/{room_id}/status',
        [AdminController::class,'updateStatus']
    );

    Route::put(
        '/rooms/{room_id}/bill',
        [AdminController::class,'updateBill']
    );


    /* payments */

    Route::get(
        '/payments',
        [AdminController::class,'payments']
    );

    Route::put(
        '/payments/{id}/pay',
        [AdminController::class,'markPaid']
    );

});