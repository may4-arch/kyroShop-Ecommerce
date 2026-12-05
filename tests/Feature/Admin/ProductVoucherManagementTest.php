<?php

namespace Tests\Feature\Admin;

use App\Models\CategoriesProduct;
use App\Models\Product;
use App\Models\ProductVoucher;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductVoucherManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_admin_can_crud_product_voucher_and_total_price_is_calculated(): void
    {
        $admin = User::factory()->admin()->create();
        $category = CategoriesProduct::create(['name' => 'Kabel']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kabel NYM',
            'price' => 50000,
            'sales_price' => 60000,
            'stock' => 10,
        ]);

        $percentVoucher = Voucher::create([
            'code' => 'DISC20',
            'type' => 'percent',
            'value' => 20,
            'min_order' => 0,
            'quota' => 10,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        $fixedVoucher = Voucher::create([
            'code' => 'POT15K',
            'type' => 'fixed',
            'value' => 15000,
            'min_order' => 0,
            'quota' => 10,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        $this->actingAs($admin)
            ->get(route('partner.product-vouchers.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.product-vouchers.create'))
            ->assertOk();

        // 60,000.00 - 20% = 48,000.00
        $this->actingAs($admin)
            ->post(route('partner.product-vouchers.store'), [
                'id_product' => $product->id,
                'id_voucher' => $percentVoucher->id,
                'qty_min' => 2,
                'qty_max' => 5,
            ])
            ->assertRedirect(route('partner.product-vouchers.index'));

        $productVoucher = ProductVoucher::query()->firstOrFail();
        $this->assertEquals(48000.00, (float) $productVoucher->total_price);

        $this->actingAs($admin)
            ->get(route('partner.product-vouchers.edit', $productVoucher))
            ->assertOk();

        // 60,000.00 - 15,000.00 = 45,000.00
        $this->actingAs($admin)
            ->put(route('partner.product-vouchers.update', $productVoucher), [
                'id_product' => $product->id,
                'id_voucher' => $fixedVoucher->id,
                'qty_min' => 1,
                'qty_max' => 3,
            ])
            ->assertRedirect(route('partner.product-vouchers.index'));

        $productVoucher->refresh();
        $this->assertEquals(45000.00, (float) $productVoucher->total_price);
        $this->assertSame(3, $productVoucher->qty_max);

        $this->actingAs($admin)
            ->delete(route('partner.product-vouchers.destroy', $productVoucher))
            ->assertRedirect(route('partner.product-vouchers.index'));

        $this->assertDatabaseMissing('product_vouchers', ['id' => $productVoucher->id]);
    }

    public function test_customer_cannot_access_admin_product_vouchers(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.product-vouchers.index'))
            ->assertForbidden();
    }

    public function test_welcome_page_includes_product_and_product_voucher_pricing(): void
    {
        $category = CategoriesProduct::create(['name' => 'Lampu']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lampu ECOVA',
            'price' => 23000,
            'sales_price' => 30000,
            'stock' => 70,
        ]);

        $voucher = Voucher::create([
            'code' => 'HEMAT01',
            'type' => 'percent',
            'value' => 20,
            'min_order' => 10000,
            'quota' => 30,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        ProductVoucher::create([
            'id_product' => $product->id,
            'id_voucher' => $voucher->id,
            'qty_min' => 2,
            'qty_max' => 2,
            'total_price' => 24000,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->has('products', 1)
            ->where('products.0.name', 'Lampu ECOVA')
            ->where('products.0.sales_price', '30000.00')
            ->where('products.0.product_vouchers.0.total_price', '24000.00')
            ->where('products.0.product_vouchers.0.voucher.code', 'HEMAT01')
        );

        $detailResponse = $this->get(route('products.show', $product));

        $detailResponse->assertOk();
        $detailResponse->assertInertia(fn ($page) => $page
            ->component('ProductDetail')
            ->where('product.id', $product->id)
            ->where('product.name', 'Lampu ECOVA')
            ->where('product.product_vouchers.0.total_price', '24000.00')
        );
    }
}
