<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ShippingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileCheckoutTest extends TestCase
{
    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        // Minimal fixtures keep these tests independent of MySQL-specific migrations.
        DB::statement('CREATE TABLE settings (key, value)');
        DB::statement('CREATE TABLE products (id INTEGER, status INTEGER)');
        DB::statement('CREATE TABLE attribute_values (id INTEGER)');
        DB::statement('CREATE TABLE product_attribute_value (product_id, attribute_value_id, price_lkr,
            price_usd, sale_price_lkr, sale_price_usd, stock, sku, sap_code, weight_grams, image, created_at, updated_at)');
        DB::statement('INSERT INTO products VALUES (1, 1)');
        DB::statement('INSERT INTO attribute_values VALUES (2)');
        DB::statement('INSERT INTO product_attribute_value (product_id, attribute_value_id, price_lkr, stock) VALUES (1, 2, 500, 3)');
        foreach ([new Order(), new OrderItem()] as $model) {
            Schema::create($model->getTable(), function (Blueprint $table) use ($model) {
                $table->id();
                foreach ($model->getFillable() as $field) {
                    $table->string($field)->nullable();
                }
                $table->timestamps();
            });
        }
        $this->mock(ShippingService::class)->shouldReceive('calculateShipping')->andReturn(100.0);
        $this->withSession(['country_code' => 'LK', 'currency' => 'LKR', 'cart' => [
            '1-2' => ['product_id' => 1, 'attribute_value_id' => 2, 'quantity' => 1, 'price_lkr' => 500, 'name' => 'Test'],
        ]]);
        $this->payload = [
            'attempt' => (string) Str::uuid(), 'name' => 'Test', 'email' => 'test@example.com',
            'phone' => '0710000000', 'billing_address_line1' => '1 Lake Road', 'billing_city' => 'Colombo',
            'billing_country' => 'Sri Lanka', 'delivery_same_as_billing' => 1, 'expected_total' => 600,
            'payment_method' => 'cash_on_delivery',
        ];
    }

    public function test_signed_in_orders_are_visible_in_tracking(): void
    {
        $user = new \App\Models\User();
        $user->id = 45;
        \Laravel\Sanctum\Sanctum::actingAs($user);
        $this->withToken('test-token');
        $number = $this->postJson('/mobile/v1/checkout', $this->payload + ['user_id' => 99])
            ->assertOk()->json('number');
        $this->assertDatabaseHas('orders', ['order_number' => $number, 'user_id' => 45]);
        $this->getJson('/api/mobile/orders')->assertOk()->assertJsonPath('orders.0.order_number', $number);
    }

    public function test_cod_retry_creates_one_order(): void
    {
        $this->postJson('/mobile/v1/checkout', $this->payload)->assertOk()
            ->assertJsonPath('status', 'placed')->assertSessionMissing('cart');
        $this->postJson('/mobile/v1/checkout', $this->payload)->assertOk();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_price_and_stock_are_checked(): void
    {
        $this->postJson('/mobile/v1/checkout', ['expected_total' => 1] + $this->payload)->assertConflict();
        DB::table('product_attribute_value')->update(['stock' => 0]);
        $this->postJson('/mobile/v1/checkout', $this->payload)->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_only_server_payment_confirmation_clears_the_cart(): void
    {
        $this->payload['payment_method'] = 'pay_online';
        $number = $this->postJson('/mobile/v1/checkout', $this->payload)->assertOk()
            ->assertJsonPath('status', 'pending')->assertSessionHas('cart')->json('number');
        $this->getJson('/mobile/v1/orders/other')->assertNotFound();
        Order::where('order_number', $number)->update(['payment_status' => 'paid']);
        $this->getJson('/mobile/v1/orders/'.$number)->assertOk()
            ->assertJsonPath('status', 'paid')->assertSessionMissing('cart');
    }
}
