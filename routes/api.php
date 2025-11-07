<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\VehicleController;



Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('companies')->group(function () {
    Route::get('{company}/categories', [CompanyController::class, 'categories']);
    Route::get('{company}/products', [CompanyController::class, 'products']);
    Route::get('{company}/services', [CompanyController::class, 'services']);
    Route::get('{company}/stats', [CompanyController::class, 'stats']);
});

Route::apiResource('companies', CompanyController::class);


Route::prefix('categories')->group(function () {
    Route::get('{category}/products', [CategoryController::class, 'products']);
    Route::get('{category}/services', [CategoryController::class, 'services']);
    Route::get('{category}/stats', [CategoryController::class, 'stats']);
});

Route::apiResource('categories', CategoryController::class);


Route::apiResource('products', ProductController::class);


Route::apiResource('services', ServiceController::class);


Route::prefix('users')->group(function () {
    Route::get('{user}/carts', [UserController::class, 'carts']);
    Route::get('{user}/orders', [UserController::class, 'orders']);
    Route::post('{user}/roles/{role}', [UserController::class, 'assignRole']);
    Route::delete('{user}/roles/{role}', [UserController::class, 'removeRole']);
});

Route::apiResource('users', UserController::class);


Route::prefix('roles')->group(function () {
    Route::get('{role}/users', [RoleController::class, 'users']);
    Route::post('{role}/users/{user}', [RoleController::class, 'assignUser']);
    Route::delete('{role}/users/{user}', [RoleController::class, 'removeUser']);
});

Route::apiResource('roles', RoleController::class);


Route::prefix('carts')->group(function () {
    Route::post('{cart}/products/{product}', [CartController::class, 'addProduct']);
    Route::delete('{cart}/products/{product}', [CartController::class, 'removeProduct']);
    Route::post('{cart}/services/{service}', [CartController::class, 'addService']);
    Route::delete('{cart}/services/{service}', [CartController::class, 'removeService']);
    Route::post('{cart}/clear', [CartController::class, 'clear']);
});

Route::apiResource('carts', CartController::class);


Route::prefix('orders')->group(function () {
    Route::post('from-cart/{cart}', [OrderController::class, 'createFromCart']);
    Route::get('{order}/stats', [OrderController::class, 'stats']);
});

Route::apiResource('orders', OrderController::class);


Route::prefix('deliveries')->group(function () {
    Route::get('{delivery}/orders', [DeliveryController::class, 'orders']);
});

Route::apiResource('deliveries', DeliveryController::class);


Route::prefix('vehicles')->group(function () {
    Route::get('{vehicle}/deliveries', [VehicleController::class, 'deliveries']);
    Route::get('{vehicle}/stats', [VehicleController::class, 'stats']);
});

Route::apiResource('vehicles', VehicleController::class);