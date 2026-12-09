<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovaMarketApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_home_and_catalog_search_filter_work(): void
    {
        $this->getJson('/api/storefront/home')
            ->assertOk()
            ->assertJsonStructure(['categories', 'featured', 'trending', 'recommended']);

        $this->getJson('/api/products?search=Aether&sort=price_asc')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_cart_enforces_stock_and_checkout_calculates_server_side_totals(): void
    {
        $product = Product::firstOrFail();
        $shipping = ShippingMethod::firstOrFail();

        // Exceeding stock fails validation
        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => $product->stock + 50,
        ])->assertStatus(422);

        // Add valid quantity
        $cartRes = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        $cartToken = $cartRes->headers->get('X-Cart-Token');
        $this->assertNotEmpty($cartToken);

        // Place order (even if frontend tried to pass a fake total, server computes from DB)
        $orderRes = $this->withHeaders(['X-Cart-Token' => $cartToken])
            ->postJson('/api/checkout', [
                'recipient_name' => 'Test Buyer',
                'recipient_email' => 'buyer@example.com',
                'recipient_phone' => '+1 555 0101',
                'shipping_address' => '100 Market St',
                'shipping_city' => 'San Francisco',
                'shipping_state' => 'CA',
                'shipping_postal_code' => '94105',
                'shipping_country' => 'United States',
                'shipping_method_id' => $shipping->id,
                'payment_method' => 'credit_card',
                'total' => 0.01,
            ])
            ->assertCreated();

        $expectedTotal = round(((float) $product->price * 2) + (float) $shipping->price, 2);
        $this->assertEquals($expectedTotal, $orderRes->json('data.total'));

        $orderNumber = $orderRes->json('data.order_number');

        // Simulate failed then successful payment
        $this->postJson("/api/orders/{$orderNumber}/simulate-payment", ['outcome' => 'failed'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'failed');

        $this->postJson("/api/orders/{$orderNumber}/simulate-payment", ['outcome' => 'success'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'processing');
    }

    public function test_customer_cannot_access_admin_endpoints(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/admin/products', [])
            ->assertForbidden();
    }

    public function test_admin_can_manage_products_inventory_and_orders(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $category = Category::firstOrFail();

        $createRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/products', [
                'category_id' => $category->id,
                'name' => 'QA Test Lamp',
                'sku' => 'NM-QA-999',
                'description' => 'Minimalist desk lamp for QA verification.',
                'price' => 129.00,
                'stock' => 15,
                'status' => 'active',
            ])
            ->assertCreated();

        $productId = $createRes->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/inventory/{$productId}", [
                'stock' => 42,
            ])
            ->assertOk()
            ->assertJsonPath('data.stock', 42);

        $order = Order::firstOrFail();
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/orders/{$order->id}/status", [
                'status' => 'delivered',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/products/{$productId}")
            ->assertOk();
    }
}
