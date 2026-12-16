<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.enabled' => true, 'cache.default' => 'array', 'session.driver' => 'array']);
        $this->withoutMiddleware(\App\Http\Middleware\DetectCountryCurrency::class);
        Http::preventStrayRequests();
        config(['chatbot.ai' => false]);
    }

    public function test_preview_is_honest_and_makes_no_external_requests(): void
    {
        Http::fake();
        $this->postJson('/chatbot/messages', ['message' => 'Hello'])
            ->assertOk()
            ->assertJsonPath('mode', 'catalog');
        Http::assertNothingSent();
    }

    public function test_empty_and_oversized_messages_are_rejected(): void
    {
        foreach (['', '   ', str_repeat('a', 1001)] as $message) {
            $this->postJson('/chatbot/messages', compact('message'))
                ->assertUnprocessable()->assertJsonValidationErrors('message');
        }
    }

    public function test_disabled_preview_is_unavailable(): void
    {
        config(['chatbot.enabled' => false]);
        $this->postJson('/chatbot/messages', ['message' => 'Hello'])->assertNotFound();
        $this->assertStringNotContainsString('nbc-chatbot', view('components.chatbot')->render());
    }

    public function test_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/chatbot/messages', ['message' => 'Hello'])->assertOk();
        }
        $this->postJson('/chatbot/messages', ['message' => 'Hello'])->assertTooManyRequests();
    }

    public function test_sinhala_and_unapproved_faqs_have_safe_responses(): void
    {
        $this->postJson('/chatbot/messages', ['message' => 'ආයුබෝවන්', 'language' => 'si'])
            ->assertOk()->assertJsonPath('mode', 'catalog');
        $this->postJson('/chatbot/messages', ['message' => 'Refund?', 'action' => 'faq', 'topic' => 'returns'])
            ->assertOk()->assertJsonPath('reply', 'An approved answer for this policy has not been added yet. Please confirm delivery, returns, refunds or payment details with the store before ordering.');
        config(['chatbot.faqs.delivery.si' => 'අනුමත පිළිතුර']);
        $this->postJson('/chatbot/messages', ['message' => 'Tell me about shipping', 'language' => 'si'])
            ->assertOk()->assertJsonPath('reply', 'අනුමත පිළිතුර');
        $this->postJson('/chatbot/messages', ['message' => 'Delivery', 'action' => 'faq', 'topic' => 'delivery', 'language' => 'si'])
            ->assertOk()->assertJsonPath('reply', 'අනුමත පිළිතුර');
    }

    public function test_guest_cannot_access_orders(): void
    {
        $this->postJson('/chatbot/messages', ['message' => 'Orders', 'action' => 'orders'])
            ->assertOk()->assertJsonPath('orders', [])->assertJsonPath('links.0.url', route('login'));
    }

    public function test_order_lookup_is_scoped_to_owner_and_omits_private_fields(): void
    {
        \Illuminate\Support\Facades\Schema::create('orders', function ($table) {
            $table->id(); $table->integer('user_id')->nullable(); $table->string('order_number');
            $table->string('status'); $table->string('citypak_status')->nullable();
            $table->string('email'); $table->timestamps();
        });
        \Illuminate\Support\Facades\DB::table('orders')->insert([
            ['user_id' => 1, 'order_number' => 'OWN', 'status' => 'pending', 'email' => 'private@example.test'],
            ['user_id' => 2, 'order_number' => 'OTHER', 'status' => 'pending', 'email' => 'private@example.test'],
            ['user_id' => null, 'order_number' => 'GUEST', 'status' => 'pending', 'email' => 'private@example.test'],
        ]);
        $user = new \App\Models\User;
        $user->id = 1;
        $this->actingAs($user)->postJson('/chatbot/messages', ['message' => 'Orders', 'action' => 'orders', 'user_id' => 2])
            ->assertOk()->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.number', 'OWN')
            ->assertDontSee('private@example.test')->assertDontSee('OTHER')->assertDontSee('GUEST');
        $this->postJson('/chatbot/messages', ['message' => 'Orders', 'action' => 'orders', 'order_number' => 'OTHER'])
            ->assertOk()->assertJsonPath('orders', []);
    }

    public function test_catalog_uses_active_products_and_variant_currency_prices(): void
    {
        $schema = \Illuminate\Support\Facades\Schema::getFacadeRoot();
        $schema->create('products', function ($t) {
            $t->id(); $t->string('name'); $t->string('slug'); $t->string('sku');
            $t->boolean('status'); $t->boolean('is_best_seller')->default(false); $t->boolean('is_new_arrival')->default(false);
            $t->text('short_description')->nullable();
            $t->text('description')->nullable();
            $t->integer('category_id')->nullable();
            $t->integer('sub_category_id')->nullable();
            $t->integer('brand_id')->nullable();
        });
        foreach (['categories', 'sub_categories', 'brands'] as $table) {
            $schema->create($table, function ($t) {
                $t->id(); $t->string('name'); $t->boolean('status');
            });
        }
        $schema->create('product_images', function ($t) {
            $t->integer('product_id'); $t->integer('sort_order'); $t->string('image_path');
        });
        $schema->create('product_categories', function ($t) {
            $t->integer('product_id'); $t->integer('category_id'); $t->integer('sub_category_id')->nullable();
        });
        $schema->create('attribute_values', function ($t) {
            $t->id(); $t->string('value_name'); $t->string('metric'); $t->boolean('status');
        });
        $schema->create('product_attribute_value', function ($t) {
            $t->integer('product_id'); $t->integer('attribute_value_id');
            foreach (['price_lkr', 'price_usd', 'sale_price_lkr', 'sale_price_usd'] as $column) $t->decimal($column)->nullable();
            $t->integer('stock'); $t->string('sku')->nullable(); $t->string('sap_code')->nullable();
            $t->integer('weight_grams')->nullable(); $t->string('image')->nullable(); $t->timestamps();
        });
        $db = \Illuminate\Support\Facades\DB::getFacadeRoot();
        $db->table('products')->insert([
            ['id' => 1, 'name' => 'Shampoo', 'slug' => 'shampoo', 'sku' => 'S1', 'status' => 1, 'is_best_seller' => 1],
            ['id' => 2, 'name' => 'Hidden shampoo', 'slug' => 'hidden', 'sku' => 'S2', 'status' => 0, 'is_best_seller' => 1],
        ]);
        $db->table('attribute_values')->insert(['id' => 1, 'value_name' => '100', 'metric' => 'ml', 'status' => 1]);
        $db->table('product_attribute_value')->insert(['product_id' => 1, 'attribute_value_id' => 1, 'price_lkr' => 500, 'price_usd' => 5, 'sale_price_lkr' => 400, 'sale_price_usd' => 4, 'stock' => 3]);
        $this->postJson('/chatbot/messages', ['message' => 'ෂැම්පු', 'language' => 'si'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.variants.0.price', 'LKR 400.00')
            ->assertJsonPath('products.0.variants.0.available', true);
        $this->withSession(['currency' => 'USD'])->postJson('/chatbot/messages', ['message' => 'Store picks', 'action' => 'recommend'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.variants.0.price', 'USD 4.00');
        foreach (['What is the price of shampoo?', 'Do you have any shampoo?', 'How much does shampoo cost?'] as $message) {
            $this->postJson('/chatbot/messages', compact('message'))->assertOk()
                ->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Shampoo');
        }
        $db->table('categories')->insert(['id' => 1, 'name' => 'Skin Care', 'status' => 1]);
        $db->table('sub_categories')->insert(['id' => 1, 'name' => 'Face Wash', 'status' => 1]);
        $db->table('products')->insert(['name' => 'Vitamin C', 'slug' => 'vitamin-c', 'sku' => 'C1', 'status' => 1, 'category_id' => 1, 'sub_category_id' => 1]);
        $this->postJson('/chatbot/messages', ['message' => 'what are the types of skin care NBC have ?'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Vitamin C')
            ->assertJsonPath('reply', 'Product types in these results: Face Wash');
        $this->postJson('/chatbot/messages', ['message' => 'Compare shampoo with Vitamin C'])
            ->assertOk()->assertJsonPath('comparison', true)->assertJsonCount(2, 'products');
        $this->postJson('/chatbot/messages', ['message' => 'What is its price?', 'previous' => [1,2]])
            ->assertOk()->assertJsonCount(1, 'products');
        $this->postJson('/chatbot/messages', ['message' => 'Products under $5'])
            ->assertOk()->assertJsonCount(1, 'products');
        $db->table('products')->update(['status' => 0]);
        $this->postJson('/chatbot/messages', ['message' => 'Do you have shampoo?'])
            ->assertOk()->assertJsonPath('products', [])
            ->assertJsonPath('reply', 'The product catalog is currently unavailable here. I cannot check product prices or availability until active products have been added.');
    }

    public function test_ai_only_receives_public_facts_and_falls_back_on_failure(): void
    {
        config(['chatbot.ai' => true, 'chatbot.key' => 'fake', 'chatbot.model' => 'test']);
        Http::fakeSequence()->push(['status' => 'completed', 'output' => [
            ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Catalog summary']]],
        ]])->pushStatus(503);
        $client = new \App\Services\CatalogSummary;
        $result = ['products' => [['name' => 'Soap', 'description' => '', 'variants' => [], 'private' => 'secret']]];
        $client->enhance($result, 'si');
        $this->assertSame('Catalog summary', $result['summary']);
        Http::assertSent(fn ($request) => $request['store'] === false && !str_contains($request->body(), 'secret'));
        unset($result['summary']);
        $client->enhance($result, 'en');
        $this->assertArrayNotHasKey('summary', $result);
        $result['orders'] = [['number' => 'private']];
        $client->enhance($result, 'en');
        Http::assertSentCount(2);
    }
}
