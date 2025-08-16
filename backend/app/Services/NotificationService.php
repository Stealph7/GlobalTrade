<?php

namespace App\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Send welcome email to new user
     */
    public function sendWelcomeEmail(User $user): bool
    {
        try {
            $data = [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleDisplayName(),
                'verification_url' => url('/verify-email/' . $user->id)
            ];

            Mail::send('emails.welcome', $data, function ($message) use ($user) {
                $message->to($user->email, $user->name)
                        ->subject('Bienvenue sur GLOBALTRade !');
            });

            Log::info('Welcome email sent', ['user_id' => $user->id]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending welcome email: ' . $e->getMessage(), [
                'user_id' => $user->id
            ]);
            return false;
        }
    }

    /**
     * Send product approval notification
     */
    public function sendProductApprovalNotification(Product $product, string $status, string $notes = null): bool
    {
        try {
            $seller = $product->store->user;
            $data = [
                'product_name' => $product->name_en,
                'store_name' => $product->store->name,
                'status' => $status,
                'notes' => $notes,
                'product_url' => url('/products/' . $product->id)
            ];

            Mail::send('emails.product-approval', $data, function ($message) use ($seller) {
                $message->to($seller->email, $seller->name)
                        ->subject('Votre produit a été modéré - GLOBALTRade');
            });

            Log::info('Product approval notification sent', [
                'product_id' => $product->id,
                'seller_id' => $seller->id,
                'status' => $status
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending product approval notification: ' . $e->getMessage(), [
                'product_id' => $product->id
            ]);
            return false;
        }
    }

    /**
     * Send order confirmation email
     */
    public function sendOrderConfirmation(Order $order): bool
    {
        try {
            $buyer = $order->buyer;
            $seller = $order->seller;
            $store = $order->store;

            // Send to buyer
            $buyerData = [
                'name' => $buyer->name,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'store_name' => $store->name,
                'order_url' => url('/orders/' . $order->id)
            ];

            Mail::send('emails.order-confirmation-buyer', $buyerData, function ($message) use ($buyer) {
                $message->to($buyer->email, $buyer->name)
                        ->subject('Confirmation de commande - GLOBALTRade');
            });

            // Send to seller
            $sellerData = [
                'name' => $seller->name,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'buyer_name' => $buyer->name,
                'order_url' => url('/dashboard/orders/' . $order->id)
            ];

            Mail::send('emails.order-confirmation-seller', $sellerData, function ($message) use ($seller) {
                $message->to($seller->email, $seller->name)
                        ->subject('Nouvelle commande reçue - GLOBALTRade');
            });

            Log::info('Order confirmation emails sent', ['order_id' => $order->id]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending order confirmation: ' . $e->getMessage(), [
                'order_id' => $order->id
            ]);
            return false;
        }
    }

    /**
     * Send order status update notification
     */
    public function sendOrderStatusUpdate(Order $order, string $oldStatus, string $newStatus): bool
    {
        try {
            $buyer = $order->buyer;
            $seller = $order->seller;

            $data = [
                'order_number' => $order->order_number,
                'old_status' => $this->getStatusDisplayName($oldStatus),
                'new_status' => $this->getStatusDisplayName($newStatus),
                'order_url' => url('/orders/' . $order->id)
            ];

            // Send to buyer
            Mail::send('emails.order-status-update', $data, function ($message) use ($buyer) {
                $message->to($buyer->email, $buyer->name)
                        ->subject('Mise à jour de votre commande - GLOBALTRade');
            });

            // Send to seller if status is shipping-related
            if (in_array($newStatus, ['shipped', 'delivered'])) {
                $sellerData = array_merge($data, [
                    'tracking_number' => $order->tracking_number,
                    'shipping_carrier' => $order->shipping_carrier
                ]);

                Mail::send('emails.order-status-update-seller', $sellerData, function ($message) use ($seller) {
                    $message->to($seller->email, $seller->name)
                            ->subject('Mise à jour de commande - GLOBALTRade');
                });
            }

            Log::info('Order status update notification sent', [
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending order status update: ' . $e->getMessage(), [
                'order_id' => $order->id
            ]);
            return false;
        }
    }

    /**
     * Send commission invoice notification
     */
    public function sendCommissionInvoiceNotification(Order $order, float $commissionAmount): bool
    {
        try {
            $seller = $order->seller;
            $data = [
                'name' => $seller->name,
                'order_number' => $order->order_number,
                'commission_amount' => $commissionAmount,
                'currency' => $order->currency,
                'commission_rate' => 15.0,
                'invoice_url' => url('/dashboard/invoices/commission/' . $order->id)
            ];

            Mail::send('emails.commission-invoice', $data, function ($message) use ($seller) {
                $message->to($seller->email, $seller->name)
                        ->subject('Facture de commission - GLOBALTRade');
            });

            Log::info('Commission invoice notification sent', [
                'order_id' => $order->id,
                'seller_id' => $seller->id,
                'commission_amount' => $commissionAmount
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending commission invoice notification: ' . $e->getMessage(), [
                'order_id' => $order->id
            ]);
            return false;
        }
    }

    /**
     * Send new message notification
     */
    public function sendNewMessageNotification(User $sender, User $receiver, string $messagePreview): bool
    {
        try {
            $data = [
                'sender_name' => $sender->name,
                'message_preview' => $messagePreview,
                'conversation_url' => url('/messages/conversation/' . $sender->id)
            ];

            Mail::send('emails.new-message', $data, function ($message) use ($receiver) {
                $message->to($receiver->email, $receiver->name)
                        ->subject('Nouveau message reçu - GLOBALTRade');
            });

            Log::info('New message notification sent', [
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending new message notification: ' . $e->getMessage(), [
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id
            ]);
            return false;
        }
    }

    /**
     * Send store verification notification
     */
    public function sendStoreVerificationNotification(Store $store, string $status): bool
    {
        try {
            $owner = $store->user;
            $data = [
                'name' => $owner->name,
                'store_name' => $store->name,
                'status' => $status,
                'store_url' => url('/stores/' . $store->id)
            ];

            Mail::send('emails.store-verification', $data, function ($message) use ($owner) {
                $message->to($owner->email, $owner->name)
                        ->subject('Statut de vérification de votre boutique - GLOBALTRade');
            });

            Log::info('Store verification notification sent', [
                'store_id' => $store->id,
                'owner_id' => $owner->id,
                'status' => $status
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending store verification notification: ' . $e->getMessage(), [
                'store_id' => $store->id
            ]);
            return false;
        }
    }

    /**
     * Send monthly commission report
     */
    public function sendMonthlyCommissionReport(Store $store, array $reportData): bool
    {
        try {
            $owner = $store->user;
            $data = array_merge($reportData, [
                'store_name' => $store->name,
                'report_url' => url('/dashboard/commissions/report/' . $reportData['period'])
            ]);

            Mail::send('emails.monthly-commission-report', $data, function ($message) use ($owner, $reportData) {
                $message->to($owner->email, $owner->name)
                        ->subject('Rapport de commission mensuel - ' . $reportData['period'] . ' - GLOBALTRade');
            });

            Log::info('Monthly commission report sent', [
                'store_id' => $store->id,
                'owner_id' => $owner->id,
                'period' => $reportData['period']
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Error sending monthly commission report: ' . $e->getMessage(), [
                'store_id' => $store->id
            ]);
            return false;
        }
    }

    /**
     * Get status display name
     */
    protected function getStatusDisplayName(string $status): string
    {
        return match($status) {
            'pending' => 'En attente',
            'confirmed' => 'Confirmée',
            'processing' => 'En cours de traitement',
            'shipped' => 'Expédiée',
            'delivered' => 'Livrée',
            'cancelled' => 'Annulée',
            'refunded' => 'Remboursée',
            default => $status
        };
    }

    /**
     * Send bulk notification to users
     */
    public function sendBulkNotification(array $userIds, string $subject, string $message, array $data = []): array
    {
        $results = [];
        
        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if ($user) {
                try {
                    $emailData = array_merge($data, [
                        'name' => $user->name,
                        'message' => $message
                    ]);

                    Mail::send('emails.bulk-notification', $emailData, function ($mailMessage) use ($user, $subject) {
                        $mailMessage->to($user->email, $user->name)
                                   ->subject($subject);
                    });

                    $results[] = [
                        'user_id' => $userId,
                        'success' => true
                    ];

                } catch (\Exception $e) {
                    $results[] = [
                        'user_id' => $userId,
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return $results;
    }
}
