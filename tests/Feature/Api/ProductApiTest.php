<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin    = User::factory()->create(['is_admin' => true]);
        $this->category = Category::factory()->create(['name' => 'Electronics']);

        Sanctum::actingAs($this->admin, ['admin']);
    }

    // ------------------------------------------------------------------ index

    public function test_admin_can_list_products(): void
    {
        Product::factory(5)->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'name', 'price', 'stock', 'enabled', 'category']],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_product_list_includes_category_id_and_name(): void
    {
        Product::factory()->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products');

        $response->assertStatus(200);
        $product = $response->json('data')[0];
        $this->assertArrayHasKey('category', $product);
        $this->assertEquals($this->category->id, $product['category']['id']);
        $this->assertEquals('Electronics', $product['category']['name']);
    }

    public function test_products_can_be_filtered_by_category_id(): void
    {
        $otherCategory = Category::factory()->create();
        Product::factory(3)->create(['category_id' => $this->category->id]);
        Product::factory(2)->create(['category_id' => $otherCategory->id]);

        $response = $this->getJson('/api/products?category_id=' . $this->category->id);

        $response->assertStatus(200);
        // All returned items must belong to the filtered category
        $items = $response->json('data');
        $this->assertCount(3, $items);
        foreach ($items as $item) {
            $this->assertEquals($this->category->id, $item['category']['id']);
        }
    }

    public function test_products_can_be_filtered_by_status_enabled(): void
    {
        Product::factory(4)->create(['category_id' => $this->category->id, 'enabled' => true]);
        Product::factory(2)->create(['category_id' => $this->category->id, 'enabled' => false]);

        $response = $this->getJson('/api/products?status=enabled');

        $response->assertStatus(200);
        $items = $response->json('data');
        $this->assertCount(4, $items);
        foreach ($items as $item) {
            $this->assertTrue($item['enabled']);
        }
    }

    public function test_products_can_be_filtered_by_status_disabled(): void
    {
        Product::factory(4)->create(['category_id' => $this->category->id, 'enabled' => true]);
        Product::factory(2)->create(['category_id' => $this->category->id, 'enabled' => false]);

        $response = $this->getJson('/api/products?status=disabled');

        $response->assertStatus(200);
        $items = $response->json('data');
        $this->assertCount(2, $items);
        foreach ($items as $item) {
            $this->assertFalse($item['enabled']);
        }
    }

    public function test_product_list_pagination_respects_per_page(): void
    {
        Product::factory(20)->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products?per_page=5');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
    }

    public function test_per_page_is_capped_at_100(): void
    {
        Product::factory(10)->create(['category_id' => $this->category->id]);

        // Requesting more than 100 should still return only up to 100 per page;
        // with 10 products, all 10 are returned (10 ≤ 100 cap)
        $response = $this->getJson('/api/products?per_page=999');

        $response->assertStatus(200);
        $items = $response->json('data');
        $this->assertLessThanOrEqual(100, count($items));
        $this->assertCount(10, $items);
    }

    public function test_soft_deleted_products_not_shown_in_list(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        $product->delete();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
    }

    // ------------------------------------------------------------------ store

    public function test_admin_can_create_product(): void
    {
        $payload = [
            'name'        => 'Mechanical Keyboard',
            'category_id' => $this->category->id,
            'description' => 'A great keyboard',
            'price'       => 89.99,
            'stock'       => 50,
            'enabled'     => true,
        ];

        $response = $this->postJson('/api/products', $payload);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'Mechanical Keyboard'])
            ->assertJsonPath('data.category.id', $this->category->id)
            ->assertJsonPath('data.category.name', 'Electronics');

        $this->assertDatabaseHas('products', ['name' => 'Mechanical Keyboard']);
    }

    public function test_store_fails_with_missing_required_fields(): void
    {
        $this->postJson('/api/products', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'category_id', 'price', 'stock', 'enabled']);
    }

    public function test_store_fails_with_nonexistent_category(): void
    {
        $this->postJson('/api/products', [
            'name'        => 'Test Product',
            'category_id' => 99999,
            'price'       => 9.99,
            'stock'       => 10,
            'enabled'     => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_store_fails_with_negative_price(): void
    {
        $this->postJson('/api/products', [
            'name'        => 'Bad Product',
            'category_id' => $this->category->id,
            'price'       => -5,
            'stock'       => 10,
            'enabled'     => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_store_fails_with_negative_stock(): void
    {
        $this->postJson('/api/products', [
            'name'        => 'Bad Product',
            'category_id' => $this->category->id,
            'price'       => 10.00,
            'stock'       => -1,
            'enabled'     => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);
    }

    // ------------------------------------------------------------------- show

    public function test_admin_can_view_product_detail(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products/' . $product->id);

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $product->id, 'name' => $product->name])
            ->assertJsonPath('data.category.id', $this->category->id);
    }

    public function test_show_returns_404_for_nonexistent_product(): void
    {
        $this->getJson('/api/products/99999')
            ->assertStatus(404);
    }

    public function test_show_returns_404_for_soft_deleted_product(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        $product->delete();

        $this->getJson('/api/products/' . $product->id)
            ->assertStatus(404);
    }

    // ----------------------------------------------------------------- destroy

    public function test_admin_can_soft_delete_product(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $this->deleteJson('/api/products/' . $product->id)
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Product deleted successfully.']);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_destroy_returns_404_for_nonexistent_product(): void
    {
        $this->deleteJson('/api/products/99999')
            ->assertStatus(404);
    }

    // -------------------------------------------------------------- bulk delete

    public function test_admin_can_bulk_delete_products(): void
    {
        $products = Product::factory(3)->create(['category_id' => $this->category->id]);
        $ids      = $products->pluck('id')->toArray();

        $response = $this->deleteJson('/api/products', ['ids' => $ids]);

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => '3 product(s) deleted successfully.']);

        foreach ($ids as $id) {
            $this->assertSoftDeleted('products', ['id' => $id]);
        }
    }

    public function test_bulk_delete_fails_with_empty_ids(): void
    {
        $this->deleteJson('/api/products', ['ids' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ids']);
    }

    public function test_bulk_delete_fails_with_nonexistent_ids(): void
    {
        $this->deleteJson('/api/products', ['ids' => [99999, 88888]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ids.0', 'ids.1']);
    }

    public function test_bulk_delete_requires_ids_field(): void
    {
        $this->deleteJson('/api/products', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ids']);
    }

}
