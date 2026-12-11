<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSizesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function sizedProduct(array $stockBySize): Product
    {
        $product = Product::factory()->withSizes()->create([
            'category_id' => Category::factory()->create()->id,
        ]);

        foreach ($stockBySize as $size => $stock) {
            ProductSize::factory()->create(['product_id' => $product->id, 'size' => $size, 'stock' => $stock]);
        }

        return $product->fresh('sizes');
    }

    public function test_xxxl_is_one_of_the_admin_sizes(): void
    {
        $this->assertContains('XXXL', ProductSize::SIZES);
    }

    public function test_admin_can_create_a_product_with_xxxl_stock(): void
    {
        $admin    = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $name     = 'XXXL Kurta ' . uniqid();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name'        => $name,
                'price'       => 1499,
                'category_id' => $category->id,
                'has_sizes'   => '1',
                'sizes'       => ['M' => 3, 'XXXL' => 2],
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', $name)->firstOrFail();
        $this->assertSame(2, (int) $product->sizes()->where('size', 'XXXL')->value('stock'));
        $this->assertSame(3, (int) $product->sizes()->where('size', 'M')->value('stock'));
    }

    public function test_admin_can_add_xxxl_stock_to_an_existing_product(): void
    {
        $admin   = User::factory()->admin()->create();
        $product = $this->sizedProduct(['M' => 5, 'XXL' => 1]);

        $this->actingAs($admin)
            ->post(route('admin.products.update', $product->id), [
                'name'        => $product->name,
                'price'       => $product->price,
                'category_id' => $product->category_id,
                'has_sizes'   => '1',
                'sizes'       => ['M' => 5, 'XXL' => 1, 'XXXL' => 4],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(4, (int) $product->sizes()->where('size', 'XXXL')->value('stock'));
    }

    public function test_admin_edit_form_shows_the_xxxl_stock_box(): void
    {
        $admin   = User::factory()->admin()->create();
        $product = $this->sizedProduct(['M' => 5]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product->id))
            ->assertOk()
            ->assertSee('name="sizes[XXXL]"', false);
    }

    public function test_unknown_size_keys_are_rejected(): void
    {
        $admin    = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $name     = 'Bad Size ' . uniqid();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name'        => $name,
                'price'       => 999,
                'category_id' => $category->id,
                'has_sizes'   => '1',
                'sizes'       => ['M' => 1, '5XL' => 1],
            ])
            ->assertSessionHasErrors('sizes');

        $this->assertDatabaseMissing('products', ['name' => $name]);
    }

    public function test_sorted_sizes_follow_natural_order_regardless_of_creation_order(): void
    {
        // XXXL created first, XS last — display must still be XS → XXXL.
        $product = $this->sizedProduct(['XXXL' => 1, 'M' => 1, 'XXL' => 1, 'S' => 1, 'XS' => 1]);

        $this->assertSame(['XS', 'S', 'M', 'XXL', 'XXXL'], $product->sorted_sizes->pluck('size')->all());
    }

    public function test_storefront_shows_xxxl_and_xs_after_the_other_sizes(): void
    {
        $product = $this->sizedProduct(['XXXL' => 2, 'M' => 3, 'XXL' => 1, 'XS' => 1]);

        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee('data-size="XXXL"', false)
            ->assertSee('data-size="XS"', false)
            ->assertSeeInOrder(['data-size="XS"', 'data-size="M"', 'data-size="XXL"', 'data-size="XXXL"'], false);
    }

    public function test_mobile_storefront_shows_xxxl(): void
    {
        $product = $this->sizedProduct(['M' => 3, 'XXXL' => 2]);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')
            ->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee('value="XXXL"', false);
    }

    public function test_xxxl_can_be_added_to_the_bag_within_stock(): void
    {
        $user    = User::factory()->create();
        $product = $this->sizedProduct(['XXXL' => 2]);

        $this->actingAs($user)
            ->postJson(route('cart.add'), ['product_id' => $product->id, 'size' => 'XXXL', 'quantity' => 2])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_id' => $product->id, 'size' => 'XXXL', 'quantity' => 2]);

        // A third unit exceeds the XXXL stock.
        $this->actingAs($user)
            ->postJson(route('cart.add'), ['product_id' => $product->id, 'size' => 'XXXL', 'quantity' => 1])
            ->assertStatus(422);

        $this->assertSame(2, (int) CartItem::where('user_id', $user->id)->value('quantity'));
    }
}
