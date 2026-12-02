<?php

namespace Tests\Feature\Admin;

use App\Models\CategoriesProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductManagementTest extends TestCase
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
    }

    public function test_admin_can_view_create_edit_and_delete_products(): void
    {
        $admin = User::factory()->admin()->create();
        $category = CategoriesProduct::create(['name' => 'Kabel']);

        $this->actingAs($admin)
            ->get(route('partner.products.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.products.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.products.store'), [
                'category_id' => $category->id,
                'name' => 'Kabel NYM 3x2.5mm',
                'description' => 'Kabel tembaga SNI',
                'price' => 585000,
                'sales_price' => 525000,
                'stock' => 25,
            ])
            ->assertRedirect(route('partner.products.index'));

        $product = Product::query()->where('name', 'Kabel NYM 3x2.5mm')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('partner.products.edit', $product))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Kabel NYM 3x2.5mm 50m',
                'description' => 'Updated',
                'price' => 600000,
                'sales_price' => 550000,
                'stock' => 30,
            ])
            ->assertRedirect(route('partner.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Kabel NYM 3x2.5mm 50m',
            'sales_price' => 550000,
            'stock' => 30,
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.products.destroy', $product))
            ->assertRedirect(route('partner.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_customer_cannot_access_admin_products(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.products.index'))
            ->assertForbidden();
    }
}
