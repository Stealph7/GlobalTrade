<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class PaymentController extends Controller
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Create payment intent for Stripe.
     */
    public function createPaymentIntent(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|in:stripe,paypal',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::findOrFail($request->order_id);

        if ($order->buyer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($order->payment_status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Order already paid'
            ], 400);
        }

        try {
            if ($request->payment_method === 'stripe') {
                $paymentIntent = PaymentIntent::create([
                    'amount' => (int) ($order->total_amount * 100), // Convert to cents
                    'currency' => strtolower($order->currency),
                    'metadata' => [
                        'order_id' => $order->id,
                        'buyer_id' => $order->buyer_id,
                        'seller_id' => $order->seller_id,
                    ],
                ]);

                $order->update([
                    'payment_intent_id' => $paymentIntent->id,
                ]);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'client_secret' => $paymentIntent->client_secret,
                        'payment_intent_id' => $paymentIntent->id,
                    ]
                ]);
            } else {
                // PayPal implementation would go here
                return response()->json([
                    'success' => false,
                    'message' => 'PayPal not implemented yet'
                ], 501);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment intent creation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Confirm payment.
     */
    public function confirmPayment(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'payment_intent_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::findOrFail($request->order_id);

        if ($order->buyer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        try {
            $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

            if ($paymentIntent->status === 'succeeded') {
                $order->update([
                    'payment_status' => 'completed',
                    'status' => 'confirmed',
                ]);

                // TODO: Send confirmation emails
                // TODO: Update seller notifications
                // TODO: Generate invoice

                return response()->json([
                    'success' => true,
                    'message' => 'Payment confirmed successfully',
                    'data' => $order
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not completed',
                    'data' => ['status' => $paymentIntent->status]
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment confirmation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Refund payment.
     */
    public function refundPayment(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'amount' => 'nullable|numeric|min:0',
            'reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::findOrFail($request->order_id);

        if ($order->buyer_id !== $user->id && $order->seller_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($order->payment_status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Order not paid'
            ], 400);
        }

        try {
            $refundAmount = $request->amount ?? $order->total_amount;

            // TODO: Implement actual refund logic with Stripe/PayPal
            // For now, just update the order status

            $order->update([
                'status' => 'refunded',
                'notes' => 'Refund requested: ' . $request->reason,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Refund requested successfully',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Refund request failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stripe webhook handler.
     */
    public function stripeWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sigHeader, $endpointSecret
            );
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Webhook signature verification failed'
            ], 400);
        }

        switch ($event->type) {
            case 'payment_intent.succeeded':
                $paymentIntent = $event->data->object;
                $this->handlePaymentSuccess($paymentIntent);
                break;
            case 'payment_intent.payment_failed':
                $paymentIntent = $event->data->object;
                $this->handlePaymentFailure($paymentIntent);
                break;
        }

        return response()->json(['success' => true]);
    }

    /**
     * PayPal webhook handler.
     */
    public function paypalWebhook(Request $request): JsonResponse
    {
        // TODO: Implement PayPal webhook handling
        return response()->json([
            'success' => false,
            'message' => 'PayPal webhooks not implemented yet'
        ], 501);
    }

    /**
     * Handle successful payment.
     */
    private function handlePaymentSuccess($paymentIntent): void
    {
        $orderId = $paymentIntent->metadata->order_id ?? null;
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                $order->update([
                    'payment_status' => 'completed',
                    'status' => 'confirmed',
                ]);
            }
        }
    }

    /**
     * Handle failed payment.
     */
    private function handlePaymentFailure($paymentIntent): void
    {
        $orderId = $paymentIntent->metadata->order_id ?? null;
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                $order->update([
                    'payment_status' => 'failed',
                    'status' => 'pending',
                ]);
            }
        }
    }
}
