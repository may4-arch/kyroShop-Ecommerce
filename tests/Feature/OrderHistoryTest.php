<?php

namespace Tests\Feature;

use App\Models\CategoriesProduct;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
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
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('categories');
                $table->string('name', 200);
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

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code', 50)->unique();
                $table->foreignId('user_id')->constrained('users');
                $table->foreignId('address_id')->constrained('user_addresses');
                $table->foreignId('shipping_id')->constrained('shipping_methods');
                $table->foreignId('voucher_id')->nullable()->constrained('vouchers');
                $table->decimal('subtotal', 12, 2);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('shipping_cost', 12, 2)->default(0);
                $table->decimal('total', 12, 2);
                $table->string('snap_token', 255)->nullable();
                $table->string('payment_status', 30)->default('pending');
                $table->string('status', 30)->default('pending');
                $table->timestamp('finished_at')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products');
                $table->decimal('price', 12, 2);
                $table->integer('quantity');
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('transaction_id', 100)->nullable();
                $table->string('payment_type', 50)->nullable();
                $table->decimal('gross_amount', 12, 2);
                $table->string('transaction_status', 30);
                $table->string('fraud_status', 30)->nullable();
                $table->json('raw_response')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function test_customer_can_list_view_finish_completed_order_and_buy_again(): void
    {
        $customer = User::factory()->create();
        $otherUser = User::factory()->create();

        $location = Location::factory()->create();
        $address = $customer->addresses()->create([
            'location_id' => $location->id,
            'recipient_name' => 'Budi',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 1',
        ]);
        $shipping = ShippingMethod::create(['name' => 'Standard']);
        $category = CategoriesProduct::create(['name' => 'Lampu']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lampu ECOVA',
            'price' => 20000,
            'sales_price' => 30000,
            'stock' => 10,
        ]);

        $completedOrder = Order::create([
            'order_code' => 'ORD-COMP-1',
            'user_id' => $customer->id,
            'address_id' => $address->id,
            'shipping_id' => $shipping->id,
            'subtotal' => 60000,
            'discount' => 5000,
            'shipping_cost' => 0,
            'total' => 55000,
            'payment_status' => 'paid',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $completedOrder->id,
            'product_id' => $product->id,
            'price' => 30000,
            'quantity' => 2,
        ]);

        $processOrder = Order::create([
            'order_code' => 'ORD-PROC-2',
            'user_id' => $customer->id,
            'address_id' => $address->id,
            'shipping_id' => $shipping->id,
            'subtotal' => 30000,
            'discount' => 0,
            'shipping_cost' => 0,
            'total' => 30000,
            'payment_status' => 'paid',
            'status' => 'process',
            'created_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('orders/Index')
                ->has('orders', 2)
                ->where('orders.0.order_code', 'ORD-PROC-2')
                ->where('orders.1.order_code', 'ORD-COMP-1')
            );

        $this->actingAs($customer)
            ->get(route('orders.show', $completedOrder))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('orders/View')
                ->where('order.order_code', 'ORD-COMP-1')
                ->has('order.items', 1)
            );

        $this->actingAs($otherUser)
            ->get(route('orders.show', $completedOrder))
            ->assertForbidden();

        // Non-completed order cannot be marked finished
        $this->actingAs($customer)
            ->post(route('orders.finish', $processOrder))
            ->assertRedirect();
        $this->assertNull($processOrder->fresh()->finished_at);

        // Completed order can be marked finished -> unlocks Beli Lagi
        $this->actingAs($customer)
            ->post(route('orders.finish', $completedOrder))
            ->assertRedirect();
        $this->assertNotNull($completedOrder->fresh()->finished_at);

        // Beli Lagi adds items back to cart_items
        $this->actingAs($customer)
            ->post(route('orders.buy-again', $completedOrder))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }
}
