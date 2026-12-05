<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\CategoriesProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartItemManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_customer_can_add_update_view_and_remove_cart_items(): void
    {
        $customer = User::factory()->create();
        $category = CategoriesProduct::create(['name' => 'Lampu']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lampu ECOVA',
            'price' => 23000,
            'sales_price' => 30000,
            'stock' => 10,
        ]);

        // Add 2 items
        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Add 3 more of the same product -> increments to 5
        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'product_id' => $product->id,
                'quantity' => 3,
            ])
            ->assertRedirect();

        $cartItem = CartItem::query()
            ->where('user_id', $customer->id)
            ->where('product_id', $product->id)
            ->firstOrFail();

        $this->assertSame(5, $cartItem->quantity);

        // View Cart page
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Cart')
                ->has('cartItems', 1)
                ->where('cartCount', 5)
            );

        // Update quantity (clamped to stock = 10 when requesting 99)
        $this->actingAs($customer)
            ->put(route('cart.update', $cartItem), [
                'quantity' => 99,
            ])
            ->assertRedirect();

        $this->assertSame(10, $cartItem->fresh()->quantity);

        // Delete item
        $this->actingAs($customer)
            ->delete(route('cart.destroy', $cartItem))
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_customer_cannot_modify_another_users_cart_item(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = CategoriesProduct::create(['name' => 'Kabel']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel ECOVA',
            'price' => 20000,
            'sales_price' => 25000,
            'stock' => 20,
        ]);

        $cartItem = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($intruder)
            ->put(route('cart.update', $cartItem), ['quantity' => 4])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('cart.destroy', $cartItem))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_on_cart_routes(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
    }
}
