<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class StoreController extends Controller
{
    /**
     * Display a listing of stores.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Store::with(['user', 'products'])
            ->where('status', 'active');

        if ($request->has('country')) {
            $query->where('country', $request->country);
        }

        if ($request->has('continent')) {
            $query->where('country', 'like', $request->continent . '%');
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $stores = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $stores
        ]);
    }

    /**
     * Store a newly created store.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user->isSeller()) {
            return response()->json([
                'success' => false,
                'message' => 'Only sellers can create stores'
            ], 403);
        }

        if ($user->store) {
            return response()->json([
                'success' => false,
                'message' => 'User already has a store'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'country' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'address' => 'required|string',
            'postal_code' => 'required|string|max:20',
            'phone' => 'required|string|max:20',
            'email' => 'required|email',
            'website' => 'nullable|url',
            'payment_methods' => 'nullable|array',
            'shipping_methods' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $store = Store::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'description' => $request->description,
            'country' => $request->country,
            'city' => $request->city,
            'address' => $request->address,
            'postal_code' => $request->postal_code,
            'phone' => $request->phone,
            'email' => $request->email,
            'website' => $request->website,
            'payment_methods' => $request->payment_methods,
            'shipping_methods' => $request->shipping_methods,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Store created successfully',
            'data' => $store->load('user')
        ], 201);
    }

    /**
     * Display the specified store.
     */
    public function show(string $id): JsonResponse
    {
        $store = Store::with(['user', 'products' => function ($query) {
            $query->where('status', 'active');
        }])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $store
        ]);
    }

    /**
     * Update the specified store.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $store = Store::findOrFail($id);

        if ($store->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'country' => 'sometimes|string|max:100',
            'city' => 'sometimes|string|max:100',
            'address' => 'sometimes|string',
            'postal_code' => 'sometimes|string|max:20',
            'phone' => 'sometimes|string|max:20',
            'email' => 'sometimes|email',
            'website' => 'nullable|url',
            'payment_methods' => 'nullable|array',
            'shipping_methods' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $store->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Store updated successfully',
            'data' => $store->load('user')
        ]);
    }

    /**
     * Remove the specified store.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $store = Store::findOrFail($id);

        if ($store->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $store->delete();

        return response()->json([
            'success' => true,
            'message' => 'Store deleted successfully'
        ]);
    }

    /**
     * Get the authenticated user's store.
     */
    public function myStore(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $user->store;

        if (!$store) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $store->load(['user', 'products'])
        ]);
    }

    /**
     * Update store status.
     */
    public function updateStatus(Request $request, Store $store): JsonResponse
    {
        $user = $request->user();

        if ($store->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,active,suspended,closed'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $store->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Store status updated successfully',
            'data' => $store
        ]);
    }
}
