<?php

namespace Tests\Feature\Admin;

use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ShippingMethodManagementTest extends TestCase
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
    }

    public function test_admin_can_view_create_edit_and_delete_shipping_methods(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('partner.shipping.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.shipping.store'), [
                'name' => 'JNE Reguler',
            ])
            ->assertRedirect(route('partner.shipping.index'));

        $shipping = ShippingMethod::query()->where('name', 'JNE Reguler')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('partner.shipping.edit', $shipping))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.shipping.update', $shipping), [
                'name' => 'JNE YES',
            ])
            ->assertRedirect(route('partner.shipping.index'));

        $this->assertDatabaseHas('shipping_methods', [
            'id' => $shipping->id,
            'name' => 'JNE YES',
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.shipping.destroy', $shipping))
            ->assertRedirect(route('partner.shipping.index'));

        $this->assertDatabaseMissing('shipping_methods', ['id' => $shipping->id]);
    }

    public function test_customer_cannot_access_admin_shipping(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.shipping.index'))
            ->assertForbidden();
    }
}
