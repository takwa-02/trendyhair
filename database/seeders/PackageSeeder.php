<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageTranslation;
use App\Models\PackageProduct;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PackageSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            // Get some products for packages
            $products = Product::where('is_active', 1)
                ->inRandomOrder()
                ->limit(30)
                ->get();

            if ($products->isEmpty()) {
                throw new \Exception('Please run ProductSeeder first!');
            }

            $packages = [
                // Hair Care Package
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Complete Hair Care Kit',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة العناية الكاملة بالشعر',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%L\'Oréal Elvive Shampoo%')?->id ?? $products->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Pantene Repair & Protect Conditioner%')?->id ?? $products->skip(1)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Moroccanoil Treatment%')?->id ?? $products->skip(2)->first()->id,
                        ],
                    ],
                ],

                // Skin Care Package
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Daily Skin Care Routine',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'روتين العناية اليومية بالبشرة',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Neutrogena Hydro Boost Moisturizer%')?->id ?? $products->skip(3)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%The Ordinary Niacinamide Serum%')?->id ?? $products->skip(4)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%CeraVe Hydrating Cleanser%')?->id ?? $products->skip(5)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%La Roche-Posay Anthelios Sunscreen%')?->id ?? $products->skip(6)->first()->id,
                        ],
                    ],
                ],

                // Makeup Starter Kit
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Makeup Essentials Kit',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة أساسيات المكياج',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Maybelline Fit Me Foundation%')?->id ?? $products->skip(7)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%MAC Matte Lipstick - Ruby Woo%')?->id ?? $products->skip(8)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%L\'Oréal Voluminous Mascara%')?->id ?? $products->skip(9)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%e.l.f. 16HR Camo Concealer%')?->id ?? $products->skip(10)->first()->id,
                        ],
                    ],
                ],

                // Luxury Beauty Set
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Luxury Beauty Collection',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة الجمال الفاخرة',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Chanel Coco Mademoiselle EDP%')?->id ?? $products->skip(11)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Kérastase Resistance Mask%')?->id ?? $products->skip(12)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%La Roche-Posay Anthelios Sunscreen%')?->id ?? $products->skip(6)->first()->id,
                        ],
                    ],
                ],

                // Body Care Package
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Complete Body Care Set',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة العناية الكاملة بالجسم',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Olay Ultra Moisture Body Lotion%')?->id ?? $products->skip(13)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%The Body Shop Strawberry Shower Gel%')?->id ?? $products->skip(14)->first()->id,
                        ],
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Lush Cup O\' Coffee Face Mask%')?->id ?? $products->skip(15)->first()->id,
                        ],
                    ],
                ],

                // Nail Care Combo
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Nail Care Combo Pack',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة العناية بالأظافر',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Revlon ColorStay Gel Envy Nail Polish%')?->id ?? $products->skip(16)->first()->id,
                        ],
                        [
                            'product_id' => $products->where('category.translations.0.name', 'Nail Care')->first()?->id ?? $products->skip(17)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(18)->first()->id,
                        ],
                    ],
                ],

                // Travel Beauty Kit
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Travel Beauty Essentials',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أساسيات الجمال للسفر',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->skip(19)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(20)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(21)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(22)->first()->id,
                        ],
                    ],
                ],

                // Anti-Aging Bundle
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Anti-Aging Power Bundle',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة مكافحة الشيخوخة',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->skip(23)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(24)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(25)->first()->id,
                        ],
                    ],
                ],

                // Organic Beauty Set
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Organic Beauty Collection',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مجموعة الجمال العضوية',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->skip(26)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(27)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(28)->first()->id,
                        ],
                    ],
                ],

                // Gift Beauty Box
                [
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Premium Gift Beauty Box',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صندوق الجمال الهدية المميز',
                        ]
                    ],
                    'products' => [
                        [
                            'product_id' => $products->firstWhere('translations.0.name', 'like', '%Dior J\'adore Eau de Parfum%')?->id ?? $products->skip(29)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(1)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(3)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(5)->first()->id,
                        ],
                        [
                            'product_id' => $products->skip(7)->first()->id,
                        ],
                    ],
                ],
            ];

            foreach ($packages as $packageData) {
                // Extract translations and products
                $translations = $packageData['translations'];
                $packageProducts = $packageData['products'];
                unset($packageData['translations'], $packageData['products']);

                // Create or update main package
                $package = Package::create($packageData);

                // Create or update package translations
                foreach ($translations as $translationData) {
                    PackageTranslation::create([
                        'package_id' => $package->id,
                        'language' => $translationData['language'],
                        'name' => $translationData['name'],
                    ]);
                }

                // Add products to package
                foreach ($packageProducts as $packageProductData) {
                    PackageProduct::create([
                        'package_id' => $package->id,
                        'product_id' => $packageProductData['product_id'],
                    ]);
                }
            }

            // Create some random packages
            $this->createRandomPackages($products);
        });
    }

    private function createRandomPackages($products, $count = 15)
    {
        $packageNamesEN = [
            'Summer Beauty Essentials',
            'Winter Skincare Bundle',
            'Hair Repair Combo',
            'Makeup Lover\'s Dream',
            'Fragrance Discovery Set',
            'Natural Beauty Collection',
            'Professional Styling Kit',
            'Spa Day at Home',
            'Acne Care Solution',
            'Brightening Treatment Set',
            'Anti-Frizz Hair Package',
            'Luxury Bath Collection',
            'Travel Mini Set',
            'Sensitive Skin Care',
            'Oil Control Combo',
        ];

        $packageNamesAR = [
            'أساسيات الجمال الصيفي',
            'مجموعة العناية بالبشرة الشتوية',
            'كومبو إصلاح الشعر',
            'حلم عشاق المكياج',
            'مجموعة اكتشاف العطور',
            'مجموعة الجمال الطبيعي',
            'عدة التصفيف الاحترافية',
            'يوم سبا في المنزل',
            'حل العناية بحب الشباب',
            'مجموعة علاج التفتيح',
            'مجموعة الشعر المضادة للتجعيد',
            'مجموعة الاستحمام الفاخرة',
            'مجموعة السفر المصغرة',
            'العناية بالبشرة الحساسة',
            'كومبو التحكم في الزيوت',
        ];

        for ($i = 0; $i < $count; $i++) {
            $package = Package::create([
                'is_active' => rand(0, 1) ? 1 : 0, // Some packages inactive
            ]);

            // English translation
            PackageTranslation::create([
                'package_id' => $package->id,
                'language' => 'en',
                'name' => $packageNamesEN[$i],
            ]);

            // Arabic translation
            PackageTranslation::create([
                'package_id' => $package->id,
                'language' => 'ar',
                'name' => $packageNamesAR[$i],
            ]);

            // Add 2-5 random products to each package
            $packageProductCount = rand(2, 5);
            $selectedProducts = $products->random($packageProductCount);

            foreach ($selectedProducts as $product) {
                PackageProduct::create([
                    'package_id' => $package->id,
                    'product_id' => $product->id,
                ]);
            }
        }
    }
}
