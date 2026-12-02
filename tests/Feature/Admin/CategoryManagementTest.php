<?php

namespace Tests\Feature\Admin;

use App\Models\CategoriesProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_edit_and_delete_categories(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('partner.categories.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('partner.categories.store'), ['name' => 'Kabel'])
            ->assertRedirect(route('partner.categories.index'));

        $category = CategoriesProduct::query()->where('name', 'Kabel')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('partner.categories.edit', $category))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('partner.categories.update', $category), ['name' => 'Kabel Listrik'])
            ->assertRedirect(route('partner.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kabel Listrik',
        ]);

        $this->actingAs($admin)
            ->delete(route('partner.categories.destroy', $category))
            ->assertRedirect(route('partner.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_customer_cannot_access_admin_categories(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('partner.categories.index'))
            ->assertForbidden();
    }
}
