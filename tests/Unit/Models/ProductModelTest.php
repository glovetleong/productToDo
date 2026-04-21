<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_has_expected_fillable_fields(): void
    {
        $fillable = (new Product)->getFillable();

        $this->assertContains('name', $fillable);
        $this->assertContains('category_id', $fillable);
        $this->assertContains('description', $fillable);
        $this->assertContains('price', $fillable);
        $this->assertContains('stock', $fillable);
        $this->assertContains('enabled', $fillable);
    }

    public function test_product_casts_price_to_decimal(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create([
            'category_id' => $category->id,
            'price'       => '49.99',
        ]);

        $this->assertIsFloat((float) $product->price);
        $this->assertEquals(49.99, (float) $product->price);
    }

    public function test_product_casts_enabled_to_boolean(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create([
            'category_id' => $category->id,
            'enabled'     => 1,
        ]);

        $this->assertIsBool($product->enabled);
    }

    public function test_product_casts_stock_to_integer(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create([
            'category_id' => $category->id,
            'stock'       => '100',
        ]);

        $this->assertIsInt($product->stock);
    }

    public function test_product_belongs_to_category(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    public function test_product_soft_deletes(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create(['category_id' => $category->id]);
        $id       = $product->id;

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $id]);
        $this->assertNull(Product::find($id));
        $this->assertNotNull(Product::withTrashed()->find($id));
    }

    public function test_product_can_be_created_via_factory(): void
    {
        $category = Category::factory()->create();
        $product  = Product::factory()->create(['category_id' => $category->id]);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
