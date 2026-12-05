<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VoucherManagementTest extends TestCase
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
                $table->enum('type_voucher', ['general', 'products'])->default('general');
                $table->decimal('value', 12, 2);
                $table->decimal('min_order', 12, 2)->default(0);
                $table->integer('quota')->default(0);
                $table->date('start_date');
                $table->date('end_date');
            });
        }
    }

    public function test_admin_can_view_create_edit_and_delete_vouchers(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('partner.vouchers.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.vouchers.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.vouchers.store'), [
                'code' => 'hemat10',
                'type' => 'percent',
                'type_voucher' => 'products',
                'value' => 10,
                'min_order' => 100000,
                'quota' => 50,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ])
            ->assertRedirect(route('partner.vouchers.index'));

        $voucher = Voucher::query()->where('code', 'HEMAT10')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('partner.vouchers.edit', $voucher))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.vouchers.update', $voucher), [
                'code' => 'HEMAT20K',
                'type' => 'fixed',
                'value' => 20000,
                'min_order' => 150000,
                'quota' => 25,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ])
            ->assertRedirect(route('partner.vouchers.index'));

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'code' => 'HEMAT20K',
            'type' => 'fixed',
            'type_voucher' => 'general',
            'quota' => 25,
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.vouchers.destroy', $voucher))
            ->assertRedirect(route('partner.vouchers.index'));

        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_percent_voucher_cannot_exceed_100_percent(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('partner.vouchers.store'), [
                'code' => 'OVER100',
                'type' => 'percent',
                'value' => 150,
                'min_order' => 0,
                'quota' => 10,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ])
            ->assertSessionHasErrors(['value']);
    }

    public function test_customer_cannot_access_admin_vouchers(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.vouchers.index'))
            ->assertForbidden();
    }
}
