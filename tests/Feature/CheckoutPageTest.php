<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\CategoriesProduct;
use App\Models\Location;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('shipping_methods')) {
            Schema::create('shipping_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
            });
        }

        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->enum('type', ['percent', 'fixed']);
                $table->decimal('value', 12, 2);
                $table->decimal('min_order', 12, 2)->default(0);
                $table->integer('quota')->default(0);
                $table->date('start_date');
                $table->date('end_date');
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('categories');
                $table->string('name', 200);
                $table->text('description')->nullable();
                $table->decimal('price', 12, 2);
                $table->decimal('sales_price', 12, 2)->default(0);
                $table->integer('stock')->default(0);
                $table->string('image', 255)->nullable();
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->integer('quantity')->default(1);
                $table->unique(['user_id', 'product_id']);
            });
        }
    }

    public function test_customer_can_open_direct_checkout_from_product_detail(): void
    {
        $customer = User::factory()->create();
        $location = Location::factory()->create([
            'province' => 'Jawa Barat',
            'city' => 'Kota Bogor',
        ]);
        $customer->addresses()->create([
            'location_id' => $location->id,
            'recipient_name' => 'Nanda Fazar',
            'phone' => '081373985558',
            'address' => 'Geriya Selaras Blok A7 No.15',
            'postal_code' => '16620',
        ]);

        ShippingMethod::create(['name' => 'Standard']);
        Voucher::create([
            'code' => 'HEMAT10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 10000,
            'quota' => 5,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        $category = CategoriesProduct::create(['name' => 'Lampu']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lampu ECOVA',
            'price' => 23000,
            'sales_price' => 30000,
            'stock' => 20,
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.index', [
                'product_id' => $product->id,
                'quantity' => 3,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout')
                ->where('mode', 'direct')
                ->has('items', 1)
                ->where('items.0.quantity', 3)
                ->where('items.0.product.name', 'Lampu ECOVA')
                ->has('addresses', 1)
                ->has('shippingMethods', 1)
                ->has('vouchers', 1)
            );
    }

    public function test_customer_can_open_checkout_from_selected_cart_items_and_add_address(): void
    {
        $customer = User::factory()->create();
        $location = Location::factory()->create([
            'province' => 'Jawa Barat',
            'city' => 'Kabupaten Bogor',
        ]);
        $category = CategoriesProduct::create(['name' => 'Kabel']);
        $productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel ECOVA',
            'price' => 20000,
            'sales_price' => 25000,
            'stock' => 50,
        ]);
        $productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel NYM',
            'price' => 40000,
            'sales_price' => 50000,
            'stock' => 50,
        ]);

        $itemA = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $productA->id,
            'quantity' => 2,
        ]);
        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $productB->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.index', [
                'cart_item_ids' => [$itemA->id],
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout')
                ->where('mode', 'cart')
                ->has('items', 1)
                ->where('items.0.cart_item_id', $itemA->id)
                ->where('items.0.quantity', 2)
            );

        $this->actingAs($customer)
            ->post(route('checkout.addresses.store'), [
                'location_id' => $location->id,
                'recipient_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'address' => 'Jl. Raya Ciampea No. 12',
                'postal_code' => '16620',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $customer->id,
            'recipient_name' => 'Budi Santoso',
        ]);
    }

    public function test_empty_checkout_redirects_to_cart_and_guest_redirects_to_login(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));
    }
}
