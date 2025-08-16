<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ModerationService
{
    /**
     * Auto-moderate a product before approval
     */
    public function autoModerate(Product $product): array
    {
        $issues = [];
        $score = 100; // Start with perfect score

        // Check product name
        $nameIssues = $this->checkProductName($product);
        if (!empty($nameIssues)) {
            $issues = array_merge($issues, $nameIssues);
            $score -= 20;
        }

        // Check description
        $descriptionIssues = $this->checkDescription($product);
        if (!empty($descriptionIssues)) {
            $issues = array_merge($issues, $descriptionIssues);
            $score -= 15;
        }

        // Check images
        $imageIssues = $this->checkImages($product);
        if (!empty($imageIssues)) {
            $issues = array_merge($issues, $imageIssues);
            $score -= 10;
        }

        // Check pricing
        $pricingIssues = $this->checkPricing($product);
        if (!empty($pricingIssues)) {
            $issues = array_merge($issues, $pricingIssues);
            $score -= 15;
        }

        // Check store reputation
        $storeIssues = $this->checkStoreReputation($product->store);
        if (!empty($storeIssues)) {
            $issues = array_merge($issues, $storeIssues);
            $score -= 10;
        }

        // Determine approval status
        $approvalStatus = $this->determineApprovalStatus($score, $issues);
        
        // Update product status
        $product->update([
            'is_approved' => $approvalStatus === 'approved',
            'status' => $approvalStatus,
            'moderation_score' => $score,
            'moderation_notes' => !empty($issues) ? implode('; ', $issues) : null,
            'moderated_at' => now()
        ]);

        return [
            'status' => $approvalStatus,
            'score' => $score,
            'issues' => $issues,
            'requires_review' => $approvalStatus === 'pending_review'
        ];
    }

    /**
     * Check product name for issues
     */
    protected function checkProductName(Product $product): array
    {
        $issues = [];
        $name = strtolower($product->name_en);

        // Check for prohibited words
        $prohibitedWords = $this->getProhibitedWords();
        foreach ($prohibitedWords as $word) {
            if (Str::contains($name, $word)) {
                $issues[] = "Nom du produit contient des mots interdits: {$word}";
            }
        }

        // Check for excessive capitalization
        $uppercaseCount = strlen(preg_replace('/[^A-Z]/', '', $product->name_en));
        if ($uppercaseCount > strlen($product->name_en) * 0.3) {
            $issues[] = "Nom du produit contient trop de majuscules";
        }

        // Check for spam indicators
        if (preg_match('/\b(free|gratuit|100%|discount|promo|sale|offre|réduction)\b/i', $name)) {
            $issues[] = "Nom du produit contient des indicateurs de spam";
        }

        return $issues;
    }

    /**
     * Check product description for issues
     */
    protected function checkDescription(Product $product): array
    {
        $issues = [];
        $description = strtolower($product->description_en);

        // Check minimum length
        if (strlen($description) < 50) {
            $issues[] = "Description trop courte (minimum 50 caractères)";
        }

        // Check for excessive links
        $linkCount = substr_count($description, 'http');
        if ($linkCount > 2) {
            $issues[] = "Description contient trop de liens";
        }

        // Check for contact information
        if (preg_match('/\b(phone|téléphone|email|@|www\.)\b/i', $description)) {
            $issues[] = "Description contient des informations de contact";
        }

        // Check for prohibited content
        $prohibitedContent = $this->getProhibitedContent();
        foreach ($prohibitedContent as $content) {
            if (Str::contains($description, $content)) {
                $issues[] = "Description contient du contenu interdit";
            }
        }

        return $issues;
    }

    /**
     * Check product images for issues
     */
    protected function checkImages(Product $product): array
    {
        $issues = [];
        $images = $product->images ? json_decode($product->images, true) : [];

        // Check if images exist
        if (empty($images)) {
            $issues[] = "Aucune image de produit fournie";
        }

        // Check image count
        if (count($images) > 10) {
            $issues[] = "Trop d'images (maximum 10)";
        }

        // Check image URLs
        foreach ($images as $image) {
            if (!filter_var($image, FILTER_VALIDATE_URL)) {
                $issues[] = "URL d'image invalide détectée";
            }
        }

        return $issues;
    }

    /**
     * Check product pricing for issues
     */
    protected function checkPricing(Product $product): array
    {
        $issues = [];

        // Check for unrealistic prices
        if ($product->price <= 0) {
            $issues[] = "Prix du produit invalide";
        }

        if ($product->price > 1000000) {
            $issues[] = "Prix du produit suspect (trop élevé)";
        }

        // Check for price manipulation
        if ($product->original_price && $product->price > $product->original_price * 2) {
            $issues[] = "Prix actuel très supérieur au prix original";
        }

        // Check for suspicious discounts
        if ($product->original_price && $product->price < $product->original_price * 0.1) {
            $issues[] = "Remise suspecte (plus de 90%)";
        }

        return $issues;
    }

    /**
     * Check store reputation
     */
    protected function checkStoreReputation(Store $store): array
    {
        $issues = [];

        // Check store rating
        if ($store->rating < 3.0 && $store->total_reviews > 10) {
            $issues[] = "Boutique avec note faible ({$store->rating}/5)";
        }

        // Check store status
        if ($store->status !== 'active') {
            $issues[] = "Boutique non active (statut: {$store->status})";
        }

        // Check verification status
        if ($store->verification_status !== 'verified') {
            $issues[] = "Boutique non vérifiée";
        }

        return $issues;
    }

    /**
     * Determine approval status based on score and issues
     */
    protected function determineApprovalStatus(int $score, array $issues): string
    {
        if ($score >= 90 && empty($issues)) {
            return 'approved';
        } elseif ($score >= 70) {
            return 'approved';
        } elseif ($score >= 50) {
            return 'pending_review';
        } else {
            return 'rejected';
        }
    }

    /**
     * Manual moderation by admin
     */
    public function manualModerate(Product $product, string $status, string $notes = null, User $moderator = null): bool
    {
        try {
            $product->update([
                'is_approved' => $status === 'approved',
                'status' => $status,
                'moderation_notes' => $notes,
                'moderated_at' => now(),
                'moderated_by' => $moderator?->id
            ]);

            // Log moderation action
            Log::info('Product manually moderated', [
                'product_id' => $product->id,
                'status' => $status,
                'moderator_id' => $moderator?->id,
                'notes' => $notes
            ]);

            // Send notification to seller
            $this->notifySeller($product, $status, $notes);

            return true;

        } catch (\Exception $e) {
            Log::error('Error during manual moderation: ' . $e->getMessage(), [
                'product_id' => $product->id
            ]);
            return false;
        }
    }

    /**
     * Bulk moderate products
     */
    public function bulkModerate(array $productIds, string $status, string $notes = null, User $moderator = null): array
    {
        $results = [];
        
        foreach ($productIds as $productId) {
            $product = Product::find($productId);
            if ($product) {
                $success = $this->manualModerate($product, $status, $notes, $moderator);
                $results[] = [
                    'product_id' => $productId,
                    'success' => $success
                ];
            }
        }

        return $results;
    }

    /**
     * Get products pending moderation
     */
    public function getPendingModeration(int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return Product::where('status', 'pending_review')
            ->orWhere('is_approved', false)
            ->with(['store', 'category'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get moderation statistics
     */
    public function getModerationStats(): array
    {
        $totalProducts = Product::count();
        $approvedProducts = Product::where('is_approved', true)->count();
        $pendingProducts = Product::where('status', 'pending_review')->count();
        $rejectedProducts = Product::where('status', 'rejected')->count();

        return [
            'total' => $totalProducts,
            'approved' => $approvedProducts,
            'pending' => $pendingProducts,
            'rejected' => $rejectedProducts,
            'approval_rate' => $totalProducts > 0 ? round(($approvedProducts / $totalProducts) * 100, 2) : 0
        ];
    }

    /**
     * Get prohibited words list
     */
    protected function getProhibitedWords(): array
    {
        return Cache::remember('prohibited_words', 3600, function () {
            return [
                'fake', 'faux', 'replica', 'réplique', 'counterfeit', 'contrefaçon',
                'illegal', 'illégal', 'drugs', 'drogues', 'weapons', 'armes',
                'porn', 'pornographie', 'adult', 'adulte', 'sex', 'sexe'
            ];
        });
    }

    /**
     * Get prohibited content list
     */
    protected function getProhibitedContent(): array
    {
        return Cache::remember('prohibited_content', 3600, function () {
            return [
                'buy now', 'achetez maintenant', 'limited time', 'temps limité',
                'act fast', 'agissez vite', 'don\'t miss out', 'ne manquez pas',
                'exclusive offer', 'offre exclusive', 'secret', 'secret'
            ];
        });
    }

    /**
     * Notify seller about moderation result
     */
    protected function notifySeller(Product $product, string $status, string $notes = null): void
    {
        // This would integrate with your notification system
        // For now, we'll just log it
        Log::info('Seller notification sent', [
            'product_id' => $product->id,
            'seller_id' => $product->store->user_id,
            'status' => $status,
            'notes' => $notes
        ]);
    }

    /**
     * Schedule auto-moderation for existing products
     */
    public function scheduleAutoModeration(): void
    {
        $products = Product::whereNull('moderated_at')
            ->orWhere('moderated_at', '<', now()->subDays(30))
            ->get();

        foreach ($products as $product) {
            // Queue the moderation job
            // dispatch(new AutoModerateProduct($product));
            
            // For now, we'll do it synchronously
            $this->autoModerate($product);
        }
    }
}
