<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin    = User::factory()->create(['is_admin' => true]);
        $this->category = Category::factory()->create(['name' => 'Electronics']);

        $this->actingAs($this->admin);
    }

    // ------------------------------------------------------------------ index

    public function test_products_index_page_loads(): void
    {
        $this->get('/products')
            ->assertStatus(200)
            ->assertSee('Products');
    }

    public function test_products_index_shows_existing_products(): void
    {
        Product::factory()->create([
            'category_id' => $this->category->id,
            'name'        => 'Special Widget',
        ]);

        $this->get('/products')
            ->assertStatus(200)
            ->assertSee('Special Widget');
    }

    public function test_products_index_can_filter_by_status(): void
    {
        Product::factory()->create(['category_id' => $this->category->id, 'name' => 'Active Product', 'enabled' => true]);
        Product::factory()->create(['category_id' => $this->category->id, 'name' => 'Inactive Product', 'enabled' => false]);

        $this->get('/products?status=enabled')
            ->assertStatus(200)
            ->assertSee('Active Product')
            ->assertDontSee('Inactive Product');
    }

    public function test_products_index_can_filter_by_category(): void
    {
        $otherCat = Category::factory()->create(['name' => 'Clothing']);
        Product::factory()->create(['category_id' => $this->category->id, 'name' => 'Tech Item']);
        Product::factory()->create(['category_id' => $otherCat->id, 'name' => 'T-Shirt']);

        $this->get('/products?category_id=' . $this->category->id)
            ->assertStatus(200)
            ->assertSee('Tech Item')
            ->assertDontSee('T-Shirt');
    }

    public function test_products_index_paginates_results(): void
    {
        Product::factory(20)->create(['category_id' => $this->category->id]);

        $this->get('/products')
            ->assertStatus(200);
    }

    // ----------------------------------------------------------------- create

    public function test_create_product_page_loads(): void
    {
        $this->get('/products/create')
            ->assertStatus(200)
            ->assertSee('Create Product');
    }

    public function test_admin_can_create_a_product(): void
    {
        $this->post('/products', [
            'name'        => 'New Gadget',
            'category_id' => $this->category->id,
            'description' => 'A cool gadget',
            'price'       => 29.99,
            'stock'       => 100,
            'enabled'     => 1,
        ])->assertRedirect('/products')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['name' => 'New Gadget']);
    }

    public function test_create_product_fails_with_missing_name(): void
    {
        $this->post('/products', [
            'category_id' => $this->category->id,
            'price'       => 29.99,
            'stock'       => 10,
            'enabled'     => 1,
        ])->assertSessionHasErrors('name');
    }

    public function test_create_product_fails_with_invalid_category(): void
    {
        $this->post('/products', [
            'name'        => 'Bad Product',
            'category_id' => 99999,
            'price'       => 29.99,
            'stock'       => 10,
            'enabled'     => 1,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_create_product_fails_with_negative_price(): void
    {
        $this->post('/products', [
            'name'        => 'Cheap',
            'category_id' => $this->category->id,
            'price'       => -1,
            'stock'       => 10,
            'enabled'     => 1,
        ])->assertSessionHasErrors('price');
    }

    // ------------------------------------------------------------------- show

    public function test_product_show_page_loads(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id, 'name' => 'Display Widget']);

        $this->get('/products/' . $product->id)
            ->assertStatus(200)
            ->assertSee('Display Widget');
    }

    public function test_show_returns_404_for_nonexistent_product(): void
    {
        $this->get('/products/99999')
            ->assertStatus(404);
    }

    // -------------------------------------------------------------------- edit

    public function test_edit_product_page_loads(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $this->get('/products/' . $product->id . '/edit')
            ->assertStatus(200)
            ->assertSee('Edit Product');
    }

    public function test_admin_can_update_a_product(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'name'        => 'Old Name',
        ]);

        $this->put('/products/' . $product->id, [
            'name'        => 'Updated Name',
            'category_id' => $this->category->id,
            'price'       => 59.99,
            'stock'       => 20,
            'enabled'     => 1,
        ])->assertRedirect('/products')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Updated Name']);
    }

    public function test_update_fails_with_invalid_data(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $this->put('/products/' . $product->id, [
            'name'        => '',
            'category_id' => $this->category->id,
            'price'       => -10,
            'stock'       => -1,
            'enabled'     => 1,
        ])->assertSessionHasErrors(['name', 'price', 'stock']);
    }

    // ----------------------------------------------------------------- destroy

    public function test_admin_can_soft_delete_product(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $this->delete('/products/' . $product->id)
            ->assertRedirect('/products')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    // -------------------------------------------------------------- bulk delete

    public function test_admin_can_bulk_delete_products(): void
    {
        $products = Product::factory(3)->create(['category_id' => $this->category->id]);
        $ids      = $products->pluck('id')->toArray();

        $this->deleteJson('/products/bulk-delete', ['ids' => $ids])
            ->assertStatus(200)
            ->assertJsonFragment(['message' => '3 product(s) deleted successfully.']);

        foreach ($ids as $id) {
            $this->assertSoftDeleted('products', ['id' => $id]);
        }
    }

    public function test_bulk_delete_fails_with_empty_ids(): void
    {
        $this->deleteJson('/products/bulk-delete', ['ids' => []])
            ->assertStatus(422);
    }

    // ----------------------------------------------------------------- export

    public function test_admin_can_export_products_to_excel(): void
    {
        Product::factory(5)->create(['category_id' => $this->category->id]);

        $response = $this->get('/products/export');

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
    }

    // ------------------------------------------------- non-admin is blocked

    public function test_non_admin_user_cannot_access_products(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);
        $this->actingAs($regularUser);

        $this->get('/products')
            ->assertStatus(403);
    }
}
