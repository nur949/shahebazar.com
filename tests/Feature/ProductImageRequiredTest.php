<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImageRequiredTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('Secret#2026'), 'is_admin' => true]);
    }

    private function productData(Category $category): array
    {
        return ['name' => 'Test Pen', 'slug' => 'test-pen', 'category_id' => $category->id, 'price' => 50, 'stock' => 10, 'is_active' => 1];
    }

    public function test_a_new_product_needs_a_main_image(): void
    {
        $category = Category::create(['name' => 'Books', 'slug' => 'books', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.resource.store', 'products'), $this->productData($category))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
    }

    public function test_the_main_image_cannot_be_removed_from_a_saved_product(): void
    {
        $category = Category::create(['name' => 'Books', 'slug' => 'books', 'is_active' => true]);
        $product = Product::create($this->productData($category) + ['image' => 'uploads/products/test-pen.jpg']);

        $this->actingAs($this->admin())
            ->put(route('admin.resource.update', ['products', $product->id]), $this->productData($category) + ['remove_image' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame('uploads/products/test-pen.jpg', $product->fresh()->image);
    }

    public function test_a_new_product_with_an_image_is_saved(): void
    {
        $category = Category::create(['name' => 'Books', 'slug' => 'books', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.resource.store', 'products'), $this->productData($category) + ['image' => UploadedFile::fake()->image('pen.jpg', 800, 800)])
            ->assertSessionHasNoErrors();

        $image = Product::first()?->image;
        $this->assertNotNull($image);

        // The uploader writes to the real public folder, so remove the test file.
        @unlink(public_path($image));
    }
}
