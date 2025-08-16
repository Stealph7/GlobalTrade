<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Invoice;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommissionService
{
    /**
     * Calculate commission for an order
     */
    public function calculateOrderCommission(Order $order): float
    {
        $commissionRate = $this->getCommissionRate($order->store);
        $commissionAmount = $order->subtotal * ($commissionRate / 100);
        
        // Round to 2 decimal places
        return round($commissionAmount, 2);
    }

    /**
     * Get commission rate for a store (default 15%)
     */
    public function getCommissionRate(Store $store): float
    {
        return $store->commission_rate ?? 15.0;
    }

    /**
     * Apply commission to an order
     */
    public function applyCommission(Order $order): bool
    {
        try {
            DB::beginTransaction();

            $commissionAmount = $this->calculateOrderCommission($order);
            
            $order->update([
                'commission_amount' => $commissionAmount,
                'total_amount' => $order->subtotal + $order->tax_amount + $order->shipping_amount + $commissionAmount
            ]);

            // Create or update commission invoice
            $this->createCommissionInvoice($order, $commissionAmount);

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error applying commission to order: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Create commission invoice for the platform
     */
    protected function createCommissionInvoice(Order $order, float $commissionAmount): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'COMM-' . $order->order_number . '-' . time(),
            'order_id' => $order->id,
            'buyer_id' => $order->buyer_id,
            'seller_id' => $order->seller_id,
            'store_id' => $order->store_id,
            'type' => 'commission',
            'status' => 'pending',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'subtotal' => $commissionAmount,
            'tax_amount' => 0,
            'shipping_amount' => 0,
            'commission_amount' => 0,
            'total_amount' => $commissionAmount,
            'currency' => $order->currency,
            'notes' => 'Commission GLOBALTRade - ' . $this->getCommissionRate($order->store) . '% sur commande ' . $order->order_number,
            'billing_address' => $order->billing_address,
            'shipping_address' => $order->shipping_address,
            'items' => [
                [
                    'name' => 'Commission GLOBALTRade',
                    'description' => 'Commission de ' . $this->getCommissionRate($order->store) . '% sur la commande',
                    'quantity' => 1,
                    'unit_price' => $commissionAmount,
                    'total_price' => $commissionAmount
                ]
            ]
        ]);
    }

    /**
     * Generate monthly commission report for a store
     */
    public function generateMonthlyReport(Store $store, string $yearMonth): array
    {
        $startDate = \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $orders = Order::where('store_id', $store->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->get();

        $totalSales = $orders->sum('subtotal');
        $totalCommission = $orders->sum('commission_amount');
        $orderCount = $orders->count();

        return [
            'store_id' => $store->id,
            'store_name' => $store->name,
            'period' => $yearMonth,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_sales' => $totalSales,
            'total_commission' => $totalCommission,
            'commission_rate' => $this->getCommissionRate($store),
            'order_count' => $orderCount,
            'average_order_value' => $orderCount > 0 ? round($totalSales / $orderCount, 2) : 0,
            'orders' => $orders->map(function ($order) {
                return [
                    'order_number' => $order->order_number,
                    'date' => $order->created_at->format('Y-m-d'),
                    'subtotal' => $order->subtotal,
                    'commission' => $order->commission_amount
                ];
            })
        ];
    }

    /**
     * Generate platform-wide commission report
     */
    public function generatePlatformReport(string $yearMonth): array
    {
        $startDate = \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $orders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->with('store')
            ->get();

        $stores = $orders->groupBy('store_id');
        $totalPlatformSales = $orders->sum('subtotal');
        $totalPlatformCommission = $orders->sum('commission_amount');

        $storeReports = [];
        foreach ($stores as $storeId => $storeOrders) {
            $store = $storeOrders->first()->store;
            $storeReports[] = $this->generateMonthlyReport($store, $yearMonth);
        }

        return [
            'period' => $yearMonth,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_platform_sales' => $totalPlatformSales,
            'total_platform_commission' => $totalPlatformCommission,
            'store_count' => count($storeReports),
            'order_count' => $orders->count(),
            'stores' => $storeReports
        ];
    }

    /**
     * Process commission payments (mark as paid)
     */
    public function markCommissionAsPaid(Invoice $commissionInvoice): bool
    {
        try {
            $commissionInvoice->update([
                'status' => 'paid',
                'paid_date' => now()
            ]);

            Log::info('Commission marked as paid', [
                'invoice_id' => $commissionInvoice->id,
                'order_id' => $commissionInvoice->order_id,
                'amount' => $commissionInvoice->total_amount
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error marking commission as paid: ' . $e->getMessage(), [
                'invoice_id' => $commissionInvoice->id
            ]);
            return false;
        }
    }

    /**
     * Get commission statistics for dashboard
     */
    public function getDashboardStats(Store $store = null): array
    {
        $query = Order::where('status', '!=', 'cancelled');

        if ($store) {
            $query->where('store_id', $store->id);
        }

        $currentMonth = now()->format('Y-m');
        $lastMonth = now()->subMonth()->format('Y-m');

        $currentMonthData = $this->generateMonthlyReport($store ?? new Store(), $currentMonth);
        $lastMonthData = $this->generateMonthlyReport($store ?? new Store(), $lastMonth);

        return [
            'current_month' => $currentMonthData,
            'last_month' => $lastMonthData,
            'growth' => [
                'sales' => $this->calculateGrowth(
                    $lastMonthData['total_sales'] ?? 0,
                    $currentMonthData['total_sales'] ?? 0
                ),
                'commission' => $this->calculateGrowth(
                    $lastMonthData['total_commission'] ?? 0,
                    $currentMonthData['total_commission'] ?? 0
                )
            ]
        ];
    }

    /**
     * Calculate growth percentage
     */
    protected function calculateGrowth(float $previous, float $current): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }
}
