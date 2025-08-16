<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CommissionController extends Controller
{
    protected CommissionService $commissionService;

    public function __construct(CommissionService $commissionService)
    {
        $this->commissionService = $commissionService;
    }

    /**
     * Get commission statistics for dashboard
     */
    public function getDashboardStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $store = null;

        // If user is seller, get their store stats
        if ($user->isSeller()) {
            $store = $user->store;
            if (!$store) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucune boutique trouvée pour cet utilisateur'
                ], 404);
            }
        }

        // Check if user can view commission stats
        if (!$user->hasRole(['admin', 'moderator', 'seller'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $stats = $this->commissionService->getDashboardStats($store);

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Generate monthly commission report
     */
    public function generateMonthlyReport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'year_month' => 'required|date_format:Y-m',
            'store_id' => 'nullable|exists:stores,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        $store = null;

        if ($request->store_id) {
            $store = Store::find($request->store_id);
            
            // Check if user can view this store's report
            if (!$user->hasRole(['admin', 'moderator']) && 
                $store->user_id !== $user->id) {
                return response()->json(['message' => 'Accès non autorisé'], 403);
            }
        } elseif ($user->isSeller()) {
            $store = $user->store;
        }

        // Check if user can view commission reports
        if (!$user->hasRole(['admin', 'moderator', 'seller'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $report = $this->commissionService->generateMonthlyReport(
            $store ?? new Store(),
            $request->year_month
        );

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    /**
     * Generate platform-wide commission report (admin only)
     */
    public function generatePlatformReport(Request $request): JsonResponse
    {
        // Check if user is admin
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'year_month' => 'required|date_format:Y-m'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $report = $this->commissionService->generatePlatformReport($request->year_month);

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    /**
     * Apply commission to an order
     */
    public function applyCommission(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::with('store')->find($request->order_id);
        
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);
        }

        // Check if user can apply commission to this order
        $user = Auth::user();
        if (!$user->hasRole(['admin', 'moderator']) && 
            $order->store->user_id !== $user->id) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $success = $this->commissionService->applyCommission($order);

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Commission appliquée avec succès',
                'data' => [
                    'order_id' => $order->id,
                    'commission_amount' => $order->commission_amount,
                    'total_amount' => $order->total_amount
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors de l\'application de la commission'
        ], 500);
    }

    /**
     * Get commission details for an order
     */
    public function getOrderCommission(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::with(['store', 'commissionInvoice'])->find($request->order_id);
        
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);
        }

        // Check if user can view this order's commission
        $user = Auth::user();
        if (!$user->hasRole(['admin', 'moderator']) && 
            $order->store->user_id !== $user->id &&
            $order->buyer_id !== $user->id) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $commissionData = [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'store_name' => $order->store->name,
            'subtotal' => $order->subtotal,
            'commission_rate' => $this->commissionService->getCommissionRate($order->store),
            'commission_amount' => $order->commission_amount,
            'total_amount' => $order->total_amount,
            'currency' => $order->currency,
            'created_at' => $order->created_at
        ];

        return response()->json([
            'success' => true,
            'data' => $commissionData
        ]);
    }

    /**
     * Get commission history for a store
     */
    public function getStoreCommissionHistory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $store = Store::find($request->store_id);
        $user = Auth::user();

        // Check if user can view this store's commission history
        if (!$user->hasRole(['admin', 'moderator']) && 
            $store->user_id !== $user->id) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $query = Order::where('store_id', $store->id)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('commission_amount');

        if ($request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        $limit = $request->get('limit', 20);
        $page = $request->get('page', 1);

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        $commissionHistory = $orders->map(function ($order) {
            return [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'date' => $order->created_at->format('Y-m-d'),
                'subtotal' => $order->subtotal,
                'commission_amount' => $order->commission_amount,
                'commission_rate' => $this->commissionService->getCommissionRate($order->store),
                'total_amount' => $order->total_amount
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $commissionHistory,
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total()
            ],
            'summary' => [
                'total_orders' => $orders->total(),
                'total_commission' => $orders->sum('commission_amount'),
                'average_commission' => $orders->avg('commission_amount')
            ]
        ]);
    }

    /**
     * Mark commission as paid
     */
    public function markCommissionAsPaid(Request $request): JsonResponse
    {
        // Check if user is admin
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'invoice_id' => 'required|exists:invoices,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $invoice = \App\Models\Invoice::find($request->invoice_id);
        
        if (!$invoice || $invoice->type !== 'commission') {
            return response()->json([
                'success' => false,
                'message' => 'Facture de commission non trouvée'
            ], 404);
        }

        $success = $this->commissionService->markCommissionAsPaid($invoice);

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Commission marquée comme payée',
                'data' => $invoice->fresh()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors du marquage de la commission'
        ], 500);
    }

    /**
     * Get commission settings
     */
    public function getSettings(): JsonResponse
    {
        // Check if user is admin
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $settings = [
            'default_commission_rate' => 15.0,
            'commission_currency' => 'EUR',
            'commission_payment_terms' => 30, // days
            'auto_commission_enabled' => true,
            'commission_invoice_required' => true
        ];

        return response()->json([
            'success' => true,
            'data' => $settings
        ]);
    }
}
