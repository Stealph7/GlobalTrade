<?php

namespace App\Services;

use App\Models\ShippingMethod;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ShippingService
{
    protected $shipstationApiKey;
    protected $shipstationApiSecret;
    protected $shipstationBaseUrl = 'https://ssapi.shipstation.com';
    protected $cacheTtl = 3600; // 1 hour

    public function __construct()
    {
        $this->shipstationApiKey = config('services.shipstation.api_key');
        $this->shipstationApiSecret = config('services.shipstation.api_secret');
    }

    public function getShippingRates($origin, $destination, $packages, $options = [])
    {
        $cacheKey = $this->getCacheKey('rates', $origin, $destination, $packages, $options);
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $rates = [];

        // Get rates from ShipStation
        if ($this->isShipStationAvailable()) {
            $shipstationRates = $this->getShipStationRates($origin, $destination, $packages, $options);
            $rates = array_merge($rates, $shipstationRates);
        }

        // Get rates from local shipping methods
        $localRates = $this->getLocalShippingRates($origin, $destination, $packages, $options);
        $rates = array_merge($rates, $localRates);

        // Sort by price
        usort($rates, function ($a, $b) {
            return $a['rate'] <=> $b['rate'];
        });

        // Cache the results
        Cache::put($cacheKey, $rates, $this->cacheTtl);

        return $rates;
    }

    public function createShipment($order, $shippingMethod, $trackingInfo = [])
    {
        try {
            if ($this->isShipStationAvailable() && $this->isShipStationMethod($shippingMethod)) {
                return $this->createShipStationShipment($order, $shippingMethod, $trackingInfo);
            }

            // Create local shipment record
            return $this->createLocalShipment($order, $shippingMethod, $trackingInfo);
        } catch (\Exception $e) {
            Log::error("Failed to create shipment", [
                'order_id' => $order->id,
                'shipping_method' => $shippingMethod,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function trackShipment($trackingNumber, $carrier = null)
    {
        $cacheKey = "tracking_{$trackingNumber}_{$carrier}";
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $trackingInfo = null;

        if ($this->isShipStationAvailable() && $carrier) {
            $trackingInfo = $this->trackShipStationShipment($trackingNumber, $carrier);
        }

        if (!$trackingInfo) {
            $trackingInfo = $this->trackLocalShipment($trackingNumber, $carrier);
        }

        if ($trackingInfo) {
            Cache::put($cacheKey, $trackingInfo, 1800); // 30 minutes
        }

        return $trackingInfo;
    }

    public function getCarriers()
    {
        if (!$this->isShipStationAvailable()) {
            return $this->getLocalCarriers();
        }

        $cacheKey = 'shipstation_carriers';
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::withBasicAuth($this->shipstationApiKey, $this->shipstationApiSecret)
                ->get($this->shipstationBaseUrl . '/carriers');

            if ($response->successful()) {
                $carriers = $response->json();
                Cache::put($cacheKey, $carriers, 86400); // 24 hours
                return $carriers;
            }
        } catch (\Exception $e) {
            Log::error("Failed to get ShipStation carriers", [
                'error' => $e->getMessage(),
            ]);
        }

        return $this->getLocalCarriers();
    }

    protected function getShipStationRates($origin, $destination, $packages, $options = [])
    {
        try {
            $payload = [
                'fromAddress' => $this->formatAddress($origin),
                'toAddress' => $this->formatAddress($destination),
                'packages' => $this->formatPackages($packages),
                'options' => $options,
            ];

            $response = Http::withBasicAuth($this->shipstationApiKey, $this->shipstationApiSecret)
                ->post($this->shipstationBaseUrl . '/shipments/getrates', $payload);

            if ($response->successful()) {
                $rates = $response->json();
                return $this->formatShipStationRates($rates);
            }
        } catch (\Exception $e) {
            Log::error("Failed to get ShipStation rates", [
                'error' => $e->getMessage(),
                'origin' => $origin,
                'destination' => $destination,
            ]);
        }

        return [];
    }

    protected function getLocalShippingRates($origin, $destination, $packages, $options = [])
    {
        $rates = [];
        $totalWeight = $this->calculateTotalWeight($packages);

        $shippingMethods = ShippingMethod::active()
            ->where(function ($query) use ($origin, $destination) {
                $query->whereNull('supported_countries')
                      ->orWhereJsonContains('supported_countries', $destination['country']);
            })
            ->get();

        foreach ($shippingMethods as $method) {
            $rate = $method->calculateShippingCost($totalWeight);
            
            $rates[] = [
                'service_code' => $method->service_code,
                'service_name' => $method->name,
                'carrier' => $method->carrier,
                'rate' => $rate,
                'delivery_days' => $method->getEstimatedDeliveryDays(),
                'is_express' => $method->is_express,
                'source' => 'local',
            ];
        }

        return $rates;
    }

    protected function createShipStationShipment($order, $shippingMethod, $trackingInfo = [])
    {
        try {
            $payload = [
                'orderNumber' => $order->order_number,
                'orderKey' => $order->id,
                'orderDate' => $order->created_at->toISOString(),
                'paymentDate' => $order->paid_at?->toISOString(),
                'billTo' => $this->formatAddress($order->billing_address),
                'shipTo' => $this->formatAddress($order->shipping_address),
                'items' => $this->formatOrderItems($order->items),
                'amountPaid' => $order->total_amount,
                'taxAmount' => $order->tax_amount,
                'shippingAmount' => $order->shipping_amount,
                'carrierCode' => $shippingMethod->carrier,
                'serviceCode' => $shippingMethod->service_code,
                'packageCode' => 'package',
                'confirmation' => 'delivery',
                'billToAccount' => null,
                'billToPostalCode' => null,
                'billToCountryCode' => null,
                'billToMyOtherAccount' => null,
                'billToCity' => null,
                'billToCompany' => null,
                'billToName' => null,
                'billToState' => null,
                'billToAddress1' => null,
                'billToAddress2' => null,
                'billToAddress3' => null,
                'billToPhone' => null,
                'billToEmail' => null,
                'billToResidential' => null,
                'billToDeliveryInstructions' => null,
                'shipToPostalCode' => null,
                'shipToCountryCode' => null,
                'shipToCity' => null,
                'shipToCompany' => null,
                'shipToName' => null,
                'shipToState' => null,
                'shipToAddress1' => null,
                'shipToAddress2' => null,
                'shipToAddress3' => null,
                'shipToPhone' => null,
                'shipToEmail' => null,
                'shipToResidential' => null,
                'shipToDeliveryInstructions' => null,
                'customerEmail' => $order->buyer->email,
                'customerNotes' => $order->buyer_notes,
                'internalNotes' => $order->seller_notes,
                'gift' => false,
                'giftMessage' => null,
                'customField1' => null,
                'customField2' => null,
                'customField3' => null,
                'marketplaceName' => 'GLOBALTRade',
                'marketplaceOrderId' => $order->id,
                'tagIds' => [],
                'tagNames' => [],
                'userId' => null,
                'externallyFulfilled' => false,
                'externallyFulfilledBy' => null,
                'labelMessages' => null,
                'holdLocation' => null,
                'surchargeAmount' => 0,
                'userDefinedField1' => null,
                'userDefinedField2' => null,
                'userDefinedField3' => null,
                'warehouseId' => null,
                'isReturnLabel' => false,
                'batchDetails' => null,
                'advancedOptions' => null,
                'internationalOptions' => null,
                'tagData' => null,
                'returnData' => null,
                'requestedShippingService' => null,
                'carrierCode' => $shippingMethod->carrier,
                'serviceCode' => $shippingMethod->service_code,
                'packageCode' => 'package',
                'confirmation' => 'delivery',
                'billToAccount' => null,
                'billToPostalCode' => null,
                'billToCountryCode' => null,
                'billToMyOtherAccount' => null,
                'billToCity' => null,
                'billToCompany' => null,
                'billToName' => null,
                'billToState' => null,
                'billToAddress1' => null,
                'billToAddress2' => null,
                'billToAddress3' => null,
                'billToPhone' => null,
                'billToEmail' => null,
                'billToResidential' => null,
                'billToDeliveryInstructions' => null,
                'shipToPostalCode' => null,
                'shipToCountryCode' => null,
                'shipToCity' => null,
                'shipToCompany' => null,
                'shipToName' => null,
                'shipToState' => null,
                'shipToAddress1' => null,
                'shipToAddress2' => null,
                'shipToAddress3' => null,
                'shipToPhone' => null,
                'shipToEmail' => null,
                'shipToResidential' => null,
                'shipToDeliveryInstructions' => null,
                'customerEmail' => $order->buyer->email,
                'customerNotes' => $order->buyer_notes,
                'internalNotes' => $order->seller_notes,
                'gift' => false,
                'giftMessage' => null,
                'customField1' => null,
                'customField2' => null,
                'customField3' => null,
                'marketplaceName' => 'GLOBALTRade',
                'marketplaceOrderId' => $order->id,
                'tagIds' => [],
                'tagNames' => [],
                'userId' => null,
                'externallyFulfilled' => false,
                'externallyFulfilledBy' => null,
                'labelMessages' => null,
                'holdLocation' => null,
                'surchargeAmount' => 0,
                'userDefinedField1' => null,
                'userDefinedField2' => null,
                'userDefinedField3' => null,
                'warehouseId' => null,
                'isReturnLabel' => false,
                'batchDetails' => null,
                'advancedOptions' => null,
                'internationalOptions' => null,
                'tagData' => null,
                'returnData' => null,
                'requestedShippingService' => null,
            ];

            $response = Http::withBasicAuth($this->shipstationApiKey, $this->shipstationApiSecret)
                ->post($this->shipstationBaseUrl . '/orders/createorder', $payload);

            if ($response->successful()) {
                $shipment = $response->json();
                
                // Update order with tracking info
                $order->update([
                    'tracking_number' => $shipment['trackingNumber'] ?? null,
                    'shipping_carrier' => $shippingMethod->carrier,
                    'shipped_at' => now(),
                ]);

                return $shipment;
            }
        } catch (\Exception $e) {
            Log::error("Failed to create ShipStation shipment", [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    protected function createLocalShipment($order, $shippingMethod, $trackingInfo = [])
    {
        $trackingNumber = $trackingInfo['tracking_number'] ?? $this->generateTrackingNumber();
        
        $order->update([
            'tracking_number' => $trackingNumber,
            'shipping_carrier' => $shippingMethod->carrier,
            'shipped_at' => now(),
        ]);

        return [
            'trackingNumber' => $trackingNumber,
            'carrier' => $shippingMethod->carrier,
            'service' => $shippingMethod->name,
            'source' => 'local',
        ];
    }

    protected function trackShipStationShipment($trackingNumber, $carrier)
    {
        try {
            $response = Http::withBasicAuth($this->shipstationApiKey, $this->shipstationApiSecret)
                ->get($this->shipstationBaseUrl . "/tracking/{$carrier}/{$trackingNumber}");

            if ($response->successful()) {
                return $this->formatShipStationTracking($response->json());
            }
        } catch (\Exception $e) {
            Log::error("Failed to track ShipStation shipment", [
                'tracking_number' => $trackingNumber,
                'carrier' => $carrier,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    protected function trackLocalShipment($trackingNumber, $carrier)
    {
        // For local shipments, return basic tracking info
        return [
            'trackingNumber' => $trackingNumber,
            'carrier' => $carrier,
            'status' => 'in_transit',
            'estimatedDelivery' => now()->addDays(5)->toISOString(),
            'events' => [
                [
                    'timestamp' => now()->subDays(2)->toISOString(),
                    'status' => 'shipped',
                    'location' => 'Origin Warehouse',
                    'description' => 'Package has been shipped',
                ],
            ],
            'source' => 'local',
        ];
    }

    protected function formatAddress($address)
    {
        return [
            'name' => $address['name'] ?? '',
            'company' => $address['company'] ?? '',
            'address1' => $address['address1'] ?? '',
            'address2' => $address['address2'] ?? '',
            'city' => $address['city'] ?? '',
            'state' => $address['state'] ?? '',
            'postalCode' => $address['postal_code'] ?? '',
            'country' => $address['country'] ?? '',
            'phone' => $address['phone'] ?? '',
            'email' => $address['email'] ?? '',
            'residential' => $address['residential'] ?? true,
        ];
    }

    protected function formatPackages($packages)
    {
        $formatted = [];
        
        foreach ($packages as $package) {
            $formatted[] = [
                'weight' => [
                    'value' => $package['weight'],
                    'units' => 'pounds',
                ],
                'dimensions' => [
                    'length' => $package['length'] ?? 0,
                    'width' => $package['width'] ?? 0,
                    'height' => $package['height'] ?? 0,
                    'units' => 'inches',
                ],
                'items' => $package['items'] ?? [],
            ];
        }

        return $formatted;
    }

    protected function formatOrderItems($items)
    {
        $formatted = [];
        
        foreach ($items as $item) {
            $formatted[] = [
                'orderItemId' => $item->id,
                'lineItemKey' => $item->product_sku,
                'name' => $item->product_name,
                'imageUrl' => null,
                'weight' => [
                    'value' => 0,
                    'units' => 'pounds',
                ],
                'quantity' => $item->quantity,
                'unitPrice' => $item->unit_price,
                'warehouseLocation' => null,
                'options' => $item->product_options ?? [],
                'productId' => $item->product_id,
                'fulfillmentSku' => $item->product_sku,
                'adjustment' => false,
                'upc' => null,
                'createDate' => $item->created_at->toISOString(),
                'modifyDate' => $item->updated_at->toISOString(),
            ];
        }

        return $formatted;
    }

    protected function formatShipStationRates($rates)
    {
        $formatted = [];
        
        foreach ($rates as $rate) {
            $formatted[] = [
                'service_code' => $rate['serviceCode'],
                'service_name' => $rate['serviceName'],
                'carrier' => $rate['carrierCode'],
                'rate' => $rate['shipmentCost'],
                'delivery_days' => $rate['deliveryDays'],
                'is_express' => $rate['deliveryDays'] <= 3,
                'source' => 'shipstation',
            ];
        }

        return $formatted;
    }

    protected function formatShipStationTracking($tracking)
    {
        return [
            'trackingNumber' => $tracking['trackingNumber'] ?? '',
            'carrier' => $tracking['carrierCode'] ?? '',
            'status' => $tracking['status'] ?? 'unknown',
            'estimatedDelivery' => $tracking['estimatedDeliveryDate'] ?? null,
            'events' => $tracking['events'] ?? [],
            'source' => 'shipstation',
        ];
    }

    protected function calculateTotalWeight($packages)
    {
        $totalWeight = 0;
        
        foreach ($packages as $package) {
            $totalWeight += $package['weight'] ?? 0;
        }

        return $totalWeight;
    }

    protected function generateTrackingNumber()
    {
        return 'GT' . strtoupper(uniqid()) . rand(1000, 9999);
    }

    protected function getLocalCarriers()
    {
        return [
            ['name' => 'DHL', 'code' => 'dhl'],
            ['name' => 'FedEx', 'code' => 'fedex'],
            ['name' => 'UPS', 'code' => 'ups'],
            ['name' => 'USPS', 'code' => 'usps'],
            ['name' => 'Local Courier', 'code' => 'local'],
        ];
    }

    protected function isShipStationAvailable()
    {
        return !empty($this->shipstationApiKey) && !empty($this->shipstationApiSecret);
    }

    protected function isShipStationMethod($shippingMethod)
    {
        return in_array($shippingMethod->carrier, ['dhl', 'fedex', 'ups', 'usps']);
    }

    protected function getCacheKey($type, ...$params)
    {
        return "shipping_{$type}_" . md5(serialize($params));
    }
}
