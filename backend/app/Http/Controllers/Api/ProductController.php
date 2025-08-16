<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Display a listing of products with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['store', 'reviews'])
            ->where('status', 'active');

        // Apply filters
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('continent')) {
            $query->where('continent', $request->continent);
        }

        if ($request->has('country')) {
            $query->where('country', $request->country);
        }

        if ($request->has('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $products = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user->isSeller()) {
            return response()->json([
                'success' => false,
                'message' => 'Only sellers can create products'
            ], 403);
        }

        $store = $user->store;
        if (!$store || !$store->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found or inactive'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'currency' => 'required|string|size:3',
            'sku' => 'required|string|unique:products',
            'stock_quantity' => 'required|integer|min:0',
            'category' => 'required|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'continent' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'images' => 'required|array|min:1',
            'images.*' => 'string',
            'specifications' => 'nullable|array',
            'tags' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_negotiable' => 'boolean',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::create([
            'store_id' => $store->id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'original_price' => $request->original_price,
            'currency' => $request->currency,
            'sku' => $request->sku,
            'stock_quantity' => $request->stock_quantity,
            'category' => $request->category,
            'subcategory' => $request->subcategory,
            'continent' => $request->continent,
            'country' => $request->country,
            'images' => $request->images,
            'specifications' => $request->specifications,
            'tags' => $request->tags,
            'is_featured' => $request->boolean('is_featured', false),
            'is_negotiable' => $request->boolean('is_negotiable', false),
            'min_price' => $request->min_price,
            'max_price' => $request->max_price,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product->load('store')
        ], 201);
    }

    /**
     * Display the specified product.
     */
    public function show(string $id): JsonResponse
    {
        $product = Product::with(['store', 'reviews.user'])
            ->where('status', 'active')
            ->findOrFail($id);

        // Increment view count
        $product->increment('views_count');

        return response()->json([
            'success' => true,
            'data' => $product
        ]);
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $product = Product::findOrFail($id);

        if ($product->store->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'stock_quantity' => 'sometimes|integer|min:0',
            'category' => 'sometimes|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'continent' => 'sometimes|string|max:100',
            'country' => 'sometimes|string|max:100',
            'images' => 'sometimes|array|min:1',
            'images.*' => 'string',
            'specifications' => 'nullable|array',
            'tags' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_negotiable' => 'boolean',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $product->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product->load('store')
        ]);
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $product = Product::findOrFail($id);

        if ($product->store->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
    }

    /**
     * Get featured products.
     */
    public function featured(): JsonResponse
    {
        $products = Product::with(['store'])
            ->where('status', 'active')
            ->where('is_featured', true)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Get products by category.
     */
    public function byCategory(string $category): JsonResponse
    {
        $products = Product::with(['store'])
            ->where('status', 'active')
            ->where('category', $category)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Get products by continent.
     */
    public function byContinent(string $continent): JsonResponse
    {
        $products = Product::with(['store'])
            ->where('status', 'active')
            ->where('continent', $continent)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
}
