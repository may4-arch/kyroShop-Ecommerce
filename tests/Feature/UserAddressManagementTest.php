<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserAddressManagementTest extends TestCase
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
            });
        }
    }

    public function test_customer_can_crud_registered_addresses_and_cannot_delete_other_or_used_address(): void
    {
        $customer = User::factory()->create();
        $otherUser = User::factory()->create();
        $location = Location::factory()->create([
            'province' => 'Jawa Barat',
            'city' => 'Kota Bogor',
        ]);

        // Create
        $this->actingAs($customer)
            ->post(route('addresses.store'), [
                'location_id' => $location->id,
                'recipient_name' => 'Andi',
                'phone' => '081234567890',
                'address' => 'Jl. Pajajaran No. 10',
                'postal_code' => '16143',
                'latitude' => -6.5971234,
                'longitude' => 106.8060123,
            ])
            ->assertRedirect();

        $address = $customer->addresses()->firstOrFail();

        // Index
        $this->actingAs($customer)
            ->get(route('addresses.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Profile/Addresses')
                ->has('addresses', 1)
                ->where('addresses.0.recipient_name', 'Andi')
            );

        // Update
        $this->actingAs($customer)
            ->put(route('addresses.update', $address), [
                'location_id' => $location->id,
                'recipient_name' => 'Andi Wijaya',
                'phone' => '081234567899',
                'address' => 'Jl. Pajajaran No. 99',
                'postal_code' => '16143',
                'latitude' => -6.6000000,
                'longitude' => 106.8100000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_addresses', [
            'id' => $address->id,
            'recipient_name' => 'Andi Wijaya',
            'address' => 'Jl. Pajajaran No. 99',
        ]);

        // Other user cannot update or delete
        $this->actingAs($otherUser)
            ->delete(route('addresses.destroy', $address))
            ->assertForbidden();

        // Delete unused address succeeds
        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $address))
            ->assertRedirect();
        $this->assertDatabaseMissing('user_addresses', ['id' => $address->id]);

        // Address referenced by order cannot be deleted
        $usedAddress = $customer->addresses()->create([
            'location_id' => $location->id,
            'recipient_name' => 'Budi',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka',
        ]);
        $shipping = ShippingMethod::create(['name' => 'Lalamove']);
        Order::create([
            'order_code' => 'ORD-ADDR-1',
            'user_id' => $customer->id,
            'address_id' => $usedAddress->id,
            'shipping_id' => $shipping->id,
            'subtotal' => 25000,
            'total' => 25000,
        ]);

        $this->actingAs($customer)
            ->delete(route('addresses.destroy', $usedAddress))
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('user_addresses', ['id' => $usedAddress->id]);
    }
}
