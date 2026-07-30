<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrandSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $brands = [
                // Hair Care Brands
                [
                    'image' => 'brands/loreal.png',
                    'position' => 1,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'L\'Oréal Paris',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'لوريال باريس',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/pantene.png',
                    'position' => 2,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Pantene',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'بانتين',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/schwarzkopf.png',
                    'position' => 3,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Schwarzkopf',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شوارزكوبف',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/ogx.png',
                    'position' => 4,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'OGX',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أوجي إكس',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/herbal-essences.png',
                    'position' => 5,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Herbal Essences',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'هيربال إيسينسز',
                        ]
                    ],
                ],

                // Skin Care Brands
                [
                    'image' => 'brands/olay.png',
                    'position' => 6,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Olay',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أولاي',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/neutrogena.png',
                    'position' => 7,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Neutrogena',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'نيوتروجينا',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/cerave.png',
                    'position' => 8,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'CeraVe',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'سيرافي',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/the-ordinary.png',
                    'position' => 9,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'The Ordinary',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ذا أوردينري',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/la-roche-posay.png',
                    'position' => 10,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'La Roche-Posay',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'لا روش بوزيه',
                        ]
                    ],
                ],

                // Makeup Brands
                [
                    'image' => 'brands/maybelline.png',
                    'position' => 11,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Maybelline',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مايبيلين',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/nyx.png',
                    'position' => 12,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NYX Professional Makeup',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'نيكس بروفيشونال ميك أب',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/mac.png',
                    'position' => 13,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MAC Cosmetics',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ماك كوزمتكس',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/elf.png',
                    'position' => 14,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'e.l.f. Cosmetics',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'إي إل إف كوزمتكس',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/revlon.png',
                    'position' => 15,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Revlon',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ريفلون',
                        ]
                    ],
                ],

                // Fragrance Brands
                [
                    'image' => 'brands/chanel.png',
                    'position' => 16,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Chanel',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شانيل',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/dior.png',
                    'position' => 17,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Dior',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ديور',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/gucci.png',
                    'position' => 18,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Gucci',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'غوتشي',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/viktor-rolf.png',
                    'position' => 19,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Viktor & Rolf',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فيكتور أند رولف',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/ysl.png',
                    'position' => 20,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Yves Saint Laurent',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'إيف سان لوران',
                        ]
                    ],
                ],

                // Professional Hair Brands
                [
                    'image' => 'brands/redken.png',
                    'position' => 21,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Redken',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ريدكن',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/wella.png',
                    'position' => 22,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Wella Professionals',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ويلا بروفيشونال',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/kerastase.png',
                    'position' => 23,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Kérastase',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'كيراستاس',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/moroccanoil.png',
                    'position' => 24,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Moroccanoil',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'موروكان أويل',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/aveda.png',
                    'position' => 25,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Aveda',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أفيدا',
                        ]
                    ],
                ],

                // Organic & Natural Brands
                [
                    'image' => 'brands/burt-bees.png',
                    'position' => 26,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Burt\'s Bees',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'بيرتس بيز',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/the-body-shop.png',
                    'position' => 27,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'The Body Shop',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ذا بودي شوب',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/lush.png',
                    'position' => 28,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Lush',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'لاش',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/aveda.png',
                    'position' => 29,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Kiehls',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'كيلز',
                        ]
                    ],
                ],
                [
                    'image' => 'brands/origins.png',
                    'position' => 30,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Origins',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أوريجينز',
                        ]
                    ],
                ],
            ];

            foreach ($brands as $brandData) {
                // Extract translations
                $translations = $brandData['translations'];
                unset($brandData['translations']);

                // Create or update main brand
                $brand = Brand::updateOrCreate(
                    [
                        'image' => $brandData['image']
                    ],
                    $brandData
                );

                // Create or update brand translations
                foreach ($translations as $translationData) {
                    BrandTranslation::updateOrCreate(
                        [
                            'brand_id' => $brand->id,
                            'language' => $translationData['language']
                        ],
                        [
                            'name' => $translationData['name'],
                        ]
                    );
                }
            }
        });
    }
}
