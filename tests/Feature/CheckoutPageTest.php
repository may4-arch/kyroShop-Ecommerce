<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\CategoriesProduct;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductVoucher;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Voucher;
use App\Services\MidtransService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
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
                $table->enum('type_voucher', ['general', 'products'])->default('general');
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

        if (! Schema::hasTable('product_vouchers')) {
            Schema::create('product_vouchers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_product')->constrained('products')->cascadeOnDelete();
                $table->foreignId('id_voucher')->constrained('vouchers')->cascadeOnDelete();
                $table->integer('qty_min')->default(1);
                $table->integer('qty_max')->default(1);
                $table->decimal('total_price', 12, 2)->default(0);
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
                $table->enum('payment_status', ['pending', 'paid', 'failed', 'expired', 'cancelled'])->default('pending');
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
                'latitude' => -6.5971234,
                'longitude' => 106.8060123,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $customer->id,
            'recipient_name' => 'Budi Santoso',
            'latitude' => -6.5971234,
            'longitude' => 106.8060123,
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

    public function test_checkout_hides_product_registered_vouchers_for_unregistered_products_and_allows_free_vouchers(): void
    {
        $customer = User::factory()->create();
        $category = CategoriesProduct::create(['name' => 'Lampu']);

        $registeredProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Lampu ECOVA',
            'price' => 23000,
            'sales_price' => 30000,
            'stock' => 20,
        ]);

        $unregisteredProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel ECOVA',
            'price' => 20000,
            'sales_price' => 25000,
            'stock' => 20,
        ]);

        // Voucher yang terdaftar ke produk tertentu (meskipun type_voucher masih 'general')
        $registeredVoucher = Voucher::create([
            'code' => 'HEMAT01',
            'type' => 'percent',
            'type_voucher' => 'general',
            'value' => 20,
            'min_order' => 10000,
            'quota' => 30,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        ProductVoucher::create([
            'id_product' => $registeredProduct->id,
            'id_voucher' => $registeredVoucher->id,
            'qty_min' => 2,
            'qty_max' => 4,
            'total_price' => 24000,
        ]);

        // Voucher bebas tanpa produk terdaftar
        Voucher::create([
            'code' => 'BEBAS10',
            'type' => 'fixed',
            'type_voucher' => 'general',
            'value' => 10000,
            'min_order' => 10000,
            'quota' => 10,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        // Voucher bertipe 'products' yang belum punya produk terdaftar sama sekali tidak boleh bocor
        Voucher::create([
            'code' => 'PRODUKKOSONG',
            'type' => 'percent',
            'type_voucher' => 'products',
            'value' => 15,
            'min_order' => 0,
            'quota' => 10,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        // Checkout produk TIDAK terdaftar -> hanya mendapat BEBAS10, tidak boleh mendapat HEMAT01 maupun PRODUKKOSONG
        $this->actingAs($customer)
            ->get(route('checkout.index', [
                'product_id' => $unregisteredProduct->id,
                'quantity' => 2,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout')
                ->has('vouchers', 1)
                ->where('vouchers.0.code', 'BEBAS10')
            );

        // Checkout produk TERDAFTAR -> mendapat BEBAS10 dan HEMAT01 (beserta relasi product_vouchers)
        $this->actingAs($customer)
            ->get(route('checkout.index', [
                'product_id' => $registeredProduct->id,
                'quantity' => 2,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout')
                ->has('vouchers', 2)
                ->where('vouchers.0.code', 'BEBAS10')
                ->where('vouchers.1.code', 'HEMAT01')
                ->where('vouchers.1.product_vouchers.0.id_product', $registeredProduct->id)
            );
    }

    public function test_checkout_creates_snap_token_and_saves_bca_and_qris_payments_only_after_success(): void
    {
        $customer = User::factory()->create([
            'name' => 'Nanda Fazar',
            'email' => 'nanda@example.com',
        ]);
        $location = Location::factory()->create([
            'province' => 'Jawa Barat',
            'city' => 'Kabupaten Bogor',
        ]);
        $address = $customer->addresses()->create([
            'location_id' => $location->id,
            'recipient_name' => 'Nanda Fazar',
            'phone' => '081373985558',
            'address' => 'Geriya Selaras Blok A7 No.15',
            'postal_code' => '16620',
        ]);

        $shipping = ShippingMethod::create(['name' => 'Standard']);
        $voucher = Voucher::create([
            'code' => 'HEMAT5K',
            'type' => 'fixed',
            'type_voucher' => 'general',
            'value' => 5000,
            'min_order' => 10000,
            'quota' => 5,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        $category = CategoriesProduct::create(['name' => 'Kabel']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel ECOVA',
            'price' => 20000,
            'sales_price' => 25000,
            'stock' => 10,
        ]);

        $cartItem = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->partialMock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getSnapToken')
                ->twice()
                ->andReturn('snap-token-bca-001', 'snap-token-qris-002');
            $mock->shouldReceive('fetchTransactionStatus')
                ->andReturn(null);
        });

        // 1. Klik Bayar -> Minta Snap Token (2 * 25,000 - 5,000 + 500 asuransi = 45,500)
        $snapResponse = $this->actingAs($customer)
            ->postJson(route('checkout.snap-token'), [
                'address_id' => $address->id,
                'shipping_id' => $shipping->id,
                'voucher_id' => $voucher->id,
                'use_insurance' => true,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'cart_item_id' => $cartItem->id,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonStructure(['order_code', 'snap_token']);

        $orderCodeBca = $snapResponse->json('order_code');
        $this->assertSame('snap-token-bca-001', $snapResponse->json('snap_token'));

        // Sebelum pembayaran berhasil, database orders masih kosong & stok belum berkurang
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock);

        // Jika status masih pending, harus ditolak dan tidak masuk database
        $this->actingAs($customer)
            ->postJson(route('checkout.complete'), [
                'order_code' => $orderCodeBca,
                'snap_token' => 'snap-token-bca-001',
                'payment_result' => [
                    'transaction_id' => 'tx-pending-001',
                    'payment_type' => 'bank_transfer',
                    'va_numbers' => [['bank' => 'bca', 'va_number' => '80881111']],
                    'transaction_status' => 'pending',
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);

        // 2. Setelah pembayaran BCA VA berhasil (settlement), masuk ke orders, order_items, payments dengan payment_type = "bca"
        $this->actingAs($customer)
            ->postJson(route('checkout.complete'), [
                'order_code' => $orderCodeBca,
                'snap_token' => 'snap-token-bca-001',
                'payment_result' => [
                    'transaction_id' => 'tx-bca-001',
                    'payment_type' => 'bank_transfer',
                    'va_numbers' => [['bank' => 'bca', 'va_number' => '80881111']],
                    'transaction_status' => 'settlement',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('order.order_code', $orderCodeBca)
            ->assertJsonPath('order.payment_type', 'bca');

        $this->assertDatabaseHas('orders', [
            'order_code' => $orderCodeBca,
            'user_id' => $customer->id,
            'subtotal' => 50000.00,
            'discount' => 5000.00,
            'shipping_cost' => 500.00,
            'total' => 45500.00,
            'snap_token' => 'snap-token-bca-001',
            'payment_status' => 'paid',
        ]);
        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'tx-bca-001',
            'payment_type' => 'bca',
            'transaction_status' => 'settlement',
        ]);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(4, $voucher->fresh()->quota);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);

        // 3. Checkout langsung dengan metode QRIS -> tersimpan sebagai string "qris"
        $snapQris = $this->actingAs($customer)
            ->postJson(route('checkout.snap-token'), [
                'address_id' => $address->id,
                'shipping_id' => $shipping->id,
                'use_insurance' => false,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'cart_item_id' => null,
                    ],
                ],
            ])
            ->assertOk();

        $orderCodeQris = $snapQris->json('order_code');

        $this->actingAs($customer)
            ->postJson(route('checkout.complete'), [
                'order_code' => $orderCodeQris,
                'snap_token' => 'snap-token-qris-002',
                'payment_result' => [
                    'transaction_id' => 'tx-qris-002',
                    'payment_type' => 'qris',
                    'acquirer' => 'gopay',
                    'transaction_status' => 'settlement',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('order.payment_type', 'qris');

        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'tx-qris-002',
            'payment_type' => 'qris',
            'gross_amount' => 25000.00,
        ]);
        $this->assertSame(7, $product->fresh()->stock);
    }
}
