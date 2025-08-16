<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Negotiation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'product_id',
        'store_id',
        'original_price',
        'proposed_price',
        'final_price',
        'status',
        'buyer_message_en',
        'buyer_message_fr',
        'buyer_message_es',
        'seller_message_en',
        'seller_message_fr',
        'seller_message_es',
        'original_language',
        'is_translated',
        'expires_at',
        'accepted_at',
        'rejected_at',
        'metadata',
    ];

    protected $casts = [
        'original_price' => 'decimal:2',
        'proposed_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'is_translated' => 'boolean',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'pending')
                    ->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function isExpired()
    {
        return $this->expires_at <= now();
    }

    public function canBeAccepted()
    {
        return $this->status === 'pending' && !$this->isExpired();
    }

    public function canBeRejected()
    {
        return $this->status === 'pending' && !$this->isExpired();
    }

    public function accept($finalPrice = null)
    {
        if (!$this->canBeAccepted()) {
            return false;
        }

        $this->update([
            'status' => 'accepted',
            'final_price' => $finalPrice ?? $this->proposed_price,
            'accepted_at' => now(),
        ]);

        return true;
    }

    public function reject()
    {
        if (!$this->canBeRejected()) {
            return false;
        }

        $this->update([
            'status' => 'rejected',
            'rejected_at' => now(),
        ]);

        return true;
    }

    public function counterOffer($newPrice, $message = null)
    {
        if (!$this->canBeRejected()) {
            return false;
        }

        $this->update([
            'status' => 'counter_offered',
            'proposed_price' => $newPrice,
            'seller_message_' . $this->original_language => $message,
        ]);

        return true;
    }

    public function getDiscountPercentage()
    {
        if ($this->original_price <= 0) {
            return 0;
        }

        $discount = (($this->original_price - $this->proposed_price) / $this->original_price) * 100;
        return round($discount, 2);
    }

    public function getMessageByLanguage($language = 'en')
    {
        $field = 'buyer_message_' . $language;
        if (isset($this->$field) && !empty($this->$field)) {
            return $this->$field;
        }

        // Fallback to original language
        $field = 'buyer_message_' . $this->original_language;
        return $this->$field ?? '';
    }
}
