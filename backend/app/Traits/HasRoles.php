<?php

namespace App\Traits;

trait HasRoles
{
    /**
     * Check if user has a specific role
     */
    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }

        return in_array($this->role, $roles);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is moderator
     */
    public function isModerator(): bool
    {
        return $this->role === 'moderator';
    }

    /**
     * Check if user is seller
     */
    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    /**
     * Check if user is buyer
     */
    public function isBuyer(): bool
    {
        return $this->role === 'buyer';
    }

    /**
     * Check if user is admin or moderator
     */
    public function isAdminOrModerator(): bool
    {
        return $this->hasRole(['admin', 'moderator']);
    }

    /**
     * Check if user can moderate
     */
    public function canModerate(): bool
    {
        return $this->hasRole(['admin', 'moderator']);
    }

    /**
     * Check if user can manage stores
     */
    public function canManageStores(): bool
    {
        return $this->hasRole(['admin', 'moderator', 'seller']);
    }

    /**
     * Check if user can manage products
     */
    public function canManageProducts(): bool
    {
        return $this->hasRole(['admin', 'moderator', 'seller']);
    }

    /**
     * Check if user can view admin panel
     */
    public function canViewAdminPanel(): bool
    {
        return $this->hasRole(['admin', 'moderator']);
    }

    /**
     * Get user's role display name
     */
    public function getRoleDisplayName(): string
    {
        return match($this->role) {
            'admin' => 'Administrateur',
            'moderator' => 'Modérateur',
            'seller' => 'Vendeur',
            'buyer' => 'Acheteur',
            default => 'Utilisateur'
        };
    }

    /**
     * Get user's role permissions
     */
    public function getPermissions(): array
    {
        return match($this->role) {
            'admin' => [
                'manage_users',
                'manage_stores',
                'manage_products',
                'moderate_products',
                'view_reports',
                'manage_settings',
                'view_admin_panel'
            ],
            'moderator' => [
                'moderate_products',
                'view_reports',
                'view_admin_panel'
            ],
            'seller' => [
                'manage_own_store',
                'manage_own_products',
                'view_own_reports'
            ],
            'buyer' => [
                'place_orders',
                'view_own_orders',
                'send_messages'
            ],
            default => []
        };
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->getPermissions());
    }
}
