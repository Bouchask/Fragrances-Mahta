<?php

namespace Tests\Feature;

use App\Models\Collection as ProductCollection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_returns_active_products_and_collection_counts(): void
    {
        $collection = ProductCollection::query()->create([
            'name' => 'Soins',
            'slug' => 'soins',
        ]);

        Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Huile Mahta',
            'slug' => 'huile-mahta',
            'price' => '129.00',
            'is_active' => true,
            'image_url' => 'https://res.cloudinary.com/test-cloud/image/upload/product.webp',
        ]);

        Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache',
            'price' => '90.00',
            'is_active' => false,
        ]);

        $this->getJson('/api/storefront')
            ->assertOk()
            ->assertJsonPath('data.products.0.slug', 'huile-mahta')
            ->assertJsonPath('data.products.0.image_url', 'https://res.cloudinary.com/test-cloud/image/upload/product.webp')
            ->assertJsonPath('data.collections.0.products_count', 1)
            ->assertJsonMissing(['slug' => 'produit-cache']);
    }

    public function test_order_uses_database_prices_and_persists_items_atomically(): void
    {
        $collection = ProductCollection::query()->create([
            'name' => 'Soins',
            'slug' => 'soins',
        ]);
        $product = Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Huile Mahta',
            'slug' => 'huile-mahta',
            'price' => '129.50',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/orders', [
            'name' => 'Test Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'delivery_address' => 'Centre',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => '0.01',
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_price', '259.00');
        $orderId = $response->json('data.id');
        $this->assertIsInt($orderId);

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'city' => 'Casablanca, Centre',
            'total_price' => '259.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '129.50',
        ]);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, OrderItem::query()->count());
    }

    public function test_order_rejects_unavailable_products_without_creating_records(): void
    {
        $this->postJson('/api/orders', [
            'name' => 'Test Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'items' => [[
                'product_id' => 999,
                'quantity' => 1,
            ]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_order_accepts_multiple_color_variants_of_the_same_product(): void
    {
        $collection = ProductCollection::query()->create([
            'name' => 'Soins',
            'slug' => 'soins',
        ]);
        $product = Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Huile Mahta',
            'slug' => 'huile-mahta',
            'price' => '49.50',
            'is_active' => true,
        ]);

        $this->postJson('/api/orders', [
            'name' => 'Test Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'color' => 'Noir'],
                ['product_id' => $product->id, 'quantity' => 2, 'color' => 'Blanc'],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_price', '148.50');

        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 1,
            'color' => 'Noir',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'color' => 'Blanc',
        ]);
    }

    public function test_api_preflight_allows_the_local_react_origin(): void
    {
        $this->call('OPTIONS', '/api/storefront', [], [], [], [
            'HTTP_ORIGIN' => 'http://127.0.0.1:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5173');
    }
}
