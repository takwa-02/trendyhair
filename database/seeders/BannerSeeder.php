<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\BannerTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BannerSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $banners = [
                [
                    'image' => 'banners/banner-1.png',
                    'url' => '/products',
                    'position' => 1,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Summer Sale - Up to 50% Off',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'تخفيضات الصيف - حتى 50% خصم',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-2.png',
                    'url' => '/categories/hair-care',
                    'position' => 2,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'New Hair Care Collection',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'مجموعة العناية بالشعر الجديدة',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-3.png',
                    'url' => '/categories/skin-care',
                    'position' => 3,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Glowing Skin Essentials',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'أساسيات البشرة المتوهجة',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-4.png',
                    'url' => '/brands/loreal',
                    'position' => 4,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'L\'Oréal Special Offer',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'عرض خاص من لوريال',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-5.png',
                    'url' => '/categories/makeup',
                    'position' => 5,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Trendy Makeup Products',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'منتجات مكياج عصرية',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-6.png',
                    'url' => '/packages',
                    'position' => 6,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Special Beauty Packages',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'باقات جمال خاصة',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-7.png',
                    'url' => '/categories/fragrances',
                    'position' => 7,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Luxury Fragrances',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'عطور فاخرة',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-8.png',
                    'url' => '/categories/organic-natural',
                    'position' => 8,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Organic & Natural Products',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'منتجات عضوية وطبيعية',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-9.png',
                    'url' => '/categories/body-care',
                    'position' => 9,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Body Care Collection',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'مجموعة العناية بالجسم',
                        ]
                    ],
                ],
                [
                    'image' => 'banners/banner-10.png',
                    'url' => '/categories/anti-aging',
                    'position' => 10,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Anti-Aging Solutions',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'حلول مكافحة الشيخوخة',
                        ]
                    ],
                ],
            ];

            foreach ($banners as $bannerData) {
                // Extract translations
                $translations = $bannerData['translations'];
                unset($bannerData['translations']);

                // Create or update main banner
                $banner = Banner::updateOrCreate(
                    [
                        'image' => $bannerData['image']
                    ],
                    $bannerData
                );

                // Create or update banner translations
                foreach ($translations as $translationData) {
                    BannerTranslation::updateOrCreate(
                        [
                            'banner_id' => $banner->id,
                            'language' => $translationData['language']
                        ],
                        [
                            'title' => $translationData['title'],
                        ]
                    );
                }
            }

            // Create some inactive banners
            $this->createInactiveBanners();
        });
    }

    private function createInactiveBanners($count = 5)
    {
        $titlesEN = [
            'Winter Collection Coming Soon',
            'Valentine\'s Day Special',
            'Easter Offers',
            'Back to School Sale',
            'Black Friday Preview',
        ];

        $titlesAR = [
            'مجموعة الشتاء قريباً',
            'عرض خاص ليوم الحب',
            'عروض عيد الفصح',
            'تخفيضات العودة إلى المدرسة',
            'معاينة الجمعة السوداء',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $banner = Banner::create([
                'image' => 'banners/inactive-' . $i . '.png',
                'url' => '/special-offers',
                'position' => 10 + $i,
                'is_active' => 0, // Inactive banners
            ]);

            // English translation
            BannerTranslation::create([
                'banner_id' => $banner->id,
                'language' => 'en',
                'title' => $titlesEN[$i - 1],
            ]);

            // Arabic translation
            BannerTranslation::create([
                'banner_id' => $banner->id,
                'language' => 'ar',
                'title' => $titlesAR[$i - 1],
            ]);
        }
    }
}
