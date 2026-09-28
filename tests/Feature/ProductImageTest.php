<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Customer']);

        $this->admin = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        $this->category = Category::create([
            'name' => 'Futsal',
        ]);
    }

    public function test_kelola_produk_index_formats_image_urls(): void
    {
        $product = Product::create([
            'name' => 'Novos Futsal Pro',
            'category_id' => $this->category->id,
            'price' => 150000,
            'images' => ['products/novos_sample.jpg'],
        ]);

        $response = $this->actingAs($this->admin)->get(route('staf.kelola-produk'));
        $response->assertOk();

        $viewProducts = $response->viewData('products');
        $this->assertNotEmpty($viewProducts);

        $found = collect($viewProducts)->firstWhere('id', $product->id);
        $this->assertNotNull($found);
        $this->assertCount(1, $found['images']);
        $this->assertStringContainsString('/storage/products/novos_sample.jpg', $found['images'][0]);
        $this->assertStringNotContainsString('/storage/storage/', $found['images'][0]);
    }

    public function test_product_store_with_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('test_jersey.jpg', 600, 600);

        $response = $this->actingAs($this->admin)->post(route('staf.kelola-produk.store'), [
            'name' => 'New Jersey',
            'category_id' => $this->category->id,
            'price' => 175000,
            'images' => [$file],
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $productData = $response->json('product');
        $this->assertNotEmpty($productData['images']);
        $this->assertStringContainsString('/storage/products/', $productData['images'][0]);
    }

    public function test_product_update_preserves_existing_images_with_proper_prefix(): void
    {
        Storage::fake('public');

        $product = Product::create([
            'name' => 'Original Jersey',
            'category_id' => $this->category->id,
            'price' => 120000,
            'images' => ['products/existing_jersey.jpg'],
        ]);

        // Simulate modal edit sending existing_images
        $response = $this->actingAs($this->admin)->put(route('staf.kelola-produk.update', $product->id), [
            'name' => 'Updated Jersey Name',
            'category_id' => $this->category->id,
            'price' => 130000,
            'existing_images' => [
                'https://novos.co.id/storage/products/existing_jersey.jpg'
            ],
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $product->refresh();
        $this->assertEquals(['products/existing_jersey.jpg'], $product->images);

        $productData = $response->json('product');
        $this->assertStringContainsString('/storage/products/existing_jersey.jpg', $productData['images'][0]);
    }

    public function test_product_model_image_url_accessor(): void
    {
        $product = new Product([
            'name' => 'Model Test',
            'image' => 'products/sample.png',
        ]);

        $this->assertStringContainsString('/storage/products/sample.png', $product->image_url);
        $this->assertStringNotContainsString('/storage/storage/', $product->image_url);

        // Test with redundant storage/ prefix
        $productRedundant = new Product([
            'name' => 'Model Test 2',
            'image' => 'storage/products/sample2.png',
        ]);
        $this->assertStringContainsString('/storage/products/sample2.png', $productRedundant->image_url);
        $this->assertStringNotContainsString('/storage/storage/', $productRedundant->image_url);
    }
}
