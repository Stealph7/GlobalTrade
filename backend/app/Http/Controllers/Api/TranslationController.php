<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TranslationController extends Controller
{
    protected $translationService;

    public function __construct(TranslationService $translationService)
    {
        $this->translationService = $translationService;
    }

    public function translate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'text' => 'required|string|max:5000',
            'target_language' => 'required|string|size:2',
            'source_language' => 'string|size:2',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->translationService->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Translation service is not available',
            ], 503);
        }

        $text = $request->text;
        $targetLanguage = $request->target_language;
        $sourceLanguage = $request->source_language ?? 'en';

        try {
            $translatedText = $this->translationService->translate(
                $text,
                $targetLanguage,
                $sourceLanguage
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'original_text' => $text,
                    'translated_text' => $translatedText,
                    'source_language' => $sourceLanguage,
                    'target_language' => $targetLanguage,
                    'is_translated' => $translatedText !== $text,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Translation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function translateBatch(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'texts' => 'required|array|min:1|max:50',
            'texts.*' => 'string|max:1000',
            'target_language' => 'required|string|size:2',
            'source_language' => 'string|size:2',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->translationService->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Translation service is not available',
            ], 503);
        }

        $texts = $request->texts;
        $targetLanguage = $request->target_language;
        $sourceLanguage = $request->source_language ?? 'en';

        try {
            $translatedTexts = $this->translationService->translateBatch(
                $texts,
                $targetLanguage,
                $sourceLanguage
            );

            $results = [];
            foreach ($texts as $index => $originalText) {
                $results[] = [
                    'original_text' => $originalText,
                    'translated_text' => $translatedTexts[$index] ?? $originalText,
                    'is_translated' => ($translatedTexts[$index] ?? $originalText) !== $originalText,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'translations' => $results,
                    'source_language' => $sourceLanguage,
                    'target_language' => $targetLanguage,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Batch translation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function detectLanguage(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'text' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->translationService->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Language detection service is not available',
            ], 503);
        }

        try {
            $detectedLanguage = $this->translationService->detectLanguage($request->text);

            return response()->json([
                'success' => true,
                'data' => [
                    'text' => $request->text,
                    'detected_language' => $detectedLanguage,
                    'confidence' => 'high', // DeepL doesn't provide confidence scores
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Language detection failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getSupportedLanguages(): JsonResponse
    {
        $languages = $this->translationService->getSupportedLanguages();

        return response()->json([
            'success' => true,
            'data' => [
                'languages' => $languages,
                'count' => count($languages),
            ],
        ]);
    }

    public function getServiceStatus(): JsonResponse
    {
        $isAvailable = $this->translationService->isAvailable();
        $usage = null;

        if ($isAvailable) {
            try {
                $usage = $this->translationService->getUsage();
            } catch (\Exception $e) {
                // Usage info not available
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'service_available' => $isAvailable,
                'service_name' => 'DeepL',
                'usage' => $usage,
            ],
        ]);
    }

    public function translateProduct(Request $request, $productId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'target_language' => 'required|string|size:2',
            'fields' => 'array',
            'fields.*' => 'string|in:name,description,short_description',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->translationService->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Translation service is not available',
            ], 503);
        }

        // Find the product
        $product = \App\Models\Product::findOrFail($productId);
        $targetLanguage = $request->target_language;
        $fields = $request->fields ?? ['name', 'description'];

        try {
            $translations = $this->translationService->translateModel(
                $product,
                $fields,
                $targetLanguage,
                'en'
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'product_id' => $productId,
                    'target_language' => $targetLanguage,
                    'translations' => $translations,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product translation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function translateMessage(Request $request, $messageId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'target_language' => 'required|string|size:2',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->translationService->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Translation service is not available',
            ], 503);
        }

        // Find the message
        $message = \App\Models\Message::findOrFail($messageId);
        $user = Auth::user();

        // Check if user has access to this message
        if ($user->id !== $message->sender_id && $user->id !== $message->receiver_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied',
            ], 403);
        }

        $targetLanguage = $request->target_language;
        $fields = ['message'];

        try {
            $translations = $this->translationService->translateModel(
                $message,
                $fields,
                $targetLanguage,
                $message->original_language ?? 'en'
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'message_id' => $messageId,
                    'target_language' => $targetLanguage,
                    'translations' => $translations,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Message translation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
