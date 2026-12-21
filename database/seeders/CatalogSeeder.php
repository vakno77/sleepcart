<?php

namespace Database\Seeders;

use App\Firmness;
use App\Models\Category;
use App\Models\Market;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

/**
 * Seeds markets and a realistic sleep-products catalog. Safe to run repeatedly: rows are matched by code, slug and SKU.
 */
class CatalogSeeder extends Seeder
{
    /**
     * Swiss prices are fixed per market (not live-converted): EUR price x this factor, rounded to .90.
     */
    private const CHF_FACTOR = 0.95;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedMarkets();

        foreach ($this->catalog() as $position => $categoryData) {
            $category = Category::updateOrCreate(
                ['slug' => $categoryData['slug']],
                ['name' => $categoryData['name'], 'position' => $position],
            );

            foreach ($categoryData['products'] as $productData) {
                $this->seedProduct($category, $productData);
            }
        }
    }

    private function seedMarkets(): void
    {
        $markets = [
            ['code' => 'si', 'name' => 'Slovenia', 'currency' => 'EUR', 'vat_rate' => 2200],
            ['code' => 'de', 'name' => 'Germany', 'currency' => 'EUR', 'vat_rate' => 1900],
            ['code' => 'hr', 'name' => 'Croatia', 'currency' => 'EUR', 'vat_rate' => 2500],
            ['code' => 'ch', 'name' => 'Switzerland', 'currency' => 'CHF', 'vat_rate' => 810],
        ];

        foreach ($markets as $market) {
            Market::updateOrCreate(['code' => $market['code']], [...$market, 'is_active' => true]);
        }
    }

    /**
     * @param  array{code: string, slug: string, name: string, description: string, firmness: list<Firmness|null>, prices: array<string, int>}  $productData
     */
    private function seedProduct(Category $category, array $productData): void
    {
        $product = Product::updateOrCreate(
            ['slug' => $productData['slug']],
            [
                'category_id' => $category->id,
                'name' => $productData['name'],
                'description' => $productData['description'],
                'is_active' => true,
            ],
        );

        foreach ($productData['prices'] as $size => $euroCents) {
            foreach ($productData['firmness'] as $firmness) {
                $sku = implode('-', array_filter([
                    'SC',
                    $productData['code'],
                    $size,
                    $firmness ? strtoupper($firmness->value[0]) : null,
                ]));

                $variant = ProductVariant::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'size' => $size,
                        'firmness' => $firmness,
                        'stock' => $this->stockFor($sku),
                        'is_active' => true,
                    ],
                );

                $variant->prices()->updateOrCreate(['currency' => 'EUR'], ['amount' => $euroCents]);
                $variant->prices()->updateOrCreate(['currency' => 'CHF'], ['amount' => $this->toSwissFrancs($euroCents)]);
            }
        }
    }

    /**
     * Deterministic stock between 1 and 40, with one sold-out and one nearly sold-out variant to demo those states.
     */
    private function stockFor(string $sku): int
    {
        return match ($sku) {
            'SC-LATEX-160x200-S' => 0,
            'SC-MEMPIL-50x70-M' => 2,
            default => crc32($sku) % 40 + 1,
        };
    }

    /**
     * 449,00 EUR -> 426,55 -> 426,90 CHF: round up to a whole franc, then end the price in .90.
     */
    private function toSwissFrancs(int $euroCents): int
    {
        return (int) ceil($euroCents * self::CHF_FACTOR / 100) * 100 - 10;
    }

    /**
     * Prices are gross EUR cents keyed by size.
     *
     * @return list<array{slug: string, name: string, products: list<array<string, mixed>>}>
     */
    private function catalog(): array
    {
        $mattressFirmness = [Firmness::Medium, Firmness::Firm];

        return [
            [
                'slug' => 'mattresses',
                'name' => 'Mattresses',
                'products' => [
                    [
                        'code' => 'CLOUD',
                        'slug' => 'cloud-comfort-pocket-spring-mattress',
                        'name' => 'Cloud Comfort Pocket Spring Mattress',
                        'description' => '7-zone mattress with 1,000 pocket springs for spinal support and airflow. Removable cover, washable at 60 °C.',
                        'firmness' => $mattressFirmness,
                        'prices' => ['90x200' => 44900, '140x200' => 64900, '160x200' => 74900, '180x200' => 84900],
                    ],
                    [
                        'code' => 'MEMORY',
                        'slug' => 'memory-rest-foam-mattress',
                        'name' => 'Memory Rest Foam Mattress',
                        'description' => 'Memory foam adapts to your body and relieves pressure on shoulders and hips. Ideal for side sleepers.',
                        'firmness' => $mattressFirmness,
                        'prices' => ['90x200' => 39900, '140x200' => 57900, '160x200' => 67900, '180x200' => 76900],
                    ],
                    [
                        'code' => 'LATEX',
                        'slug' => 'natural-latex-mattress',
                        'name' => 'Natural Latex Mattress',
                        'description' => 'Springy natural latex with an organic cotton cover. Hypoallergenic and dust-mite resistant.',
                        'firmness' => [Firmness::Soft, Firmness::Medium],
                        'prices' => ['90x200' => 52900, '140x200' => 75900, '160x200' => 85900],
                    ],
                ],
            ],
            [
                'slug' => 'pillows',
                'name' => 'Pillows',
                'products' => [
                    [
                        'code' => 'MEMPIL',
                        'slug' => 'ergonomic-memory-foam-pillow',
                        'name' => 'Ergonomic Memory Foam Pillow',
                        'description' => 'Contoured shape supports your neck and keeps your spine aligned.',
                        'firmness' => [Firmness::Medium, Firmness::Firm],
                        'prices' => ['40x60' => 5990, '50x70' => 6990],
                    ],
                    [
                        'code' => 'DOWN',
                        'slug' => 'duck-down-pillow',
                        'name' => 'Duck Down Pillow',
                        'description' => '90% duck down and 10% feathers in a cotton batiste cover.',
                        'firmness' => [Firmness::Soft, Firmness::Medium],
                        'prices' => ['50x70' => 8990, '40x80' => 9990],
                    ],
                    [
                        'code' => 'COOL',
                        'slug' => 'cooling-gel-pillow',
                        'name' => 'Cooling Gel Pillow',
                        'description' => 'A gel layer draws heat away, for people who sleep hot.',
                        'firmness' => [Firmness::Medium],
                        'prices' => ['40x60' => 4990],
                    ],
                ],
            ],
            [
                'slug' => 'duvets',
                'name' => 'Duvets',
                'products' => [
                    [
                        'code' => 'ALLSEASON',
                        'slug' => 'all-season-duvet',
                        'name' => 'All-Season Duvet',
                        'description' => 'Two duvets that button together: light for summer, both for winter.',
                        'firmness' => [null],
                        'prices' => ['140x200' => 12990, '200x200' => 17990],
                    ],
                    [
                        'code' => 'SUMMER',
                        'slug' => 'light-summer-duvet',
                        'name' => 'Light Summer Duvet',
                        'description' => 'A thin lyocell duvet that wicks moisture and feels cool on the skin.',
                        'firmness' => [null],
                        'prices' => ['140x200' => 7990, '200x200' => 10990],
                    ],
                ],
            ],
            [
                'slug' => 'toppers',
                'name' => 'Mattress Toppers',
                'products' => [
                    [
                        'code' => 'TOPPER',
                        'slug' => 'memory-foam-topper-5cm',
                        'name' => 'Memory Foam Topper 5 cm',
                        'description' => 'Refreshes an old mattress or softens one that is too firm. Corner straps keep it in place.',
                        'firmness' => [Firmness::Soft],
                        'prices' => ['90x200' => 14990, '140x200' => 19990, '160x200' => 22990],
                    ],
                ],
            ],
            [
                'slug' => 'bed-linen',
                'name' => 'Bed Linen',
                'products' => [
                    [
                        'code' => 'SATEEN',
                        'slug' => 'cotton-sateen-bed-linen-set',
                        'name' => 'Cotton Sateen Bed Linen Set',
                        'description' => 'Duvet and pillow covers in 100% cotton sateen, soft with a subtle sheen.',
                        'firmness' => [null],
                        'prices' => ['140x200' => 6990, '200x200' => 8990],
                    ],
                ],
            ],
        ];
    }
}
