<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'logo',
        'banner',
        'country',
        'city',
        'address',
        'postal_code',
        'phone',
        'email',
        'website',
        'status',
        'commission_rate',
        'payment_methods',
        'shipping_methods',
        'is_verified',
        'verified_at',
    ];

    protected $casts = [
        'payment_methods' => 'array',
        'shipping_methods' => 'array',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'commission_rate' => 'decimal:2',
    ];

    /**
     * Get the store owner.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the store's products.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Get the store's orders.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the store's active products.
     */
    public function activeProducts()
    {
        return $this->hasMany(Product::class)->where('status', 'active');
    }

    /**
     * Get the store's featured products.
     */
    public function featuredProducts()
    {
        return $this->hasMany(Product::class)->where('is_featured', true);
    }

    /**
     * Check if store is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if store is verified.
     */
    public function isVerified(): bool
    {
        return $this->is_verified;
    }
}
