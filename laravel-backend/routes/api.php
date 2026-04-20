<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// Apna Controller yahan lazmi import karein
use App\Http\Controllers\ProductController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrderController;



// Jab apka frontend request bheje, jaise: axios.post('http://localhost:8000/api/product/add')
Route::prefix('product')->group(function () {
    Route::post('/add', [ProductController::class, 'addProduct']);
    Route::get('/list', [ProductController::class, 'listProducts']);
    Route::post('/remove', [ProductController::class, 'removeProduct']);
    Route::post('/update', [ProductController::class, 'updateProduct']);
    Route::post('/single', [ProductController::class, 'singleProduct']);
});

// Open Routes (Bina Token ke)
Route::prefix('user')->group(function () {
    Route::post('/send-otp', [UserController::class, 'sendOTP']);
    Route::post('/register', [UserController::class, 'registerUser']);
    Route::post('/login', [UserController::class, 'loginUser']);
    Route::post('/admin', [UserController::class, 'adminLogin']);
    Route::post('/google-login', [UserController::class, 'googleLogin']);
});

// Protected Routes (Sirf logged-in users ke liye - Node ka 'authUser' middleware)
Route::middleware('auth:sanctum')->prefix('user')->group(function () {
    Route::post('/add-to-wishlist', [UserController::class, 'addToWishlist']);
    Route::post('/get-wishlist', [UserController::class, 'getUserWishlist']);
});



// User Order Routes (Sirf Logged-in users ke liye - Node ka 'authUser' middleware)
Route::middleware('auth:sanctum')->prefix('order')->group(function () {
    Route::post('/place', [OrderController::class, 'placeOrder']);
    Route::post('/stripe', [OrderController::class, 'placeOrderStripe']);
    Route::post('/userorders', [OrderController::class, 'userOrders']);
    Route::post('/verifyStripe', [OrderController::class, 'verifyStripe']);
});

// Admin Order Routes (Abhi ke liye inhe open rakhte hain, baad mein inpe Admin Middleware lagayenge)
Route::prefix('order')->group(function () {
    Route::post('/list', [OrderController::class, 'allOrders']);
    Route::post('/status', [OrderController::class, 'updateStatus']);
    Route::post('/delete', [OrderController::class, 'deleteOrder']);
    Route::get('/unread-count', [OrderController::class, 'getUnreadOrdersCount']);
    Route::put('/mark-read/{orderId}', [OrderController::class, 'markOrderAsRead']);
    Route::put('/mark-all-read', [OrderController::class, 'markAllOrdersAsRead']);
});