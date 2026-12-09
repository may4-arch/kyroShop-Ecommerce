<?php

namespace Tests\Feature\Admin;

use App\Models\Location;
use App\Models\LocationMarket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationMarketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_location_market_and_main_branch_updates_storefront(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $bogor = Location::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bogor']);
        $bandung = Location::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung']);

        // Create first branch as main_branch = 1
        $this->actingAs($admin)
            ->post(route('partner.location-market.store'), [
                'location_id' => $bogor->id,
                'main_branch' => true,
                'email' => 'bogor@kyropedia.test',
                'phone' => '0811111111',
            ])
            ->assertRedirect(route('partner.location-market.index'));

        $firstMarket = LocationMarket::query()->firstOrFail();
        $this->assertTrue($firstMarket->main_branch);

        // Welcome & Beranda show Kota Bogor
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('mainStoreLocation', 'Kota Bogor'));
        $this->actingAs($customer)->get(route('beranda'))->assertOk()->assertInertia(fn ($page) => $page->where('mainStoreLocation', 'Kota Bogor'));

        // Create second branch with main_branch = 1 -> first branch automatically resets to 0
        $this->actingAs($admin)
            ->post(route('partner.location-market.store'), [
                'location_id' => $bandung->id,
                'main_branch' => true,
                'email' => 'bandung@kyropedia.test',
                'phone' => '0822222222',
            ])
            ->assertRedirect(route('partner.location-market.index'));

        $this->assertFalse($firstMarket->fresh()->main_branch);
        $secondMarket = LocationMarket::query()->where('location_id', $bandung->id)->firstOrFail();
        $this->assertTrue($secondMarket->main_branch);

        // Welcome & Beranda now show Kota Bandung
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('mainStoreLocation', 'Kota Bandung'));

        // Edit & Delete
        $this->actingAs($admin)
            ->get(route('partner.location-market.edit', $secondMarket))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.location-market.update', $secondMarket), [
                'location_id' => $bandung->id,
                'main_branch' => true,
                'email' => 'bandung-updated@kyropedia.test',
                'phone' => '0833333333',
            ])
            ->assertRedirect(route('partner.location-market.index'));

        $this->assertDatabaseHas('location_market', [
            'id' => $secondMarket->id,
            'email' => 'bandung-updated@kyropedia.test',
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.location-market.destroy', $firstMarket))
            ->assertRedirect(route('partner.location-market.index'));

        $this->assertDatabaseMissing('location_market', ['id' => $firstMarket->id]);
    }

    public function test_customer_cannot_access_admin_location_market(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.location-market.index'))
            ->assertForbidden();
    }
}
