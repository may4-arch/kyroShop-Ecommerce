<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesTransactionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $tables = [
            'products' => fn (Blueprint $t) => $t->id() && $t->string('name'),
            'shipping_methods' => fn (Blueprint $t) => $t->id() && $t->string('name'),
            'vouchers' => fn (Blueprint $t) => $t->id() && $t->string('code'),
            'order_items' => function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('order_id');
                $t->unsignedBigInteger('product_id');
                $t->decimal('price', 12, 2);
                $t->integer('quantity');
            },
            'payments' => function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('order_id');
                $t->string('transaction_id')->nullable();
                $t->string('payment_type')->nullable();
                $t->decimal('gross_amount', 12, 2);
                $t->string('transaction_status');
                $t->string('fraud_status')->nullable();
                $t->json('raw_response')->nullable();
                $t->timestamp('created_at')->nullable();
            },
            'orders' => function (Blueprint $t) {
                $t->id();
                $t->string('order_code')->unique();
                $t->unsignedBigInteger('user_id');
                $t->unsignedBigInteger('address_id');
                $t->unsignedBigInteger('shipping_id');
                $t->unsignedBigInteger('voucher_id')->nullable();
                $t->decimal('subtotal', 12, 2);
                $t->decimal('discount', 12, 2)->default(0);
                $t->decimal('shipping_cost', 12, 2)->default(0);
                $t->decimal('total', 12, 2);
                $t->string('snap_token')->nullable();
                $t->string('payment_status')->default('pending');
                $t->string('status')->default('pending');
                $t->dateTime('paid_at')->nullable();
                $t->timestamp('created_at')->nullable();
            },
        ];

        foreach ($tables as $name => $definition) {
            if (! Schema::hasTable($name)) {
                Schema::create($name, $definition);
            }
        }
    }

    private function makeOrder(User $customer, string $code = 'ORD-1'): Order
    {
        return Order::create([
            'order_code' => $code,
            'user_id' => $customer->id,
            'address_id' => 1,
            'shipping_id' => 1,
            'subtotal' => 50000,
            'discount' => 0,
            'shipping_cost' => 0,
            'total' => 50000,
            'payment_status' => 'paid',
        ]);
    }

    public function test_admin_can_list_view_and_change_status_of_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->makeOrder(User::factory()->create(['name' => 'Budi']));

        $this->actingAs($admin)
            ->get(route('partner.sales-transactions.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/salesTransactions/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.order_code', 'ORD-1')
            );

        $this->actingAs($admin)
            ->get(route('partner.sales-transactions.show', $order))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/salesTransactions/View'));

        $this->actingAs($admin)
            ->put(route('partner.sales-transactions.update', $order), ['status' => 'await'])
            ->assertRedirect();
        $this->assertSame('await', $order->fresh()->status);

        $this->actingAs($admin)
            ->get(route('partner.sales-transactions.invoice', $order))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/salesTransactions/Invoice')
                ->where('order.id', $order->id)
                ->where('order.status', 'await')
            );

        $this->actingAs($admin)
            ->put(route('partner.sales-transactions.update', $order), ['status' => 'shipped'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('partner.sales-transactions.invoice', $order))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('order.status', 'shipped'));

        $unpaidOrder = $this->makeOrder(User::factory()->create(['name' => 'Siti']), 'ORD-2');
        $unpaidOrder->update(['payment_status' => 'pending']);

        $this->actingAs($admin)
            ->get(route('partner.sales-transactions.invoice', $unpaidOrder))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('partner.sales-transactions.update', $order), ['status' => 'sent'])
            ->assertSessionHasErrors('status');
    }

    public function test_customer_cannot_access_sales_transactions(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrder($customer, 'ORD-CUST-1');

        $this->actingAs($customer)
            ->get(route('partner.sales-transactions.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('partner.sales-transactions.invoice', $order))
            ->assertForbidden();
    }
}
