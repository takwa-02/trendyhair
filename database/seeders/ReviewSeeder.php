<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\ReviewTranslation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $reviews = [
                // Video Reviews
                [
                    'video' => 'reviews/video-review-1.mp4',
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Amazing Hair Product - Must Watch!',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'منتج شعر مذهل - يجب المشاهدة!',
                        ]
                    ],
                ],
                [
                    'video' => 'reviews/video-review-2.mp4',
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Best Makeup I\'ve Ever Tried',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'أفضل مكياج جربته على الإطلاق',
                        ]
                    ],
                ],
                [
                    'video' => 'reviews/video-review-3.mp4',
                    'translations' => [
                        [
                            'language' => 'en',
                            'title' => 'Skincare Routine That Changed My Life',
                        ],
                        [
                            'language' => 'ar',
                            'title' => 'روتين العناية بالبشرة الذي غير حياتي',
                        ]
                    ],
                ],
            ];

            foreach ($reviews as $reviewData) {
                // Extract translations
                $translations = $reviewData['translations'];
                unset($reviewData['translations']);

                // Create or update main review
                $review = Review::updateOrCreate(
                    [
                        'video' => $reviewData['video'],
                    ],
                    $reviewData
                );

                // Create or update review translations
                foreach ($translations as $translationData) {
                    ReviewTranslation::updateOrCreate(
                        [
                            'review_id' => $review->id,
                            'language' => $translationData['language']
                        ],
                        [
                            'title' => $translationData['title'],
                        ]
                    );
                }
            }

            // Create random reviews
            $this->createRandomReviews();
        });
    }

    private function createRandomReviews($count = 30)
    {
        $titlesEN = [
            'Excellent Product!',
            'Very Satisfied',
            'Better Than Expected',
            'Would Buy Again',
            'Great Value for Money',
            'Perfect for Daily Use',
            'High Quality',
            'Works Wonders',
            'Visible Results',
            'Gentle and Effective',
            'Best Purchase Ever',
            'Highly Recommended',
            'Love This Product',
            'Game Changer',
            'Worth Every Penny',
        ];

        $titlesAR = [
            'منتج ممتاز!',
            'راضي جداً',
            'أفضل مما توقعت',
            'سأشتريه مرة أخرى',
            'قيمة رائعة مقابل المال',
            'مثالي للاستخدام اليومي',
            'جودة عالية',
            'يعمل العجائب',
            'نتائج مرئية',
            'لطيف وفعال',
            'أفضل شراء على الإطلاق',
            'موصى به بشدة',
            'أحب هذا المنتج',
            'مغير اللعبة',
            'يستحق كل قرش',
        ];

        $videoFiles = [
            'reviews/customer-video-1.mp4',
            'reviews/customer-video-2.mp4',
            'reviews/customer-video-3.mp4',
            'reviews/customer-video-4.mp4',
            'reviews/customer-video-5.mp4',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $video = $videoFiles[array_rand($videoFiles)];
            $titleIndex = array_rand($titlesEN);

            $review = Review::create([
                'video' => $video,
            ]);

            // English translation
            ReviewTranslation::create([
                'review_id' => $review->id,
                'language' => 'en',
                'title' => $titlesEN[$titleIndex],
            ]);

            // Arabic translation
            ReviewTranslation::create([
                'review_id' => $review->id,
                'language' => 'ar',
                'title' => $titlesAR[$titleIndex],
            ]);
        }
    }
}
