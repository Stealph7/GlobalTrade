# 📚 Documentation API GLOBALTRade

## 🚀 Vue d'ensemble

L'API GLOBALTRade est une API RESTful complète pour la plateforme e-commerce B2B/B2C internationale. Elle permet la gestion des utilisateurs, boutiques, produits, commandes, paiements, négociations, traductions, modération et commissions.

## 🔐 Authentification

L'API utilise Laravel Sanctum pour l'authentification. Toutes les routes protégées nécessitent un token Bearer.

### Endpoints d'authentification

```http
POST /api/register
POST /api/login
POST /api/logout (protégé)
GET /api/me (protégé)
PUT /api/profile (protégé)
PUT /api/change-password (protégé)
```

### Exemple d'utilisation

```bash
# Login
curl -X POST /api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "password"}'

# Utiliser le token
curl -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  /api/me
```

## 👥 Gestion des utilisateurs

### Rôles et permissions

- **admin** : Accès complet à toutes les fonctionnalités
- **moderator** : Modération des produits, rapports
- **seller** : Gestion de boutique et produits
- **buyer** : Achat et messagerie

### Vérification des rôles

```php
// Dans les contrôleurs
if (!Auth::user()->hasRole(['admin', 'moderator'])) {
    return response()->json(['message' => 'Accès non autorisé'], 403);
}
```

## 🏪 Gestion des boutiques

### Endpoints

```http
GET /api/stores - Liste des boutiques
POST /api/stores - Créer une boutique
GET /api/stores/{id} - Détails d'une boutique
PUT /api/stores/{id} - Modifier une boutique
DELETE /api/stores/{id} - Supprimer une boutique
GET /api/my-store - Ma boutique (vendeur)
PUT /api/stores/{store}/status - Modifier le statut
```

### Modèle de données

```json
{
  "name": "Nom de la boutique",
  "description": "Description de la boutique",
  "country": "FR",
  "city": "Paris",
  "address": "123 Rue de la Paix",
  "postal_code": "75001",
  "phone": "+33123456789",
  "email": "contact@boutique.com",
  "website": "https://boutique.com",
  "commission_rate": 15.0
}
```

## 📦 Gestion des produits

### Endpoints publics

```http
GET /api/products - Liste des produits
GET /api/products/featured - Produits en vedette
GET /api/products/category/{category} - Par catégorie
GET /api/products/continent/{continent} - Par continent
GET /api/products/{id} - Détails d'un produit
```

### Endpoints protégés

```http
POST /api/products - Créer un produit
PUT /api/products/{id} - Modifier un produit
DELETE /api/products/{id} - Supprimer un produit
GET /api/my-products - Mes produits (vendeur)
```

### Modèle de données

```json
{
  "name_en": "Product Name",
  "name_fr": "Nom du produit",
  "name_es": "Nombre del producto",
  "description_en": "Product description",
  "description_fr": "Description du produit",
  "description_es": "Descripción del producto",
  "price": 99.99,
  "original_price": 129.99,
  "is_negotiable": true,
  "stock_quantity": 100,
  "category_id": 1,
  "images": ["url1.jpg", "url2.jpg"],
  "origin_country": "FR",
  "origin_continent": "Europe"
}
```

## 🛒 Gestion des commandes

### Endpoints

```http
GET /api/orders - Liste des commandes
POST /api/orders - Créer une commande
GET /api/orders/{id} - Détails d'une commande
PUT /api/orders/{id} - Modifier une commande
DELETE /api/orders/{id} - Supprimer une commande
GET /api/my-orders - Mes commandes
PUT /api/orders/{order}/status - Modifier le statut
POST /api/orders/{order}/cancel - Annuler une commande
```

### Statuts des commandes

- `pending` - En attente
- `confirmed` - Confirmée
- `processing` - En cours de traitement
- `shipped` - Expédiée
- `delivered` - Livrée
- `cancelled` - Annulée
- `refunded` - Remboursée

## 💬 Messagerie

### Endpoints

```http
GET /api/messages - Liste des messages
POST /api/messages - Envoyer un message
GET /api/messages/{id} - Détails d'un message
PUT /api/messages/{id} - Modifier un message
DELETE /api/messages/{id} - Supprimer un message
GET /api/conversations - Mes conversations
GET /api/conversations/{userId} - Conversation avec un utilisateur
POST /api/messages/{message}/read - Marquer comme lu
```

## 💰 Paiements

### Endpoints

```http
POST /api/payments/create-intent - Créer une intention de paiement
POST /api/payments/confirm - Confirmer un paiement
POST /api/payments/refund - Rembourser un paiement
```

### Webhooks

```http
POST /api/webhooks/stripe - Webhook Stripe
POST /api/webhooks/paypal - Webhook PayPal
```

## 🤝 Négociations

### Endpoints

```http
GET /api/negotiations - Liste des négociations
POST /api/negotiations - Créer une négociation
GET /api/negotiations/{id} - Détails d'une négociation
PUT /api/negotiations/{id} - Modifier une négociation
DELETE /api/negotiations/{id} - Supprimer une négociation
POST /api/negotiations/{negotiation}/respond - Répondre (vendeur)
POST /api/negotiations/{negotiation}/buyer-respond - Répondre (acheteur)
GET /api/products/{product}/negotiations - Négociations d'un produit
GET /api/negotiations-stats - Statistiques des négociations
```

## 🌐 Traductions

### Endpoints

```http
POST /api/translate - Traduire un texte
POST /api/translate-batch - Traduire plusieurs textes
POST /api/detect-language - Détecter la langue
GET /api/supported-languages - Langues supportées
GET /api/translation-status - Statut du service
POST /api/products/{productId}/translate - Traduire un produit
POST /api/messages/{messageId}/translate - Traduire un message
```

### Langues supportées

- `en` - English
- `fr` - Français
- `es` - Español
- `de` - Deutsch
- `it` - Italiano
- `pt` - Português
- `nl` - Nederlands
- `pl` - Polski
- `ru` - Русский
- `ja` - 日本語
- `zh` - 中文

## ✅ Modération

### Endpoints

```http
GET /api/moderation/pending - Produits en attente de modération
POST /api/moderation/auto-moderate - Modération automatique
POST /api/moderation/manual-moderate - Modération manuelle
POST /api/moderation/bulk-moderate - Modération en lot
GET /api/moderation/stats - Statistiques de modération
GET /api/moderation/product-history/{product} - Historique d'un produit
POST /api/moderation/schedule-auto - Programmer la modération automatique
GET /api/moderation/products-by-status - Produits par statut
PUT /api/moderation/settings - Paramètres de modération
```

### Statuts de modération

- `approved` - Approuvé
- `pending_review` - En attente de révision
- `rejected` - Rejeté

## 💸 Commissions

### Endpoints

```http
GET /api/commissions/dashboard-stats - Statistiques du tableau de bord
GET /api/commissions/monthly-report - Rapport mensuel
GET /api/commissions/platform-report - Rapport de la plateforme
POST /api/commissions/apply - Appliquer une commission
GET /api/commissions/order/{order} - Commission d'une commande
GET /api/commissions/store-history - Historique des commissions d'une boutique
POST /api/commissions/mark-paid - Marquer comme payé
GET /api/commissions/settings - Paramètres des commissions
```

### Calcul des commissions

- **Taux par défaut** : 15%
- **Calcul** : `commission = subtotal * (taux / 100)`
- **Application automatique** : À la création de commande

## 📊 Réponses API

### Format standard

```json
{
  "success": true,
  "message": "Opération réussie",
  "data": {
    // Données de la réponse
  },
  "pagination": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 20,
    "total": 100
  }
}
```

### Codes de statut

- `200` - Succès
- `201` - Créé
- `400` - Requête invalide
- `401` - Non authentifié
- `403` - Accès interdit
- `404` - Non trouvé
- `422` - Erreur de validation
- `500` - Erreur serveur

### Gestion des erreurs

```json
{
  "success": false,
  "message": "Erreur de validation",
  "errors": {
    "field": ["Message d'erreur"]
  }
}
```

## 🔒 Sécurité

### Rate limiting

- **API publique** : 100 requêtes/minute
- **API authentifiée** : 1000 requêtes/minute
- **Uploads** : 10 requêtes/minute

### Validation des données

Toutes les entrées sont validées avec les règles Laravel :

```php
$validator = Validator::make($request->all(), [
    'email' => 'required|email|unique:users',
    'password' => 'required|min:8|confirmed',
    'name' => 'required|string|max:255'
]);
```

### Protection CSRF

Les routes API sont exemptées de la protection CSRF, mais utilisent l'authentification par token.

## 📝 Exemples d'utilisation

### Créer un produit

```bash
curl -X POST /api/products \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "name_en": "iPhone 15 Pro",
    "name_fr": "iPhone 15 Pro",
    "description_en": "Latest iPhone model",
    "description_fr": "Dernier modèle iPhone",
    "price": 999.99,
    "category_id": 1,
    "stock_quantity": 50,
    "is_negotiable": true
  }'
```

### Créer une commande

```bash
curl -X POST /api/orders \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "product_id": 1,
    "quantity": 2,
    "shipping_address": {
      "name": "John Doe",
      "address": "123 Main St",
      "city": "Paris",
      "postal_code": "75001",
      "country": "FR"
    }
  }'
```

### Traduire un texte

```bash
curl -X POST /api/translate \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "text": "Hello world",
    "target_language": "fr",
    "source_language": "en"
  }'
```

## 🚀 Déploiement

### Variables d'environnement requises

```env
# Base de données
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=globaltrade
DB_USERNAME=postgres
DB_PASSWORD=password

# Services externes
STRIPE_KEY=sk_test_...
STRIPE_SECRET=sk_test_...
PAYPAL_CLIENT_ID=...
PAYPAL_CLIENT_SECRET=...
DEEPL_API_KEY=...
SHIPSTATION_API_KEY=...
SHIPSTATION_API_SECRET=...

# Configuration GLOBALTRade
DEFAULT_COMMISSION_RATE=15.0
DEFAULT_CURRENCY=EUR
AUTO_TRANSLATE=true
MODERATION_ENABLED=true
```

### Commandes de déploiement

```bash
# Installation des dépendances
composer install --optimize-autoloader --no-dev

# Configuration de la base de données
php artisan migrate --force

# Génération de la clé d'application
php artisan key:generate

# Optimisation du cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Permissions des dossiers
chmod -R 775 storage bootstrap/cache
```

## 📚 Ressources additionnelles

- [Documentation Laravel](https://laravel.com/docs)
- [Laravel Sanctum](https://laravel.com/docs/sanctum)
- [Stripe API](https://stripe.com/docs/api)
- [PayPal API](https://developer.paypal.com/docs/api)
- [DeepL API](https://www.deepl.com/docs-api)
- [ShipStation API](https://www.shipstation.com/developer-api/)

## 🤝 Support

Pour toute question ou problème :

- **Email** : support@globaltrade.com
- **Documentation** : https://docs.globaltrade.com
- **GitHub** : https://github.com/globaltrade/api

---

*Dernière mise à jour : Janvier 2024*
*Version API : 1.0.0*
