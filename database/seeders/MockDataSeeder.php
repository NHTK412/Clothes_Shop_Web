<?php

namespace Database\Seeders;

use App\Models\AttributeType;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MockDataSeeder extends Seeder
{
    /**
     * Seed realistic e-commerce catalog data when MOCK_DATA=true.
     * Idempotent: automatically skips if the database already contains products.
     */
    public function run(): void
    {
        if (! config('app.mock_data', false)) {
            $this->command?->info('MockDataSeeder skipped (MOCK_DATA is disabled).');

            return;
        }

        if (Product::withTrashed()->exists()) {
            $this->command?->info('MockDataSeeder skipped (database already contains products).');

            return;
        }

        DB::transaction(function (): void {
            $categories = $this->seedCategories();
            [$sizes, $colors] = $this->seedAttributes();
            $products = $this->seedProducts($categories, $sizes, $colors);
            $this->seedVouchers();
            $this->seedPromotions($products);
            $this->seedDemoCustomer();
        });

        $this->command?->info('MockDataSeeder completed: 5 categories, 10 products, variants, vouchers, and promotion seeded.');
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $definitions = [
            'Áo khoác & Blazer' => 'https://images.unsplash.com/photo-1617137984095-74e4e5e3613f?auto=format&fit=crop&w=800&q=80',
            'Áo sơ mi' => 'https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=800&q=80',
            'Áo thun & Polo' => 'https://images.unsplash.com/photo-1581655353564-df123a1eb820?auto=format&fit=crop&w=800&q=80',
            'Quần tây & Jeans' => 'https://images.unsplash.com/photo-1602293589930-45aad59ba3ab?auto=format&fit=crop&w=800&q=80',
            'Đầm & Áo len' => 'https://images.unsplash.com/photo-1574201635302-388dd92a4c3f?auto=format&fit=crop&w=800&q=80',
        ];

        $result = [];

        foreach ($definitions as $name => $image) {
            $category = Category::withTrashed()->where('name', $name)->first();

            if (! $category) {
                $category = new Category;
                $category->name = $name;
                $category->image = $image;
                $category->save();
            }

            $result[$name] = $category;
        }

        return $result;
    }

    /**
     * @return array{0: array<string, AttributeValue>, 1: array<string, AttributeValue>}
     */
    private function seedAttributes(): array
    {
        $sizeType = AttributeType::firstOrCreate(
            ['name' => 'size'],
            ['display_name' => 'Kích cỡ']
        );

        $colorType = AttributeType::firstOrCreate(
            ['name' => 'color'],
            ['display_name' => 'Màu sắc']
        );

        $sizes = [];
        foreach (['S', 'M', 'L', 'XL'] as $sizeCode) {
            $sizes[$sizeCode] = AttributeValue::firstOrCreate(
                ['attribute_type_id' => $sizeType->id, 'value' => $sizeCode],
                ['display_value' => $sizeCode, 'meta_data' => null]
            );
        }

        $colorDefinitions = [
            'navy' => ['display' => 'Xanh Navy', 'hex' => '#1B2A4A'],
            'black' => ['display' => 'Đen', 'hex' => '#18181B'],
            'white' => ['display' => 'Trắng', 'hex' => '#F8FAFC'],
            'blue' => ['display' => 'Xanh Denim', 'hex' => '#5B7FA6'],
            'cream' => ['display' => 'Xám Kem', 'hex' => '#D6D3CD'],
        ];

        $colors = [];
        foreach ($colorDefinitions as $key => $meta) {
            $colors[$key] = AttributeValue::firstOrCreate(
                ['attribute_type_id' => $colorType->id, 'value' => $key],
                ['display_value' => $meta['display'], 'meta_data' => ['hex' => $meta['hex']]]
            );
        }

        return [$sizes, $colors];
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array<string, AttributeValue>  $sizes
     * @param  array<string, AttributeValue>  $colors
     * @return array<int, Product>
     */
    private function seedProducts(array $categories, array $sizes, array $colors): array
    {
        $catalog = [
            [
                'sku_prefix' => 'CS-BLZ-01',
                'category' => 'Áo khoác & Blazer',
                'name' => 'Áo Blazer Nam Dáng Slim-Fit Xanh Navy',
                'description' => 'Thiết kế vest blazer xanh navy cắt may sắc nét, phom dáng slim-fit tôn dáng lịch lãm. Phù hợp diện đi làm công sở hoặc phối cùng áo sơ mi trắng trong các dịp trang trọng.',
                'price' => 1650000,
                'discount_price' => 150000,
                'color' => 'navy',
                'sizes' => ['M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1617137984095-74e4e5e3613f?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-BLZ-02',
                'category' => 'Áo khoác & Blazer',
                'name' => 'Áo Khoác Blazer Đen Ve Nhọn Cao Cấp',
                'description' => 'Áo khoác blazer tông đen tối giản với đường may tinh xảo và chất vải đứng phom sang trọng. Dễ dàng kết hợp cùng sơ mi đồng màu cho phong cách hiện đại, mạnh mẽ.',
                'price' => 1850000,
                'discount_price' => 200000,
                'color' => 'black',
                'sizes' => ['M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1617127365659-c47fa864d8bc?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-SHT-01',
                'category' => 'Áo sơ mi',
                'name' => 'Áo Sơ Mi Oxford Trắng Cổ Đức Minimalist',
                'description' => 'Áo sơ mi trắng cổ đức kinh điển làm từ cotton thoáng mát, bề mặt vải mịn và ít nhăn. Lựa chọn hoàn hảo cho tủ đồ tối giản hằng ngày từ công sở đến dạo phố.',
                'price' => 650000,
                'discount_price' => 50000,
                'color' => 'white',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-SHT-02',
                'category' => 'Áo sơ mi',
                'name' => 'Áo Sơ Mi Trắng Tay Dài Phom Chuẩn Công Sở',
                'description' => 'Mẫu sơ mi trắng dài tay phom dáng gọn gàng, phần cổ và măng sét cứng cáp tạo vẻ chỉn chu. Dễ phối cùng quần tây đen hoặc blazer cho phong cách thanh lịch.',
                'price' => 720000,
                'discount_price' => 0,
                'color' => 'white',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1621072156002-e2fccdc0b176?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-TEE-01',
                'category' => 'Áo thun & Polo',
                'name' => 'Áo Thun Cổ Tròn Cotton Trắng Basic',
                'description' => 'Áo thun trắng cổ tròn dáng suông vừa vặn với chất liệu cotton 100% mềm mại và thấm hút tốt. Món đồ thiết yếu dễ mặc đơn lẻ hoặc layering bên trong áo khoác.',
                'price' => 350000,
                'discount_price' => 0,
                'color' => 'white',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1581655353564-df123a1eb820?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-PLO-01',
                'category' => 'Áo thun & Polo',
                'name' => 'Áo Polo Nam Đen Dệt Pique Tối Giản',
                'description' => 'Áo polo nam màu đen cổ bẻ gọn gàng, chất vải pique co giãn nhẹ mang lại cảm giác thoải mái suốt ngày dài. Phù hợp cho phong cách smart-casual năng động.',
                'price' => 490000,
                'discount_price' => 40000,
                'color' => 'black',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1625910513399-c9fcba54338c?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-JNS-01',
                'category' => 'Quần tây & Jeans',
                'name' => 'Quần Jeans Denim Xanh Nhạt Wash Cổ Điển',
                'description' => 'Quần jeans xanh nhạt xử lý wash tự nhiên trên nền vải denim dày dặn, bền màu. Dáng ống đứng thoải mái, dễ kết hợp với áo thun trắng hoặc áo sơ mi.',
                'price' => 790000,
                'discount_price' => 90000,
                'color' => 'blue',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1602293589930-45aad59ba3ab?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-JNS-02',
                'category' => 'Quần tây & Jeans',
                'name' => 'Quần Jeans Đen Slim-Straight Tối Giản',
                'description' => 'Quần jeans đen tuyền cắt may theo phom slim-straight hiện đại giúp tôn chiều dài đôi chân. Gam màu trung tính dễ ứng dụng trong cả môi trường công sở lẫn đi chơi.',
                'price' => 750000,
                'discount_price' => 0,
                'color' => 'black',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => 'https://images.unsplash.com/photo-1718252540617-6ecda2b56b57?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-DRS-01',
                'category' => 'Đầm & Áo len',
                'name' => 'Đầm Midi Đen Tay Dài Dáng Ôm Thanh Lịch',
                'description' => 'Đầm dài tay màu đen thiết kế tối giản với đường cắt ôm nhẹ tôn dáng tự nhiên. Chất liệu co giãn êm ái, phù hợp cho tiệc tối, sự kiện hoặc đi làm.',
                'price' => 1290000,
                'discount_price' => 100000,
                'color' => 'black',
                'sizes' => ['S', 'M', 'L'],
                'image' => 'https://images.unsplash.com/photo-1759229874810-26aa9a3dda92?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'sku_prefix' => 'CS-KNT-01',
                'category' => 'Đầm & Áo len',
                'name' => 'Áo Len Cổ Lọ Dệt Gân Màu Xám Kem',
                'description' => 'Áo len dệt kim sợi to giữ ấm tốt với tông màu xám kem nhã nhặn đậm chất tối giản. Thiết kế cổ lọ và tay áo rộng nhẹ mang lại sự ấm áp và thời trang.',
                'price' => 890000,
                'discount_price' => 0,
                'color' => 'cream',
                'sizes' => ['S', 'M', 'L'],
                'image' => 'https://images.unsplash.com/photo-1574201635302-388dd92a4c3f?auto=format&fit=crop&w=800&q=80',
            ],
        ];

        $seededProducts = [];

        foreach ($catalog as $index => $item) {
            $product = Product::create([
                'name' => $item['name'],
                'description' => $item['description'],
                'price' => $item['price'],
                'discount_price' => $item['discount_price'] > 0 ? $item['discount_price'] : null,
                'image' => $item['image'],
            ]);

            $product->categories()->syncWithoutDetaching([$categories[$item['category']]->id]);

            foreach ($item['sizes'] as $sizeIndex => $sizeCode) {
                $sku = sprintf('%s-%s-%s', $item['sku_prefix'], strtoupper($item['color']), $sizeCode);

                $variant = ProductVariant::firstOrCreate(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'price' => $item['price'],
                        'discount_price' => $item['discount_price'] > 0 ? $item['discount_price'] : null,
                        'stock' => 25 + (($index + $sizeIndex) % 4) * 10,
                        'image' => $item['image'],
                    ]
                );

                $variant->attributeValues()->syncWithoutDetaching([
                    $sizes[$sizeCode]->id,
                    $colors[$item['color']]->id,
                ]);
            }

            $seededProducts[] = $product;
        }

        return $seededProducts;
    }

    private function seedVouchers(): void
    {
        Voucher::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'description' => 'Giảm 10% tối đa 200.000đ cho đơn hàng đầu tiên',
                'discount_amount' => 10,
                'max_discount_amount' => 200000,
                'discount_type' => 'ORDER',
                'is_active' => true,
                'usage_limit' => 200,
                'expiry_date' => now()->addMonths(6)->toDateString(),
            ]
        );

        Voucher::firstOrCreate(
            ['code' => 'FREESHIP35'],
            [
                'description' => 'Miễn phí vận chuyển tối đa 35.000đ',
                'discount_amount' => 100,
                'max_discount_amount' => 35000,
                'discount_type' => 'SHIPPING',
                'is_active' => true,
                'usage_limit' => 500,
                'expiry_date' => now()->addMonths(6)->toDateString(),
            ]
        );
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function seedPromotions(array $products): void
    {
        $promotion = Promotion::firstOrCreate(
            ['name' => 'Bộ Sưu Tập Mùa Mới'],
            [
                'description' => 'Ưu đãi đặc biệt 10% cho các thiết kế tiêu biểu mùa mới',
                'discount_amount' => 10,
                'discount_type' => 'percentage',
                'start_date' => now()->subDay(),
                'end_date' => now()->addMonths(2),
                'is_active' => true,
            ]
        );

        $featuredIds = array_map(
            static fn (Product $product): int => $product->id,
            array_slice($products, 0, 3)
        );

        $promotion->products()->syncWithoutDetaching($featuredIds);
    }

    private function seedDemoCustomer(): void
    {
        User::firstOrCreate(
            ['email' => 'customer@clothesshop.local'],
            [
                'name' => 'Nguyễn Minh Anh',
                'phone' => '0901234567',
                'password' => Hash::make('Customer@123456'),
            ]
        );
    }
}
