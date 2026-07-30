<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $categories = [
                // Women's Beauty Specializations
                [
                    'image' => 'categories/hair-care.png',
                    'position' => 1,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Hair Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالشعر',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/skincare.png',
                    'position' => 2,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Skin Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالبشرة',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/makeup.png',
                    'position' => 3,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Makeup',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مكياج',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/fragrances.png',
                    'position' => 4,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Fragrances',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'عطور',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/nail-care.png',
                    'position' => 5,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Nail Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالأظافر',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/body-care.png',
                    'position' => 6,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Body Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالجسم',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/hair-coloring.png',
                    'position' => 7,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Hair Coloring',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صبغات الشعر',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/hair-styling.png',
                    'position' => 8,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Hair Styling Tools',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أدوات تصفيف الشعر',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/sun-care.png',
                    'position' => 9,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Sun Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'حماية من الشمس',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/bath-shower.png',
                    'position' => 10,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Bath & Shower',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'حمام ودش',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/anti-aging.png',
                    'position' => 11,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Anti-Aging',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مكافحة الشيخوخة',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/acne-care.png',
                    'position' => 12,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Acne Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بحب الشباب',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/organic-natural.png',
                    'position' => 13,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Organic & Natural',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'عضوي وطبيعي',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/makeup-brushes.png',
                    'position' => 14,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Makeup Brushes & Tools',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فرش وأدوات المكياج',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/lips-care.png',
                    'position' => 15,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Lips Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالشفتين',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/eyes-care.png',
                    'position' => 16,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Eyes Care',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العناية بالعيون',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/hair-accessories.png',
                    'position' => 17,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Hair Accessories',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'إكسسوارات الشعر',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/face-masks.png',
                    'position' => 18,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Face Masks',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أقنعة الوجه',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/serums.png',
                    'position' => 19,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Serums & Essences',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مصل وجواهر البشرة',
                        ]
                    ],
                ],
                [
                    'image' => 'categories/moisturizers.png',
                    'position' => 20,
                    'is_active' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Moisturizers',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مرطبات',
                        ]
                    ],
                ],
            ];

            foreach ($categories as $categoryData) {
                // Extract translations
                $translations = $categoryData['translations'];
                unset($categoryData['translations']);

                // Create or update main category
                $category = Category::updateOrCreate(
                    [
                        // Using image as unique identifier
                        'image' => $categoryData['image']
                    ],
                    $categoryData
                );

                // Create or update category translations
                foreach ($translations as $translationData) {
                    CategoryTranslation::updateOrCreate(
                        [
                            'category_id' => $category->id,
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
