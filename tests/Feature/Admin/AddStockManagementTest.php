<?php

namespace Tests\Feature\Admin;

use App\Models\CategoriesProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddStockManagementTest extends TestCase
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
    }

    public function test_admin_can_view_add_and_edit_product_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $category = CategoriesProduct::create(['name' => 'Panel']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Box Panel 40x60',
            'price' => 350000,
            'sales_price' => 425000,
            'stock' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('partner.add-stock.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.add-stock.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.add-stock.store'), [
                'product_id' => $product->id,
                'quantity' => 15,
            ])
            ->assertRedirect(route('partner.add-stock.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 20,
        ]);

        $this->actingAs($admin)
            ->get(route('partner.add-stock.edit', $product))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.add-stock.update', $product), [
                'stock' => 50,
            ])
            ->assertRedirect(route('partner.add-stock.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 50,
        ]);
    }

    public function test_customer_cannot_access_admin_add_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.add-stock.index'))
            ->assertForbidden();
    }
}
