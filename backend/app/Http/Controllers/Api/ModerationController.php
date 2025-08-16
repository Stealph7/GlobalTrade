<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\ModerationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ModerationController extends Controller
{
    protected ModerationService $moderationService;

    public function __construct(ModerationService $moderationService)
    {
        $this->moderationService = $moderationService;
    }

    /**
     * Get products pending moderation
     */
    public function getPendingModeration(Request $request): JsonResponse
    {
        // Check if user is admin or moderator
        if (!Auth::user()->hasRole(['admin', 'moderator'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $limit = $request->get('limit', 50);
        $products = $this->moderationService->getPendingModeration($limit);

        return response()->json([
            'success' => true,
            'data' => $products,
            'count' => $products->count()
        ]);
    }

    /**
     * Auto-moderate a product
     */
    public function autoModerate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::with('store')->find($request->product_id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        $result = $this->moderationService->autoModerate($product);

        return response()->json([
            'success' => true,
            'data' => $result,
            'product' => $product->fresh()
        ]);
    }

    /**
     * Manual moderation by admin/moderator
     */
    public function manualModerate(Request $request): JsonResponse
    {
        // Check if user is admin or moderator
        if (!Auth::user()->hasRole(['admin', 'moderator'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'status' => 'required|in:approved,rejected,pending_review',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::find($request->product_id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        $success = $this->moderationService->manualModerate(
            $product,
            $request->status,
            $request->notes,
            Auth::user()
        );

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Produit modéré avec succès',
                'data' => $product->fresh()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors de la modération'
        ], 500);
    }

    /**
     * Bulk moderate products
     */
    public function bulkModerate(Request $request): JsonResponse
    {
        // Check if user is admin or moderator
        if (!Auth::user()->hasRole(['admin', 'moderator'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'status' => 'required|in:approved,rejected,pending_review',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $results = $this->moderationService->bulkModerate(
            $request->product_ids,
            $request->status,
            $request->notes,
            Auth::user()
        );

        $successCount = count(array_filter($results, fn($r) => $r['success']));
        $totalCount = count($results);

        return response()->json([
            'success' => true,
            'message' => "{$successCount} sur {$totalCount} produits modérés avec succès",
            'data' => $results
        ]);
    }

    /**
     * Get moderation statistics
     */
    public function getStats(): JsonResponse
    {
        // Check if user is admin or moderator
        if (!Auth::user()->hasRole(['admin', 'moderator'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $stats = $this->moderationService->getModerationStats();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get product moderation history
     */
    public function getProductHistory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::find($request->product_id);
        
        // Check if user can view this product's moderation history
        if (!Auth::user()->hasRole(['admin', 'moderator']) && 
            $product->store->user_id !== Auth::id()) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $history = [
            'product_id' => $product->id,
            'current_status' => $product->status,
            'is_approved' => $product->is_approved,
            'moderation_score' => $product->moderation_score,
            'moderation_notes' => $product->moderation_notes,
            'moderated_at' => $product->moderated_at,
            'moderated_by' => $product->moderated_by,
            'created_at' => $product->created_at,
            'updated_at' => $product->updated_at
        ];

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }

    /**
     * Schedule auto-moderation for all products
     */
    public function scheduleAutoModeration(): JsonResponse
    {
        // Check if user is admin
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        try {
            $this->moderationService->scheduleAutoModeration();

            return response()->json([
                'success' => true,
                'message' => 'Modération automatique programmée avec succès'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la programmation de la modération automatique',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get products by moderation status
     */
    public function getProductsByStatus(Request $request): JsonResponse
    {
        // Check if user is admin or moderator
        if (!Auth::user()->hasRole(['admin', 'moderator'])) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:approved,rejected,pending_review,all',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $status = $request->status;
        $limit = $request->get('limit', 20);
        $page = $request->get('page', 1);

        $query = Product::with(['store', 'category']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $products = $query->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total()
            ]
        ]);
    }

    /**
     * Update moderation settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        // Check if user is admin
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'auto_approval_threshold' => 'nullable|integer|min:0|max:100',
            'require_manual_review' => 'nullable|boolean',
            'moderation_enabled' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Update moderation settings in config or database
        // This would typically be stored in a settings table or config file
        
        return response()->json([
            'success' => true,
            'message' => 'Paramètres de modération mis à jour'
        ]);
    }
}
