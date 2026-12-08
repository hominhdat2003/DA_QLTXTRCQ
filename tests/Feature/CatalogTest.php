<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_shows_active_products_without_inventory_information(): void
    {
        Product::create([
            'sku' => 'CAT-001',
            'name' => 'Rau cải mẫu',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'description' => 'Sản phẩm dùng để kiểm tra danh mục.',
            'is_active' => true,
        ]);
        Product::create([
            'sku' => 'CAT-002',
            'name' => 'Sản phẩm đã ngừng',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertRedirect(route('catalog.index'));
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Rau cải mẫu')
            ->assertSee('Danh mục sản phẩm')
            ->assertSee('produce-art', false)
            ->assertSee('Rau cải mẫu', false)
            ->assertDontSee('Sản phẩm đã ngừng')
            ->assertDontSee('Số lượng tồn')
            ->assertDontSee('Thêm vào giỏ hàng')
            ->assertDontSee('Đặt mua');
    }

    public function test_catalog_can_search_filter_and_open_product_traceability(): void
    {
        $product = Product::create([
            'sku' => 'CAT-003',
            'name' => 'Cà chua bi công khai',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'description' => 'Mô tả công khai.',
            'is_active' => true,
        ]);
        Product::create([
            'sku' => 'CAT-004',
            'name' => 'Dâu tây mẫu',
            'category' => 'Trái cây',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['q' => 'Cà chua', 'category' => 'Rau củ']))
            ->assertOk()
            ->assertSee('Cà chua bi công khai')
            ->assertDontSee('Dâu tây mẫu');

        $this->get(route('catalog.show', $product->sku))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Xem thông tin truy xuất')
            ->assertSee('produce-art-tomato', false)
            ->assertSee(route('traceability.show', ['code' => $product->sku]), false)
            ->assertDontSee('remaining_quantity')
            ->assertDontSee('stock');
    }

    public function test_catalog_uses_product_specific_illustrations_for_onions_and_potatoes(): void
    {
        Product::create([
            'sku' => 'CAT-ONION',
            'name' => 'Hành tây',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);
        Product::create([
            'sku' => 'CAT-POTATO',
            'name' => 'Khoai tây',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('produce-art-onion', false)
            ->assertSee('produce-art-potato', false);
    }

    public function test_catalog_does_not_expose_inactive_product_detail(): void
    {
        $product = Product::create([
            'sku' => 'CAT-005',
            'name' => 'Sản phẩm riêng tư',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => false,
        ]);

        $this->get(route('catalog.show', $product->sku))->assertNotFound();
    }

    public function test_catalog_uses_uploaded_product_photo_instead_of_illustration(): void
    {
        $product = Product::create([
            'sku' => 'CAT-PHOTO',
            'name' => 'Cà chua ảnh thật',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'image_path' => 'products/tomato.webp',
            'is_active' => true,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(asset('storage/products/tomato.webp'), false)
            ->assertDontSee('produce-art-tomato', false);

        $this->get(route('catalog.show', $product->sku))
            ->assertOk()
            ->assertSee(asset('storage/products/tomato.webp'), false)
            ->assertDontSee('produce-art-tomato', false);
    }

    public function test_staff_can_upload_a_product_photo(): void
    {
        Storage::fake('public');
        ProductCategory::create(['name' => 'Rau củ']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('san-pham.store'), [
                'sku' => 'CAT-UPLOAD',
                'name' => 'Cà chua tải ảnh',
                'category' => 'Rau củ',
                'unit' => 'kg',
                'sale_price' => 10000,
                'image' => UploadedFile::fake()->createWithContent(
                    'tomato.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf5sAAAAASUVORK5CYII='),
                ),
            ])
            ->assertRedirect(route('san-pham.index'));

        $product = Product::where('sku', 'CAT-UPLOAD')->firstOrFail();
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }
}
