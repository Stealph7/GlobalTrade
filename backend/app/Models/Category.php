<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_fr',
        'name_es',
        'slug',
        'description',
        'description_fr',
        'description_es',
        'icon',
        'image',
        'parent_id',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the parent category.
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get the child categories.
     */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Get the products in this category.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'category', 'name');
    }

    /**
     * Scope a query to only include active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include root categories.
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Check if category is active.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Check if category has children.
     */
    public function hasChildren(): bool
    {
        return $this->children()->count() > 0;
    }

    /**
     * Get the localized name.
     */
    public function getLocalizedNameAttribute()
    {
        $locale = app()->getLocale();
        switch ($locale) {
            case 'fr':
                return $this->name_fr ?: $this->name;
            case 'es':
                return $this->name_es ?: $this->name;
            default:
                return $this->name;
        }
    }

    /**
     * Get the localized description.
     */
    public function getLocalizedDescriptionAttribute()
    {
        $locale = app()->getLocale();
        switch ($locale) {
            case 'fr':
                return $this->description_fr ?: $this->description;
            case 'es':
                return $this->description_es ?: $this->description;
            default:
                return $this->description;
        }
    }
}
