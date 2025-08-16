<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TranslationService
{
    protected $apiKey;
    protected $baseUrl = 'https://api-free.deepl.com/v2';
    protected $supportedLanguages = ['en', 'fr', 'es', 'de', 'it', 'pt', 'nl', 'pl', 'ru', 'ja', 'zh'];
    protected $cacheTtl = 86400; // 24 hours

    public function __construct()
    {
        $this->apiKey = config('services.deepl.api_key');
    }

    public function translate($text, $targetLanguage, $sourceLanguage = 'en')
    {
        if (empty($text) || $text === strip_tags($text)) {
            return $text;
        }

        // Check if we have a cached translation
        $cacheKey = $this->getCacheKey($text, $targetLanguage, $sourceLanguage);
        $cachedTranslation = Cache::get($cacheKey);
        
        if ($cachedTranslation) {
            return $cachedTranslation;
        }

        // Validate languages
        if (!$this->isLanguageSupported($targetLanguage) || !$this->isLanguageSupported($sourceLanguage)) {
            Log::warning("Unsupported language pair: {$sourceLanguage} -> {$targetLanguage}");
            return $text;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'DeepL-Auth-Key ' . $this->apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ])->post($this->baseUrl . '/translate', [
                'text' => $text,
                'source_lang' => strtoupper($sourceLanguage),
                'target_lang' => strtoupper($targetLanguage),
                'preserve_formatting' => 1,
                'tag_handling' => 'html',
            ]);

            if ($response->successful()) {
                $translation = $response->json('translations.0.text');
                
                // Cache the translation
                Cache::put($cacheKey, $translation, $this->cacheTtl);
                
                Log::info("Translation successful: {$sourceLanguage} -> {$targetLanguage}", [
                    'text_length' => strlen($text),
                    'translation_length' => strlen($translation),
                ]);

                return $translation;
            } else {
                Log::error("DeepL API error", [
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'text' => substr($text, 0, 100),
                ]);

                return $text;
            }
        } catch (\Exception $e) {
            Log::error("Translation service error", [
                'message' => $e->getMessage(),
                'text' => substr($text, 0, 100),
                'source_lang' => $sourceLanguage,
                'target_lang' => $targetLanguage,
            ]);

            return $text;
        }
    }

    public function translateModel($model, $fields, $targetLanguage, $sourceLanguage = 'en')
    {
        $translations = [];

        foreach ($fields as $field) {
            $sourceValue = $model->$field;
            
            if (empty($sourceValue)) {
                continue;
            }

            $translatedValue = $this->translate($sourceValue, $targetLanguage, $sourceLanguage);
            
            if ($translatedValue !== $sourceValue) {
                $translations[$field] = $translatedValue;
                
                // Cache the translation in database
                Translation::cacheTranslation(
                    get_class($model),
                    $model->id,
                    $field,
                    $targetLanguage,
                    $translatedValue,
                    $sourceLanguage,
                    'deepl'
                );
            }
        }

        return $translations;
    }

    public function translateBatch($texts, $targetLanguage, $sourceLanguage = 'en')
    {
        if (empty($texts)) {
            return [];
        }

        $translations = [];
        $batchSize = 50; // DeepL allows up to 50 texts per request
        $chunks = array_chunk($texts, $batchSize);

        foreach ($chunks as $chunk) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'DeepL-Auth-Key ' . $this->apiKey,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ])->post($this->baseUrl . '/translate', [
                    'text' => $chunk,
                    'source_lang' => strtoupper($sourceLanguage),
                    'target_lang' => strtoupper($targetLanguage),
                    'preserve_formatting' => 1,
                    'tag_handling' => 'html',
                ]);

                if ($response->successful()) {
                    $batchTranslations = $response->json('translations');
                    foreach ($batchTranslations as $index => $translation) {
                        $translations[] = $translation['text'];
                    }
                } else {
                    // Fallback to individual translations
                    foreach ($chunk as $text) {
                        $translations[] = $this->translate($text, $targetLanguage, $sourceLanguage);
                    }
                }
            } catch (\Exception $e) {
                Log::error("Batch translation error", [
                    'message' => $e->getMessage(),
                    'chunk_size' => count($chunk),
                ]);

                // Fallback to individual translations
                foreach ($chunk as $text) {
                    $translations[] = $this->translate($text, $targetLanguage, $sourceLanguage);
                }
            }
        }

        return $translations;
    }

    public function detectLanguage($text)
    {
        if (empty($text)) {
            return 'en';
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'DeepL-Auth-Key ' . $this->apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ])->post($this->baseUrl . '/detect', [
                'text' => $text,
            ]);

            if ($response->successful()) {
                $detectedLanguage = strtolower($response->json('detections.0.language'));
                return $this->isLanguageSupported($detectedLanguage) ? $detectedLanguage : 'en';
            }
        } catch (\Exception $e) {
            Log::error("Language detection error", [
                'message' => $e->getMessage(),
            ]);
        }

        return 'en';
    }

    public function getSupportedLanguages()
    {
        return $this->supportedLanguages;
    }

    public function isLanguageSupported($language)
    {
        return in_array(strtolower($language), $this->supportedLanguages);
    }

    protected function getCacheKey($text, $targetLanguage, $sourceLanguage)
    {
        return 'translation_' . md5($text . $targetLanguage . $sourceLanguage);
    }

    public function getUsage()
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'DeepL-Auth-Key ' . $this->apiKey,
            ])->get($this->baseUrl . '/usage');

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error("Failed to get DeepL usage", [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function isAvailable()
    {
        return !empty($this->apiKey);
    }
}
