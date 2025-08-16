<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Negotiation;
use App\Models\Product;
use App\Models\Store;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NegotiationController extends Controller
{
    protected $translationService;

    public function __construct(TranslationService $translationService)
    {
        $this->translationService = $translationService;
    }

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $query = Negotiation::with(['product', 'store', 'buyer', 'seller']);

        if ($user->role === 'buyer') {
            $query->where('buyer_id', $user->id);
        } elseif ($user->role === 'seller') {
            $query->where('seller_id', $user->id);
        }

        $negotiations = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $negotiations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'proposed_price' => 'required|numeric|min:0.01',
            'message' => 'required|string|max:1000',
            'expires_in_days' => 'integer|min:1|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();
        $product = Product::with('store')->findOrFail($request->product_id);

        // Check if user is a buyer
        if ($user->role !== 'buyer') {
            return response()->json([
                'success' => false,
                'message' => 'Only buyers can initiate negotiations',
            ], 403);
        }

        // Check if product is negotiable
        if (!$product->is_negotiable) {
            return response()->json([
                'success' => false,
                'message' => 'This product is not negotiable',
            ], 400);
        }

        // Check if there's already an active negotiation
        $existingNegotiation = Negotiation::where('buyer_id', $user->id)
            ->where('product_id', $product->id)
            ->whereIn('status', ['pending', 'counter_offered'])
            ->first();

        if ($existingNegotiation) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active negotiation for this product',
            ], 400);
        }

        // Detect language of the message
        $detectedLanguage = $this->translationService->detectLanguage($request->message);
        
        // Create negotiation
        $negotiation = Negotiation::create([
            'buyer_id' => $user->id,
            'seller_id' => $product->store->user_id,
            'product_id' => $product->id,
            'store_id' => $product->store_id,
            'original_price' => $product->price,
            'proposed_price' => $request->proposed_price,
            'buyer_message_' . $detectedLanguage => $request->message,
            'original_language' => $detectedLanguage,
            'expires_at' => now()->addDays($request->expires_in_days ?? 7),
        ]);

        // Translate message to other languages if translation service is available
        if ($this->translationService->isAvailable()) {
            $this->translateNegotiationMessage($negotiation, $detectedLanguage);
        }

        $negotiation->load(['product', 'store', 'buyer', 'seller']);

        return response()->json([
            'success' => true,
            'message' => 'Negotiation created successfully',
            'data' => $negotiation,
        ], 201);
    }

    public function show(Negotiation $negotiation): JsonResponse
    {
        $user = Auth::user();

        // Check if user has access to this negotiation
        if ($user->id !== $negotiation->buyer_id && $user->id !== $negotiation->seller_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied',
            ], 403);
        }

        $negotiation->load(['product', 'store', 'buyer', 'seller']);

        return response()->json([
            'success' => true,
            'data' => $negotiation,
        ]);
    }

    public function respond(Request $request, Negotiation $negotiation): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => ['required', Rule::in(['accept', 'reject', 'counter_offer'])],
            'counter_price' => 'required_if:action,counter_offer|numeric|min:0.01',
            'message' => 'required_if:action,counter_offer|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();

        // Check if user is the seller
        if ($user->id !== $negotiation->seller_id) {
            return response()->json([
                'success' => false,
                'message' => 'Only the seller can respond to negotiations',
            ], 403);
        }

        // Check if negotiation can still be responded to
        if (!$negotiation->canBeAccepted() && !$negotiation->canBeRejected()) {
            return response()->json([
                'success' => false,
                'message' => 'This negotiation cannot be responded to',
            ], 400);
        }

        $action = $request->action;

        switch ($action) {
            case 'accept':
                $negotiation->accept();
                $message = 'Negotiation accepted successfully';
                break;

            case 'reject':
                $negotiation->reject();
                $message = 'Negotiation rejected';
                break;

            case 'counter_offer':
                $detectedLanguage = $this->translationService->detectLanguage($request->message);
                $negotiation->counterOffer($request->counter_price, $request->message);
                
                // Translate counter offer message
                if ($this->translationService->isAvailable()) {
                    $this->translateCounterOfferMessage($negotiation, $detectedLanguage);
                }
                
                $message = 'Counter offer sent successfully';
                break;
        }

        $negotiation->load(['product', 'store', 'buyer', 'seller']);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $negotiation,
        ]);
    }

    public function buyerRespond(Request $request, Negotiation $negotiation): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => ['required', Rule::in(['accept', 'reject'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();

        // Check if user is the buyer
        if ($user->id !== $negotiation->buyer_id) {
            return response()->json([
                'success' => false,
                'message' => 'Only the buyer can respond to counter offers',
            ], 403);
        }

        // Check if negotiation is a counter offer
        if ($negotiation->status !== 'counter_offered') {
            return response()->json([
                'success' => false,
                'message' => 'This negotiation is not a counter offer',
            ], 400);
        }

        $action = $request->action;

        if ($action === 'accept') {
            $negotiation->accept();
            $message = 'Counter offer accepted successfully';
        } else {
            $negotiation->reject();
            $message = 'Counter offer rejected';
        }

        $negotiation->load(['product', 'store', 'buyer', 'seller']);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $negotiation,
        ]);
    }

    public function getProductNegotiations(Product $product): JsonResponse
    {
        $user = Auth::user();

        // Check if user has access to this product's negotiations
        if ($user->role === 'buyer') {
            $negotiations = Negotiation::where('product_id', $product->id)
                ->where('buyer_id', $user->id)
                ->with(['buyer', 'seller'])
                ->orderBy('created_at', 'desc')
                ->get();
        } elseif ($user->role === 'seller' && $product->store->user_id === $user->id) {
            $negotiations = Negotiation::where('product_id', $product->id)
                ->with(['buyer', 'seller'])
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Access denied',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $negotiations,
        ]);
    }

    public function getStats(): JsonResponse
    {
        $user = Auth::user();
        $stats = [];

        if ($user->role === 'buyer') {
            $stats = [
                'total_negotiations' => Negotiation::where('buyer_id', $user->id)->count(),
                'pending_negotiations' => Negotiation::where('buyer_id', $user->id)->where('status', 'pending')->count(),
                'accepted_negotiations' => Negotiation::where('buyer_id', $user->id)->where('status', 'accepted')->count(),
                'rejected_negotiations' => Negotiation::where('buyer_id', $user->id)->where('status', 'rejected')->count(),
                'counter_offers_received' => Negotiation::where('buyer_id', $user->id)->where('status', 'counter_offered')->count(),
                'average_savings' => Negotiation::where('buyer_id', $user->id)
                    ->where('status', 'accepted')
                    ->avg(\Illuminate\Support\Facades\DB::raw('((original_price - final_price) / original_price) * 100')),
            ];
        } elseif ($user->role === 'seller') {
            $stats = [
                'total_negotiations' => Negotiation::where('seller_id', $user->id)->count(),
                'pending_negotiations' => Negotiation::where('seller_id', $user->id)->where('status', 'pending')->count(),
                'accepted_negotiations' => Negotiation::where('seller_id', $user->id)->where('status', 'accepted')->count(),
                'rejected_negotiations' => Negotiation::where('seller_id', $user->id)->where('status', 'rejected')->count(),
                'counter_offers_sent' => Negotiation::where('seller_id', $user->id)->where('status', 'counter_offered')->count(),
                'conversion_rate' => Negotiation::where('seller_id', $user->id)
                    ->whereIn('status', ['accepted', 'rejected'])
                    ->count() > 0 ? 
                    (Negotiation::where('seller_id', $user->id)->where('status', 'accepted')->count() / 
                     Negotiation::where('seller_id', $user->id)->whereIn('status', ['accepted', 'rejected'])->count()) * 100 : 0,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    protected function translateNegotiationMessage(Negotiation $negotiation, string $sourceLanguage): void
    {
        $targetLanguages = ['en', 'fr', 'es'];
        $sourceMessage = $negotiation->getMessageByLanguage($sourceLanguage);

        foreach ($targetLanguages as $targetLanguage) {
            if ($targetLanguage === $sourceLanguage) {
                continue;
            }

            $translatedMessage = $this->translationService->translate(
                $sourceMessage,
                $targetLanguage,
                $sourceLanguage
            );

            $field = 'buyer_message_' . $targetLanguage;
            $negotiation->update([
                $field => $translatedMessage,
                'is_translated' => true,
            ]);
        }
    }

    protected function translateCounterOfferMessage(Negotiation $negotiation, string $sourceLanguage): void
    {
        $targetLanguages = ['en', 'fr', 'es'];
        $sourceMessage = $negotiation->getMessageByLanguage($sourceLanguage);

        foreach ($targetLanguages as $targetLanguage) {
            if ($targetLanguage === $sourceLanguage) {
                continue;
            }

            $translatedMessage = $this->translationService->translate(
                $sourceMessage,
                $targetLanguage,
                $sourceLanguage
            );

            $field = 'seller_message_' . $targetLanguage;
            $negotiation->update([
                $field => $translatedMessage,
                'is_translated' => true,
            ]);
        }
    }
}
