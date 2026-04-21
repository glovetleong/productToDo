<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_name_in_fillable(): void
    {
        $fillable = (new Category)->getFillable();

        $this->assertContains('name', $fillable);
    }

    public function test_category_has_many_products(): void
    {
        $category = Category::factory()->create();
        Product::factory(3)->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Collection::class, $category->products);
        $this->assertCount(3, $category->products);
    }

    public function test_category_products_are_product_instances(): void
    {
        $category = Category::factory()->create();
        Product::factory(2)->create(['category_id' => $category->id]);

        $category->products->each(function ($product) {
            $this->assertInstanceOf(Product::class, $product);
        });
    }

    public function test_category_can_be_created_via_factory(): void
    {
        $category = Category::factory()->create(['name' => 'Electronics']);

        $this->assertDatabaseHas('categories', ['name' => 'Electronics']);
    }

    public function test_category_with_no_products_returns_empty_collection(): void
    {
        $category = Category::factory()->create();

        $this->assertCount(0, $category->products);
    }
}
