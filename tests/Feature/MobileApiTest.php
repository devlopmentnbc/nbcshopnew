<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MobileGoogleVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_token_revocation(): void
    {
        $response = $this->postJson('/api/mobile/register', [
            'first_name' => 'Test', 'last_name' => 'Customer',
            'email' => 'customer@example.test', 'phone' => '+94771234567',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertCreated()->assertJsonPath('user.name', 'Test Customer');
        $token = $response->json('token');
        $this->withToken($token)->getJson('/api/mobile/me')->assertOk()->assertJsonMissingPath('user.password');
        $this->withToken($token)->postJson('/api/mobile/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/mobile/me')->assertUnauthorized();
        $this->postJson('/api/mobile/login', ['email' => 'customer@example.test', 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/mobile/login', ['email' => 'customer@example.test', 'password' => 'test-password'])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_registration_rejects_missing_phone_and_mismatched_password(): void
    {
        $this->postJson('/api/mobile/register', [
            'first_name' => 'Test', 'last_name' => 'Customer', 'email' => 'test@example.test',
            'password' => 'test-password', 'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['phone', 'password']);
    }

    public function test_customers_cannot_access_another_customers_tracking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = Order::create([
            'order_number' => 'TEST-ORDER-1', 'user_id' => $owner->id,
            'name' => 'Customer', 'email' => $owner->email, 'phone' => '+94771234567',
            'billing_address_line1' => 'Test address', 'billing_city' => 'Colombo', 'billing_country' => 'LK',
            'delivery_address_line1' => 'Test address', 'delivery_city' => 'Colombo', 'delivery_country' => 'LK',
            'citypak_tracking_number' => 'TRACK-123',
            'citypak_tracking_history' => [['status' => 'Dispatched', 'action_datetime' => '31-12-2026 10:00']],
        ]);
        $this->getJson('/api/mobile/orders')->assertUnauthorized();
        $this->withToken($other->createToken('test')->plainTextToken)
            ->getJson('/api/mobile/orders/'.$order->order_number.'/tracking')->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($owner->createToken('test')->plainTextToken)
            ->getJson('/api/mobile/orders/'.$order->order_number.'/tracking')
            ->assertOk()->assertJsonPath('order.history.0.status', 'Dispatched');
    }

    public function test_google_creates_verified_account_but_does_not_link_by_email(): void
    {
        $this->mock(MobileGoogleVerifier::class, function ($mock) {
            $mock->shouldReceive('verify')->andReturn([
                'sub' => 'test-google-subject', 'email' => 'google@example.test',
                'name' => 'Google Customer', 'given_name' => 'Google', 'family_name' => 'Customer',
            ]);
        });
        $this->postJson('/api/mobile/auth/google', ['id_token' => 'verified-by-mock'])->assertOk()->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['google_id' => 'test-google-subject']);
        User::where('email', 'google@example.test')->update(['google_id' => null]);
        $this->postJson('/api/mobile/auth/google', ['id_token' => 'verified-by-mock'])->assertUnprocessable();
    }

    public function test_google_rejects_invalid_token(): void
    {
        config(['services.google.client_id' => 'test-client']);
        $this->postJson('/api/mobile/auth/google', ['id_token' => 'not-a-valid-token'])->assertUnprocessable();
    }

    public function test_missing_product_returns_json_not_a_web_page(): void
    {
        $this->getJson('/api/mobile/products/no-such-product')->assertNotFound();
    }

    public function test_active_product_returns_variants_and_inactive_product_is_hidden(): void
    {
        $category = Category::create(['name' => 'Test', 'slug' => 'test', 'image' => 'test.png']);
        $product = Product::create([
            'name' => 'Test lotion', 'slug' => 'test-lotion', 'category_id' => $category->id,
            'image' => 'uploads/products/lotion.png',
            'status' => true, 'description' => '<p>Test description</p>',
        ]);
        $attribute = Attribute::create(['name' => 'Size', 'slug' => 'size']);
        $value = AttributeValue::create([
            'attribute_id' => $attribute->id, 'value_name' => '100 ml', 'value' => '100', 'metric' => 'ml',
        ]);
        $product->attributeValues()->attach($value->id, ['price_lkr' => 1200, 'sale_price_lkr' => 1000, 'stock' => 4]);
        $this->getJson('/api/mobile/products/test-lotion')->assertOk()
            ->assertJsonPath('product.description', 'Test description')
            ->assertJsonPath('product.images.0', asset('uploads/products/lotion.png'))
            ->assertJsonPath('product.variants.0.id', $value->id)
            ->assertJsonPath('product.variants.0.stock', 4)
            ->assertJsonPath('product.variants.0.price_lkr', 1000);
        $product->update(['status' => false]);
        $this->getJson('/api/mobile/products/test-lotion')->assertNotFound();
    }
}
