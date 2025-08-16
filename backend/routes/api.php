<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\NegotiationController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\ModerationController;
use App\Http\Controllers\Api\CommissionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Product routes (public)
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/featured', [ProductController::class, 'featured']);
Route::get('/products/category/{category}', [ProductController::class, 'byCategory']);
Route::get('/products/continent/{continent}', [ProductController::class, 'byContinent']);
Route::get('/products/{id}', [ProductController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Store routes
    Route::apiResource('stores', StoreController::class);
    Route::get('/my-store', [StoreController::class, 'myStore']);
    Route::put('/stores/{store}/status', [StoreController::class, 'updateStatus']);

    // Product routes (protected)
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::get('/my-products', [ProductController::class, 'myProducts']);

    // Order routes
    Route::apiResource('orders', OrderController::class);
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
    Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    // Message routes
    Route::apiResource('messages', MessageController::class);
    Route::get('/conversations', [MessageController::class, 'conversations']);
    Route::get('/conversations/{userId}', [MessageController::class, 'conversation']);
    Route::post('/messages/{message}/read', [MessageController::class, 'markAsRead']);

    // Payment routes
    Route::post('/payments/create-intent', [PaymentController::class, 'createPaymentIntent']);
    Route::post('/payments/confirm', [PaymentController::class, 'confirmPayment']);
    Route::post('/payments/refund', [PaymentController::class, 'refundPayment']);

    // Negotiation routes
    Route::apiResource('negotiations', NegotiationController::class);
    Route::post('/negotiations/{negotiation}/respond', [NegotiationController::class, 'respond']);
    Route::post('/negotiations/{negotiation}/buyer-respond', [NegotiationController::class, 'buyerRespond']);
    Route::get('/products/{product}/negotiations', [NegotiationController::class, 'getProductNegotiations']);
    Route::get('/negotiations-stats', [NegotiationController::class, 'getStats']);

    // Translation routes
    Route::post('/translate', [TranslationController::class, 'translate']);
    Route::post('/translate-batch', [TranslationController::class, 'translateBatch']);
    Route::post('/detect-language', [TranslationController::class, 'detectLanguage']);
    Route::get('/supported-languages', [TranslationController::class, 'getSupportedLanguages']);
    Route::get('/translation-status', [TranslationController::class, 'getServiceStatus']);
    Route::post('/products/{productId}/translate', [TranslationController::class, 'translateProduct']);
    Route::post('/messages/{messageId}/translate', [TranslationController::class, 'translateMessage']);

    // Moderation routes
    Route::get('/moderation/pending', [ModerationController::class, 'getPendingModeration']);
    Route::post('/moderation/auto-moderate', [ModerationController::class, 'autoModerate']);
    Route::post('/moderation/manual-moderate', [ModerationController::class, 'manualModerate']);
    Route::post('/moderation/bulk-moderate', [ModerationController::class, 'bulkModerate']);
    Route::get('/moderation/stats', [ModerationController::class, 'getStats']);
    Route::get('/moderation/product-history/{product}', [ModerationController::class, 'getProductHistory']);
    Route::post('/moderation/schedule-auto', [ModerationController::class, 'scheduleAutoModeration']);
    Route::get('/moderation/products-by-status', [ModerationController::class, 'getProductsByStatus']);
    Route::put('/moderation/settings', [ModerationController::class, 'updateSettings']);

    // Commission routes
    Route::get('/commissions/dashboard-stats', [CommissionController::class, 'getDashboardStats']);
    Route::get('/commissions/monthly-report', [CommissionController::class, 'generateMonthlyReport']);
    Route::get('/commissions/platform-report', [CommissionController::class, 'generatePlatformReport']);
    Route::post('/commissions/apply', [CommissionController::class, 'applyCommission']);
    Route::get('/commissions/order/{order}', [CommissionController::class, 'getOrderCommission']);
    Route::get('/commissions/store-history', [CommissionController::class, 'getStoreCommissionHistory']);
    Route::post('/commissions/mark-paid', [CommissionController::class, 'markCommissionAsPaid']);
    Route::get('/commissions/settings', [CommissionController::class, 'getSettings']);
});

// Webhook routes (for payment providers)
Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook']);
Route::post('/webhooks/paypal', [PaymentController::class, 'paypalWebhook']);
