<?php

namespace Tests\Feature\Admin;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_edit_and_delete_locations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('partner.locations.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.locations.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.locations.store'), [
                'province' => 'Jawa Barat',
                'city' => 'Kota Bogor',
            ])
            ->assertRedirect(route('partner.locations.index'));

        $location = Location::query()
            ->where('province', 'Jawa Barat')
            ->where('city', 'Kota Bogor')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('partner.locations.edit', $location))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.locations.update', $location), [
                'province' => 'Jawa Barat',
                'city' => 'Kabupaten Bogor',
            ])
            ->assertRedirect(route('partner.locations.index'));

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'province' => 'Jawa Barat',
            'city' => 'Kabupaten Bogor',
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.locations.destroy', $location))
            ->assertRedirect(route('partner.locations.index'));

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_admin_cannot_create_duplicate_province_and_city(): void
    {
        $admin = User::factory()->admin()->create();
        Location::factory()->create([
            'province' => 'Jawa Barat',
            'city' => 'Kota Bogor',
        ]);

        $this->actingAs($admin)
            ->post(route('partner.locations.store'), [
                'province' => 'Jawa Barat',
                'city' => 'Kota Bogor',
            ])
            ->assertSessionHasErrors(['city']);
    }

    public function test_customer_cannot_access_admin_locations(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.locations.index'))
            ->assertForbidden();
    }
}
