<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OrderController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');


Route::apiResource('brands', BrandController::class);
Route::get('brands/{brand}/products', [BrandController::class, 'products']);

Route::apiResource('categories', CategoryController::class);
Route::get('categories/{category}/children', [CategoryController::class, 'children']);
Route::get('categories/{category}/parent', [CategoryController::class, 'parent']);
Route::get('categories/{category}/products', [CategoryController::class, 'products']);
Route::apiResource('products', ProductController::class);

Route::post('/payment/send/{order}', [PaymentController::class, 'send']);

Route::get('/payment/verify', [PaymentController::class, 'verify']);

Route::post('/orders', [OrderController::class, 'store']);
