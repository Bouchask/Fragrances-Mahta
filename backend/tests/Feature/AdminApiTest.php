<?php

namespace Tests\Feature;

use App\Models\Collection as ProductCollection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_endpoints_require_an_admin_account(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/admin/me')->assertOk()->assertJsonPath('data', null);

        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_log_in_and_read_the_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('correct-horse-battery'),
            'is_admin' => true,
        ]);

        $this->getJson('/api/admin/csrf')->assertOk();

        $this->postJson('/api/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertOk()
            ->assertJsonPath('data.email', 'admin@example.test');

        $this->getJson('/api/admin/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@example.test');

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.orders_total', 0);
    }

    public function test_admin_role_can_use_the_configured_email_when_the_schema_has_no_role_column(): void
    {
        Config::set('admin.email', 'admin@example.test');
        $user = User::make(['email' => 'admin@example.test']);

        $this->assertTrue($user->isAdmin());
        $this->assertFalse(User::make(['email' => 'customer@example.test'])->isAdmin());
    }

    public function test_non_admin_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'customer@example.test',
            'password' => Hash::make('correct-horse-battery'),
            'is_admin' => false,
        ]);

        $this->postJson('/api/admin/login', [
            'email' => 'customer@example.test',
            'password' => 'correct-horse-battery',
        ])->assertUnprocessable();
    }

    public function test_admin_can_filter_and_update_orders_without_removing_order_history(): void
    {
        $collection = ProductCollection::query()->create([
            'name' => 'Soins',
            'slug' => 'soins',
        ]);
        $product = Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Huile Mahta',
            'slug' => 'huile-mahta',
            'price' => '129.00',
            'is_active' => true,
        ]);
        $order = Order::query()->create([
            'name' => 'Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'total_price' => '129.00',
            'status' => 'Créé',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => '129.00',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->getJson("/api/admin/orders?status=Créé&product_id={$product->id}&collection_id={$collection->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $order->id);

        $this->actingAs($admin)
            ->patchJson("/api/admin/orders/{$order->id}", ['status' => 'Livré'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Livré');

        $this->actingAs($admin)
            ->deleteJson("/api/admin/products/{$product->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $product->id]);
    }

    public function test_admin_can_create_collections_and_products_with_safe_slug_collisions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $collection = $this->postJson('/api/admin/collections', ['name' => 'Soins naturels'])
            ->assertCreated()
            ->json('data');
        $this->postJson('/api/admin/collections', ['name' => 'Soins naturels'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'soins-naturels-2');

        $this->postJson('/api/admin/products', [
            'name' => 'Huile Mahta',
            'collection_id' => $collection['id'],
            'price' => 120,
            'original_price' => null,
            'quantity' => 5,
            'description' => '',
            'colors' => ['Noir|#000000'],
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'huile-mahta');

        $this->deleteJson("/api/admin/collections/{$collection['id']}")
            ->assertStatus(409);
        $this->assertDatabaseHas('products', ['slug' => 'huile-mahta']);
    }

    public function test_admin_uploads_collection_and_product_images_to_cloudinary_and_stores_only_urls(): void
    {
        Config::set('services.cloudinary', [
            'cloud_name' => 'test-cloud',
            'api_key' => 'test-key',
            'api_secret' => 'test-secret',
        ]);
        Http::fake([
            'api.cloudinary.com/*' => Http::sequence()
                ->push(['secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/collection.webp'], 200)
                ->push(['secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/product.webp'], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $collection = $this->postJson('/api/admin/collections', [
            'name' => 'Collection image',
            'image' => 'data:image/png;base64,ZmFrZQ==',
        ])->assertCreated()
            ->assertJsonPath('data.image_url', 'https://res.cloudinary.com/test-cloud/image/upload/collection.webp')
            ->json('data');

        $productUrl = 'https://res.cloudinary.com/test-cloud/image/upload/product.webp';
        $this->postJson('/api/admin/products', [
            'name' => 'Product image',
            'collection_id' => $collection['id'],
            'price' => 120,
            'original_price' => null,
            'quantity' => 5,
            'description' => '',
            'colors' => [],
            'is_active' => true,
            'image' => 'data:image/png;base64,cHJvZHVjdA==',
        ])->assertCreated()
            ->assertJsonPath('data.image_url', $productUrl);

        $this->assertDatabaseHas('collections', [
            'id' => $collection['id'],
            'image_url' => 'https://res.cloudinary.com/test-cloud/image/upload/collection.webp',
        ]);
        $this->assertDatabaseHas('products', ['image_url' => $productUrl]);
        Http::assertSentCount(2);
    }

    public function test_failed_cloudinary_upload_does_not_create_a_product(): void
    {
        Config::set('services.cloudinary', [
            'cloud_name' => 'test-cloud',
            'api_key' => 'test-key',
            'api_secret' => 'test-secret',
        ]);
        Http::fake(['api.cloudinary.com/*' => Http::response(['error' => ['message' => 'Unauthorized']], 401)]);

        $collection = ProductCollection::query()->create([
            'name' => 'Soins',
            'slug' => 'soins',
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/api/admin/products', [
                'name' => 'Huile Mahta',
                'collection_id' => $collection->id,
                'price' => 129,
                'quantity' => 1,
                'is_active' => true,
                'image' => 'data:image/png;base64,ZmFrZQ==',
            ])
            ->assertStatus(502)
            ->assertJsonPath('message', 'Cloudinary a refusé le média. Vérifiez sa configuration et son format.');

        $this->assertDatabaseMissing('products', ['slug' => 'huile-mahta']);
    }

    public function test_admin_can_create_and_update_banners(): void
    {
        Config::set('services.cloudinary', [
            'cloud_name' => 'test-cloud',
            'api_key' => 'test-key',
            'api_secret' => 'test-secret',
        ]);
        Http::fake([
            'api.cloudinary.com/*' => Http::sequence()
                ->push(['secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/banner-1.webp'], 200)
                ->push(['secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/banner-2.webp'], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->postJson('/api/admin/banners', [
            'title' => 'Accueil',
            'images' => [
                'data:image/png;base64,ZmFrZQ==',
                'data:image/png;base64,YmFubmVy',
            ],
        ])->assertCreated();

        $bannerId = $response->json('data.0.id');
        $response->assertJsonPath('data.0.sort_order', 1)
            ->assertJsonPath('data.1.sort_order', 2)
            ->assertJsonPath('data.0.image_url', 'https://res.cloudinary.com/test-cloud/image/upload/banner-1.webp')
            ->assertJsonPath('data.1.image_url', 'https://res.cloudinary.com/test-cloud/image/upload/banner-2.webp');
        $this->assertDatabaseHas('banners', [
            'id' => $bannerId,
            'image_url' => 'https://res.cloudinary.com/test-cloud/image/upload/banner-1.webp',
        ]);

        $this->patchJson("/api/admin/banners/{$bannerId}", [
            'title' => 'Accueil principal',
            'sort_order' => 2,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Accueil principal')
            ->assertJsonPath('data.is_active', false);
    }
}
