<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            // Get some brands and categories
            $brands = Brand::inRandomOrder()->limit(20)->get();
            $categories = Category::inRandomOrder()->limit(15)->get();

            if ($brands->isEmpty() || $categories->isEmpty()) {
                throw new \Exception('Please run BrandSeeder and CategorySeeder first!');
            }

            $products = [
                // Hair Care Products
                [
                    'sku' => 'HC001',
                    'main_image' => 'products/shampoo-loreal.png',
                    'price' => 45.99,
                    'discounted_price' => 39.99,
                    'quantity' => 50,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'L\'Oréal Paris')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Hair Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'L\'Oréal Elvive Shampoo',
                            'description' => 'Hydrating shampoo for dry hair. Contains pro-keratin and collagen for nourished, shiny hair.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شامبو لوريال إلفيف',
                            'description' => 'شامبو مرطب للشعر الجاف. يحتوي على برو كيراتين وكولاجين لشعر مغذي ولامع.',
                        ]
                    ],
                ],
                [
                    'sku' => 'HC002',
                    'main_image' => 'products/conditioner-pantene.png',
                    'price' => 42.50,
                    'discounted_price' => 36.99,
                    'quantity' => 40,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Pantene')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Hair Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Pantene Repair & Protect Conditioner',
                            'description' => 'Repairing conditioner that protects hair from damage. Makes hair up to 10x stronger.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'بلسم بانتين للإصلاح والحماية',
                            'description' => 'بلسم إصلاحي يحمي الشعر من التلف. يجعل الشعر أقوى حتى 10 مرات.',
                        ]
                    ],
                ],
                [
                    'sku' => 'HC003',
                    'main_image' => 'products/hair-mask-kerastase.png',
                    'price' => 89.99,
                    'discounted_price' => 79.99,
                    'quantity' => 25,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Kérastase')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Hair Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Kérastase Resistance Mask',
                            'description' => 'Intensive repair mask for very damaged hair. Reconstructs hair fiber in 5 minutes.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'قناع كيراستاس ريزيستانس',
                            'description' => 'قناع إصلاح مكثف للشعر التالف جداً. يعيد بناء ألياف الشعر في 5 دقائق.',
                        ]
                    ],
                ],
                [
                    'sku' => 'HC004',
                    'main_image' => 'products/hair-oil-moroccanoil.png',
                    'price' => 65.00,
                    'discounted_price' => null,
                    'quantity' => 35,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Moroccanoil')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Hair Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Moroccanoil Treatment',
                            'description' => 'Original hair treatment oil. Adds shine, softness, and manageability to all hair types.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'زيت موروكان للعناية بالشعر',
                            'description' => 'زيت العناية بالشعر الأصلي. يضيف لمعاناً ونعومة وسهولة في التصفيف لجميع أنواع الشعر.',
                        ]
                    ],
                ],
                [
                    'sku' => 'HC005',
                    'main_image' => 'products/hair-color-schwarzkopf.png',
                    'price' => 38.75,
                    'discounted_price' => 32.50,
                    'quantity' => 60,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Schwarzkopf')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Hair Coloring')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Schwarzkopf Hair Color',
                            'description' => 'Permanent hair color with keratin complex. 100% gray coverage, ammonia-free.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صبغة شعر شوارزكوبف',
                            'description' => 'صبغة شعر دائمة مع مجمع كيراتين. تغطية 100% للشيب، خالية من الأمونيا.',
                        ]
                    ],
                ],

                // Skin Care Products
                [
                    'sku' => 'SC001',
                    'main_image' => 'products/moisturizer-neutrogena.png',
                    'price' => 29.99,
                    'discounted_price' => 24.99,
                    'quantity' => 45,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Neutrogena')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Skin Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Neutrogena Hydro Boost Moisturizer',
                            'description' => 'Oil-free gel-cream moisturizer with hyaluronic acid. Hydrates for 48 hours.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مرطب نيتروجينا هايدرو بوست',
                            'description' => 'مرطب جل-كريم خالٍ من الزيوت مع حمض الهيالورونيك. يرطب لمدة 48 ساعة.',
                        ]
                    ],
                ],
                [
                    'sku' => 'SC002',
                    'main_image' => 'products/serum-ordinary.png',
                    'price' => 12.80,
                    'discounted_price' => 10.99,
                    'quantity' => 100,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'The Ordinary')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Serums & Essences')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'The Ordinary Niacinamide Serum',
                            'description' => '10% Niacinamide + 1% Zinc serum. Reduces blemishes and congestion.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مصل ذا أوردينري نياسيناميد',
                            'description' => 'مصل نياسيناميد 10% + زنك 1%. يقلل من العيوب والاحتقان.',
                        ]
                    ],
                ],
                [
                    'sku' => 'SC003',
                    'main_image' => 'products/sunscreen-laroche.png',
                    'price' => 35.50,
                    'discounted_price' => null,
                    'quantity' => 55,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'La Roche-Posay')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Sun Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'La Roche-Posay Anthelios Sunscreen',
                            'description' => 'SPF 50+ fluid sunscreen. Light texture, non-greasy, suitable for sensitive skin.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'واقي شمس لا روش بوزيه أنثيليوس',
                            'description' => 'واقي شمس سائل SPF 50+. قوام خفيف، غير دهني، مناسب للبشرة الحساسة.',
                        ]
                    ],
                ],
                [
                    'sku' => 'SC004',
                    'main_image' => 'products/face-mask-lush.png',
                    'price' => 18.99,
                    'discounted_price' => 15.99,
                    'quantity' => 30,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Lush')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Face Masks')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Lush Cup O\' Coffee Face Mask',
                            'description' => 'Exfoliating and energizing fresh face mask. Awakens tired skin with coffee.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'قناع وجه لاش كاب أو كوفي',
                            'description' => 'قناع وجه طازج مقشر ومنشط. يوقظ البشرة المتعبة بالقهوة.',
                        ]
                    ],
                ],
                [
                    'sku' => 'SC005',
                    'main_image' => 'products/cleanser-cerave.png',
                    'price' => 24.99,
                    'discounted_price' => 19.99,
                    'quantity' => 65,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'CeraVe')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Skin Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'CeraVe Hydrating Cleanser',
                            'description' => 'Gentle facial cleanser with ceramides and hyaluronic acid. Non-foaming formula.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'غسول وجه سيرافي المرطب',
                            'description' => 'غسول وجه لطيف مع سيراميدات وحمض الهيالورونيك. تركيبة غير رغوية.',
                        ]
                    ],
                ],

                // Makeup Products
                [
                    'sku' => 'MP001',
                    'main_image' => 'products/foundation-maybelline.png',
                    'price' => 14.99,
                    'discounted_price' => 11.99,
                    'quantity' => 75,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Maybelline')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Makeup')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Maybelline Fit Me Foundation',
                            'description' => 'Matte + poreless foundation. Natural seamless coverage.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فونديشن مايبيلين فت مي',
                            'description' => 'فونديشن مات وخالي من المسامات. تغطية طبيعية سلسة.',
                        ]
                    ],
                ],
                [
                    'sku' => 'MP002',
                    'main_image' => 'products/lipstick-mac.png',
                    'price' => 22.50,
                    'discounted_price' => 19.99,
                    'quantity' => 40,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'MAC Cosmetics')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Makeup')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MAC Matte Lipstick - Ruby Woo',
                            'description' => 'Iconic retro matte lipstick. Long-wearing, highly pigmented.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أحمر شفاه ماك مات - روبي وو',
                            'description' => 'أحمر شفاه مات رجعي أيقوني. طويل الأمد، عالي الصبغة.',
                        ]
                    ],
                ],
                [
                    'sku' => 'MP003',
                    'main_image' => 'products/mascara-loreal.png',
                    'price' => 16.99,
                    'discounted_price' => 13.99,
                    'quantity' => 85,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'L\'Oréal Paris')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Makeup')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'L\'Oréal Voluminous Mascara',
                            'description' => 'Builds lashes to 5X their natural thickness. Smudge-proof formula.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ماسكارا لوريال فولومينوس',
                            'description' => 'تبني الرموش حتى 5 أضعاف سماكتها الطبيعية. تركيبة مقاومة للانتفاش.',
                        ]
                    ],
                ],
                [
                    'sku' => 'MP004',
                    'main_image' => 'products/palette-nyx.png',
                    'price' => 28.99,
                    'discounted_price' => 24.99,
                    'quantity' => 35,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'NYX Professional Makeup')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Makeup')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NYX Ultimate Shadow Palette',
                            'description' => '16 highly pigmented eye shadows. Matte and shimmer finishes.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'باليت ظلال نيكس الترايميت',
                            'description' => '16 ظل عيون عالي الصبغة. تشطيب مات ولمعان.',
                        ]
                    ],
                ],
                [
                    'sku' => 'MP005',
                    'main_image' => 'products/concealer-elf.png',
                    'price' => 8.99,
                    'discounted_price' => 6.99,
                    'quantity' => 120,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'e.l.f. Cosmetics')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Makeup')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'e.l.f. 16HR Camo Concealer',
                            'description' => 'Full coverage concealer. Lasts up to 16 hours, hydrating formula.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'كونسيلر إي إل إف 16 ساعة كامو',
                            'description' => 'كونسيلر تغطية كاملة. يدوم حتى 16 ساعة، تركيبة مرطبة.',
                        ]
                    ],
                ],

                // Fragrances
                [
                    'sku' => 'FR001',
                    'main_image' => 'products/perfume-chanel.png',
                    'price' => 125.00,
                    'discounted_price' => 109.99,
                    'quantity' => 20,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Chanel')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Fragrances')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Chanel Coco Mademoiselle EDP',
                            'description' => 'Fresh, oriental fragrance. Notes of orange, jasmine, and patchouli.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'عطر شانيل كوكو ماديموزيل',
                            'description' => 'عطر منعش وشرقي. نوتات البرتقال، الياسمين، والبخشول.',
                        ]
                    ],
                ],
                [
                    'sku' => 'FR002',
                    'main_image' => 'products/perfume-dior.png',
                    'price' => 118.99,
                    'discounted_price' => 99.99,
                    'quantity' => 25,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Dior')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Fragrances')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Dior J\'adore Eau de Parfum',
                            'description' => 'Feminine floral fragrance. Bouquet of ylang-ylang, rose, and jasmine.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'عطر ديور جادور',
                            'description' => 'عطر زهري أنثوي. باقة من الإيلانغ إيلانغ، الورد، والياسمين.',
                        ]
                    ],
                ],

                // Body Care
                [
                    'sku' => 'BC001',
                    'main_image' => 'products/body-lotion-olay.png',
                    'price' => 22.99,
                    'discounted_price' => 18.99,
                    'quantity' => 50,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Olay')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Body Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 0,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Olay Ultra Moisture Body Lotion',
                            'description' => '24-hour moisture body lotion. With shea butter and vitamin B3.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'لوشن الجسم أولاي الترامويستشر',
                            'description' => 'لوشن جسم يرطب لمدة 24 ساعة. مع زبدة الشيا وفيتامين ب3.',
                        ]
                    ],
                ],
                [
                    'sku' => 'BC002',
                    'main_image' => 'products/shower-gel-body-shop.png',
                    'price' => 15.99,
                    'discounted_price' => 12.99,
                    'quantity' => 70,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'The Body Shop')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Bath & Shower')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'The Body Shop Strawberry Shower Gel',
                            'description' => 'Sweet strawberry shower gel. 100% vegan, community fair trade.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جل استحمام ذا بودي شوب فراولة',
                            'description' => 'جل استحمام فراولة حلو. 100% نباتي، تجارة مجتمعية عادلة.',
                        ]
                    ],
                ],

                // Nail Care
                [
                    'sku' => 'NC001',
                    'main_image' => 'products/nail-polish-revlon.png',
                    'price' => 9.99,
                    'discounted_price' => 7.99,
                    'quantity' => 90,
                    'brand_id' => $brands->firstWhere('translations.0.name', 'Revlon')?->id ?? $brands->first()->id,
                    'category_id' => $categories->firstWhere('translations.0.name', 'Nail Care')?->id ?? $categories->first()->id,
                    'is_active' => 1,
                    'is_recently' => 1,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Revlon ColorStay Gel Envy Nail Polish',
                            'description' => 'Diamond-hard top coat. Up to 11 days of wear, gel-like shine.',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'طلاء أظافر ريفلون كالرستاي جل إنفي',
                            'description' => 'طبقة نهائية صلبة كالماس. يدوم حتى 11 يوماً، لمعان شبيه بالجل.',
                        ]
                    ],
                ],
            ];

            foreach ($products as $productData) {
                // Extract translations
                $translations = $productData['translations'];
                unset($productData['translations']);

                // Create or update main product
                $product = Product::updateOrCreate(
                    [
                        'sku' => $productData['sku']
                    ],
                    $productData
                );

                // Create or update product translations
                foreach ($translations as $translationData) {
                    ProductTranslation::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'language' => $translationData['language']
                        ],
                        [
                            'name' => $translationData['name'],
                            'description' => $translationData['description'],
                        ]
                    );
                }
            }

            // Create additional random products
            $this->createRandomProducts($brands, $categories);
        });
    }

    private function createRandomProducts($brands, $categories, $count = 30)
    {
        $productNames = [
            'Hydrating Facial Serum',
            'Volumizing Hair Spray',
            'Matte Lip Gloss',
            'Eye Cream for Dark Circles',
            'Body Scrub with Sea Salt',
            'Hair Growth Serum',
            'BB Cream with SPF',
            'Setting Spray Makeup',
            'Hand Cream with Shea Butter',
            'Hair Styling Gel',
            'Facial Cleansing Oil',
            'Nourishing Hair Mask',
            'Eyebrow Pomade',
            'Body Butter with Cocoa',
            'Anti-Frizz Hair Serum',
        ];

        $arabicNames = [
            'مصل وجه مرطب',
            'سبراي شعر مكثف',
            'لمعة شفاه مات',
            'كريم عيون للهالات',
            'مقشر جسم بملح البحر',
            'مصل نمو الشعر',
            'كريم بي بي مع واقي شمس',
            'سبراي تثبيت مكياج',
            'كريم يدين بزبدة الشيا',
            'جل تصفيف الشعر',
            'زيت تنظيف الوجه',
            'قناع شعر مغذي',
            'بوماد الحواجب',
            'زبدة الجسم بالكاكاو',
            'مصل شعر مضاد للتجعيد',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $brand = $brands->random();
            $category = $categories->random();

            $price = rand(10, 200) + (rand(0, 99) / 100);
            $hasDiscount = rand(0, 1);
            $discountedPrice = $hasDiscount ? $price * (1 - (rand(10, 40) / 100)) : null;

            $nameIndex = array_rand($productNames);

            $product = Product::create([
                'sku' => 'PROD' . str_pad($i + 20, 4, '0', STR_PAD_LEFT),
                'main_image' => 'products/product-' . ($i + 20) . '.png',
                'price' => $price,
                'discounted_price' => $discountedPrice,
                'quantity' => rand(10, 100),
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'is_active' => 1,
                'is_recently' => rand(0, 1),
            ]);

            // English translation
            ProductTranslation::create([
                'product_id' => $product->id,
                'language' => 'en',
                'name' => $productNames[$nameIndex] . ' ' . $brand->translations->firstWhere('language', 'en')->name,
                'description' => 'High-quality beauty product from ' . $brand->translations->firstWhere('language', 'en')->name . '. Perfect for daily use.',
            ]);

            // Arabic translation
            ProductTranslation::create([
                'product_id' => $product->id,
                'language' => 'ar',
                'name' => $arabicNames[$nameIndex] . ' ' . $brand->translations->firstWhere('language', 'ar')->name,
                'description' => 'منتج تجميل عالي الجودة من ' . $brand->translations->firstWhere('language', 'ar')->name . '. مثالي للاستخدام اليومي.',
            ]);
        }
    }
}
