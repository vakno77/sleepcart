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
            ['code' => 'si', 'name' => 'Slovenija', 'locale' => 'sl', 'currency' => 'EUR', 'vat_rate' => 2200],
            ['code' => 'de', 'name' => 'Deutschland', 'locale' => 'de', 'currency' => 'EUR', 'vat_rate' => 1900],
            ['code' => 'hr', 'name' => 'Hrvatska', 'locale' => 'hr', 'currency' => 'EUR', 'vat_rate' => 2500],
            ['code' => 'en', 'name' => 'International', 'locale' => 'en', 'currency' => 'EUR', 'vat_rate' => 2200],
            ['code' => 'ch', 'name' => 'Schweiz', 'locale' => 'de', 'currency' => 'CHF', 'vat_rate' => 810],
        ];

        foreach ($markets as $market) {
            Market::updateOrCreate(['code' => $market['code']], [...$market, 'is_active' => true]);
        }
    }

    /**
     * @param  array{code: string, slug: string, name: array<string, string>, description: array<string, string>, firmness: list<Firmness|null>, prices: array<string, int>}  $productData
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
     * @return list<array{slug: string, name: array<string, string>, products: list<array<string, mixed>>}>
     */
    private function catalog(): array
    {
        $mattressFirmness = [Firmness::Medium, Firmness::Firm];

        return [
            [
                'slug' => 'mattresses',
                'name' => ['sl' => 'Vzmetnice', 'en' => 'Mattresses', 'de' => 'Matratzen', 'hr' => 'Madraci'],
                'products' => [
                    [
                        'code' => 'CLOUD',
                        'slug' => 'cloud-comfort-pocket-spring-mattress',
                        'name' => ['sl' => 'Vzmetnica Cloud Comfort z žepkastimi vzmetmi', 'en' => 'Cloud Comfort Pocket Spring Mattress', 'de' => 'Cloud Comfort Taschenfederkernmatratze', 'hr' => 'Madrac Cloud Comfort s džepičastim oprugama'],
                        'description' => [
                            'sl' => '7-conska vzmetnica z 1000 žepkastimi vzmetmi za oporo hrbtenici in dobro zračenje. Snemljiva prevleka, pralna na 60 °C.',
                            'en' => '7-zone mattress with 1,000 pocket springs for spinal support and airflow. Removable cover, washable at 60 °C.',
                            'de' => '7-Zonen-Matratze mit 1.000 Taschenfedern für optimale Stützung und Belüftung. Abnehmbarer Bezug, waschbar bei 60 °C.',
                            'hr' => 'Madrac sa 7 zona i 1000 džepičastih opruga za potporu kralježnici i prozračnost. Skidljiva navlaka, perivo na 60 °C.',
                        ],
                        'firmness' => $mattressFirmness,
                        'prices' => ['90x200' => 44900, '140x200' => 64900, '160x200' => 74900, '180x200' => 84900],
                    ],
                    [
                        'code' => 'MEMORY',
                        'slug' => 'memory-rest-foam-mattress',
                        'name' => ['sl' => 'Vzmetnica Memory Rest iz spominske pene', 'en' => 'Memory Rest Foam Mattress', 'de' => 'Memory Rest Viscoschaummatratze', 'hr' => 'Madrac Memory Rest od memorijske pjene'],
                        'description' => [
                            'sl' => 'Spominska pena se prilagodi obliki telesa in razbremeni ramena ter boke. Primerna za spanje na boku.',
                            'en' => 'Memory foam adapts to your body and relieves pressure on shoulders and hips. Ideal for side sleepers.',
                            'de' => 'Viscoschaum passt sich dem Körper an und entlastet Schultern und Hüften. Ideal für Seitenschläfer.',
                            'hr' => 'Memorijska pjena prilagođava se tijelu i rasterećuje ramena i bokove. Idealno za spavanje na boku.',
                        ],
                        'firmness' => $mattressFirmness,
                        'prices' => ['90x200' => 39900, '140x200' => 57900, '160x200' => 67900, '180x200' => 76900],
                    ],
                    [
                        'code' => 'LATEX',
                        'slug' => 'natural-latex-mattress',
                        'name' => ['sl' => 'Vzmetnica iz naravnega lateksa', 'en' => 'Natural Latex Mattress', 'de' => 'Naturlatexmatratze', 'hr' => 'Madrac od prirodnog lateksa'],
                        'description' => [
                            'sl' => 'Prožen naravni lateks s prevleko iz organskega bombaža. Antialergijska in odporna proti pršicam.',
                            'en' => 'Springy natural latex with an organic cotton cover. Hypoallergenic and dust-mite resistant.',
                            'de' => 'Elastischer Naturlatex mit Bezug aus Bio-Baumwolle. Allergikerfreundlich und milbenresistent.',
                            'hr' => 'Elastični prirodni lateks s navlakom od organskog pamuka. Hipoalergenski i otporan na grinje.',
                        ],
                        'firmness' => [Firmness::Soft, Firmness::Medium],
                        'prices' => ['90x200' => 52900, '140x200' => 75900, '160x200' => 85900],
                    ],
                ],
            ],
            [
                'slug' => 'pillows',
                'name' => ['sl' => 'Vzglavniki', 'en' => 'Pillows', 'de' => 'Kopfkissen', 'hr' => 'Jastuci'],
                'products' => [
                    [
                        'code' => 'MEMPIL',
                        'slug' => 'ergonomic-memory-foam-pillow',
                        'name' => ['sl' => 'Ergonomski vzglavnik iz spominske pene', 'en' => 'Ergonomic Memory Foam Pillow', 'de' => 'Ergonomisches Nackenstützkissen', 'hr' => 'Ergonomski jastuk od memorijske pjene'],
                        'description' => [
                            'sl' => 'Anatomska oblika podpre vrat in ohrani hrbtenico v ravni liniji.',
                            'en' => 'Contoured shape supports your neck and keeps your spine aligned.',
                            'de' => 'Die anatomische Form stützt den Nacken und hält die Wirbelsäule gerade.',
                            'hr' => 'Anatomski oblik podupire vrat i drži kralježnicu u ravnoj liniji.',
                        ],
                        'firmness' => [Firmness::Medium, Firmness::Firm],
                        'prices' => ['40x60' => 5990, '50x70' => 6990],
                    ],
                    [
                        'code' => 'DOWN',
                        'slug' => 'duck-down-pillow',
                        'name' => ['sl' => 'Puhasti vzglavnik', 'en' => 'Duck Down Pillow', 'de' => 'Daunenkissen', 'hr' => 'Pernati jastuk'],
                        'description' => [
                            'sl' => '90 % račjega puha in 10 % perja, prevleka iz bombažnega batista.',
                            'en' => '90% duck down and 10% feathers in a cotton batiste cover.',
                            'de' => '90 % Entendaunen und 10 % Federn, Bezug aus Baumwollbatist.',
                            'hr' => '90 % pačjeg paperja i 10 % perja, navlaka od pamučnog batista.',
                        ],
                        'firmness' => [Firmness::Soft, Firmness::Medium],
                        'prices' => ['50x70' => 8990, '40x80' => 9990],
                    ],
                    [
                        'code' => 'COOL',
                        'slug' => 'cooling-gel-pillow',
                        'name' => ['sl' => 'Hladilni vzglavnik z gelom', 'en' => 'Cooling Gel Pillow', 'de' => 'Kühlendes Gelkissen', 'hr' => 'Rashladni jastuk s gelom'],
                        'description' => [
                            'sl' => 'Gelna plast odvaja toploto, za tiste, ki ponoči radi pregorijo.',
                            'en' => 'A gel layer draws heat away, for people who sleep hot.',
                            'de' => 'Eine Gelschicht leitet Wärme ab, ideal für Menschen, die nachts schnell schwitzen.',
                            'hr' => 'Sloj gela odvodi toplinu, za one kojima je noću prevruće.',
                        ],
                        'firmness' => [Firmness::Medium],
                        'prices' => ['40x60' => 4990],
                    ],
                ],
            ],
            [
                'slug' => 'duvets',
                'name' => ['sl' => 'Odeje', 'en' => 'Duvets', 'de' => 'Bettdecken', 'hr' => 'Pokrivači'],
                'products' => [
                    [
                        'code' => 'ALLSEASON',
                        'slug' => 'all-season-duvet',
                        'name' => ['sl' => 'Celoletna odeja', 'en' => 'All-Season Duvet', 'de' => 'Ganzjahresdecke', 'hr' => 'Cjelogodišnji pokrivač'],
                        'description' => [
                            'sl' => 'Dve odeji, ki ju povežete z gumbi: lahka za poletje, skupaj za zimo.',
                            'en' => 'Two duvets that button together: light for summer, both for winter.',
                            'de' => 'Zwei Decken zum Zusammenknöpfen: leicht für den Sommer, beide zusammen für den Winter.',
                            'hr' => 'Dva pokrivača koja se spajaju gumbima: lagani za ljeto, oba zajedno za zimu.',
                        ],
                        'firmness' => [null],
                        'prices' => ['140x200' => 12990, '200x200' => 17990],
                    ],
                    [
                        'code' => 'SUMMER',
                        'slug' => 'light-summer-duvet',
                        'name' => ['sl' => 'Lahka poletna odeja', 'en' => 'Light Summer Duvet', 'de' => 'Leichte Sommerdecke', 'hr' => 'Lagani ljetni pokrivač'],
                        'description' => [
                            'sl' => 'Tanka odeja iz lyocella, ki uravnava vlago in je prijetna na koži.',
                            'en' => 'A thin lyocell duvet that wicks moisture and feels cool on the skin.',
                            'de' => 'Dünne Lyocell-Decke, die Feuchtigkeit reguliert und sich kühl anfühlt.',
                            'hr' => 'Tanki pokrivač od lyocella koji regulira vlagu i ugodan je na koži.',
                        ],
                        'firmness' => [null],
                        'prices' => ['140x200' => 7990, '200x200' => 10990],
                    ],
                ],
            ],
            [
                'slug' => 'toppers',
                'name' => ['sl' => 'Nadvložki', 'en' => 'Mattress Toppers', 'de' => 'Topper', 'hr' => 'Nadmadraci'],
                'products' => [
                    [
                        'code' => 'TOPPER',
                        'slug' => 'memory-foam-topper-5cm',
                        'name' => ['sl' => 'Nadvložek iz spominske pene 5 cm', 'en' => 'Memory Foam Topper 5 cm', 'de' => 'Viscoschaum-Topper 5 cm', 'hr' => 'Nadmadrac od memorijske pjene 5 cm'],
                        'description' => [
                            'sl' => 'Osveži staro vzmetnico ali zmehča pretrdo. Z elastiko na vogalih, da ne drsi.',
                            'en' => 'Refreshes an old mattress or softens one that is too firm. Corner straps keep it in place.',
                            'de' => 'Frischt eine alte Matratze auf oder macht eine zu harte weicher. Eckgummis verhindern das Verrutschen.',
                            'hr' => 'Osvježava stari madrac ili omekšava pretvrdi. Elastične trake na kutovima sprječavaju klizanje.',
                        ],
                        'firmness' => [Firmness::Soft],
                        'prices' => ['90x200' => 14990, '140x200' => 19990, '160x200' => 22990],
                    ],
                ],
            ],
            [
                'slug' => 'bed-linen',
                'name' => ['sl' => 'Posteljnina', 'en' => 'Bed Linen', 'de' => 'Bettwäsche', 'hr' => 'Posteljina'],
                'products' => [
                    [
                        'code' => 'SATEEN',
                        'slug' => 'cotton-sateen-bed-linen-set',
                        'name' => ['sl' => 'Bombažna satenska posteljnina', 'en' => 'Cotton Sateen Bed Linen Set', 'de' => 'Baumwollsatin-Bettwäsche-Set', 'hr' => 'Set pamučne satenske posteljine'],
                        'description' => [
                            'sl' => 'Prevleka za odejo in vzglavnik iz 100 % bombažnega satena, mehka in sijoča.',
                            'en' => 'Duvet and pillow covers in 100% cotton sateen, soft with a subtle sheen.',
                            'de' => 'Bettbezug und Kissenbezug aus 100 % Baumwollsatin, weich mit dezentem Glanz.',
                            'hr' => 'Navlaka za pokrivač i jastuk od 100 % pamučnog satena, mekana i sjajna.',
                        ],
                        'firmness' => [null],
                        'prices' => ['140x200' => 6990, '200x200' => 8990],
                    ],
                ],
            ],
        ];
    }
}
