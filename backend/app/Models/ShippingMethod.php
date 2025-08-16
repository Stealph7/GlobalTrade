<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShippingMethod extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'carrier',
        'service_code',
        'description',
        'base_price',
        'price_per_kg',
        'estimated_days_min',
        'estimated_days_max',
        'is_active',
        'is_express',
        'supported_countries',
        'excluded_countries',
        'weight_limits',
        'dimension_limits',
        'metadata',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'is_active' => 'boolean',
        'is_express' => 'boolean',
        'supported_countries' => 'array',
        'excluded_countries' => 'array',
        'weight_limits' => 'array',
        'dimension_limits' => 'array',
        'metadata' => 'array',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeExpress($query)
    {
        return $query->where('is_express', true);
    }

    public function scopeByCarrier($query, $carrier)
    {
        return $query->where('carrier', $carrier);
    }

    public function calculateShippingCost($weight = 0, $distance = 0)
    {
        $cost = $this->base_price;
        
        if ($weight > 0) {
            $cost += $weight * $this->price_per_kg;
        }

        return round($cost, 2);
    }

    public function isAvailableForCountry($countryCode)
    {
        if (empty($this->supported_countries)) {
            return true;
        }

        if (in_array($countryCode, $this->excluded_countries ?? [])) {
            return false;
        }

        return in_array($countryCode, $this->supported_countries);
    }

    public function getEstimatedDeliveryDays()
    {
        if ($this->estimated_days_min === $this->estimated_days_max) {
            return $this->estimated_days_min;
        }

        return $this->estimated_days_min . '-' . $this->estimated_days_max;
    }
}
