<?php

namespace App\Services\Shopify;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShopifyInventoryService
{
    public function deductForOrder(Order $order): void
    {
        $order->loadMissing(['items.product']);

        if ($order->inventory_synced_at !== null) {
            return;
        }

        if ($order->payment_status !== Order::PAYMENT_PAID) {
            return;
        }

        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');
        if ($storeDomain === '' || $adminToken === '') {
            Log::warning('Shopify inventory sync skipped: missing configuration.', ['order_id' => $order->id]);
            return;
        }

        $locationId = $this->resolveLocationId($storeDomain, $apiVersion, $adminToken);
        if ($locationId === null) {
            Log::error('Shopify inventory sync failed: location not found.', ['order_id' => $order->id]);
            return;
        }

        foreach ($order->items as $item) {
            $inventoryItemId = (int) ($item->shopify_inventory_item_id ?? 0);
            if ($inventoryItemId <= 0) {
                $inventoryItemId = $this->resolveInventoryItemIdForOrderItem($storeDomain, $apiVersion, $adminToken, $item);
            }

            if ($inventoryItemId <= 0 || (int) $item->quantity <= 0) {
                continue;
            }

            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $adminToken,
            ])->post("https://{$storeDomain}/admin/api/{$apiVersion}/inventory_levels/adjust.json", [
                'location_id' => $locationId,
                'inventory_item_id' => $inventoryItemId,
                'available_adjustment' => -abs((int) $item->quantity),
            ]);

            if (!$response->successful()) {
                Log::error('Shopify inventory adjustment failed.', [
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                continue;
            }

            if (empty($item->shopify_inventory_item_id)) {
                $item->update(['shopify_inventory_item_id' => $inventoryItemId]);
            }
        }

        $order->update(['inventory_synced_at' => now()]);
    }

    private function resolveInventoryItemIdForOrderItem(string $storeDomain, string $apiVersion, string $adminToken, $orderItem): int
    {
        $shopifyProductId = (int) ($orderItem->shopify_product_id ?? 0);
        if ($shopifyProductId <= 0) {
            $shopifyProductId = (int) ($orderItem->product?->shopify_product_id ?? 0);
        }
        if ($shopifyProductId <= 0) {
            return 0;
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
        ])->get("https://{$storeDomain}/admin/api/{$apiVersion}/products/{$shopifyProductId}.json", [
            'fields' => 'id,variants',
        ]);

        if (!$response->successful()) {
            return 0;
        }

        $variants = collect(data_get($response->json(), 'product.variants', []));
        if ($variants->isEmpty()) {
            return 0;
        }

        $targetVariantId = (int) ($orderItem->shopify_variant_id ?? 0);
        $variant = $targetVariantId > 0
            ? $variants->first(fn($v) => (int) data_get($v, 'id', 0) === $targetVariantId)
            : null;

        if (!$variant) {
            $variant = $variants->first();
        }

        return (int) data_get($variant, 'inventory_item_id', 0);
    }

    private function resolveLocationId(string $storeDomain, string $apiVersion, string $adminToken): ?int
    {
        $configuredLocationId = (int) config('services.shopify.location_id', 0);
        if ($configuredLocationId > 0) {
            return $configuredLocationId;
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
        ])->get("https://{$storeDomain}/admin/api/{$apiVersion}/locations.json", [
            'limit' => 1,
            'fields' => 'id',
        ]);

        if (!$response->successful()) {
            return null;
        }

        $locations = collect($response->json('locations') ?? []);
        $firstId = (int) data_get($locations->first(), 'id', 0);
        return $firstId > 0 ? $firstId : null;
    }
}
