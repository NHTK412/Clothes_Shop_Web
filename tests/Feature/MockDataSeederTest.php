<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Database\Seeders\MockDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MockDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_skips_seeding_when_mock_data_flag_is_disabled(): void
    {
        config(['app.mock_data' => false]);

        $this->seed(MockDataSeeder::class);

        $this->assertSame(0, Product::count());
        $this->assertSame(0, Category::count());
    }

    public function test_seeds_catalog_once_and_prevents_duplicates_when_rerun(): void
    {
        config(['app.mock_data' => true]);

        $this->seed(MockDataSeeder::class);

        $this->assertSame(5, Category::count());
        $this->assertSame(10, Product::count());
        $this->assertGreaterThanOrEqual(30, ProductVariant::count());
        $this->assertSame(2, Voucher::count());

        $initialVariantCount = ProductVariant::count();

        // Re-running while MOCK_DATA=true must not duplicate existing records
        $this->seed(MockDataSeeder::class);

        $this->assertSame(5, Category::count());
        $this->assertSame(10, Product::count());
        $this->assertSame($initialVariantCount, ProductVariant::count());
        $this->assertSame(2, Voucher::count());
    }
}
