<?php

namespace Database\Seeders;

use App\Models\SocialLink;
use App\Models\SocialLinkTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SocialLinkSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $socialLinks = [
                // Facebook
                [
                    'link' => 'https://facebook.com/trandyhair',
                    'icon' => 'social/facebook.svg',
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Facebook',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فيسبوك',
                        ]
                    ],
                ],
                // Instagram
                [
                    'link' => 'https://instagram.com/trandyhair',
                    'icon' => 'social/instagram.svg',
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Instagram',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'انستغرام',
                        ]
                    ],
                ],
            ];

            foreach ($socialLinks as $socialLinkData) {
                // Extract translations
                $translations = $socialLinkData['translations'];
                unset($socialLinkData['translations']);

                // Create or update main social link
                $socialLink = SocialLink::updateOrCreate(
                    [
                        'link' => $socialLinkData['link']
                    ],
                    $socialLinkData
                );

                // Create or update social link translations
                foreach ($translations as $translationData) {
                    SocialLinkTranslation::updateOrCreate(
                        [
                            'social_link_id' => $socialLink->id,
                            'language' => $translationData['language']
                        ],
                        [
                            'name' => $translationData['name'],
                        ]
                    );
                }
            }

            // Optional: Add more social links
            $this->createAdditionalLinks();
        });
    }

    private function createAdditionalLinks()
    {
        // You can add more social links here if needed
        $additionalLinks = [
            // Twitter/X
            [
                'link' => 'https://twitter.com/trandyhair',
                'icon' => 'social/twitter.svg',
                'translations' => [
                    [
                        'language' => 'en',
                        'name' => 'Twitter',
                    ],
                    [
                        'language' => 'ar',
                        'name' => 'تويتر',
                    ]
                ],
            ],
            // YouTube
            [
                'link' => 'https://youtube.com/c/trandyhair',
                'icon' => 'social/youtube.svg',
                'translations' => [
                    [
                        'language' => 'en',
                        'name' => 'YouTube',
                    ],
                    [
                        'language' => 'ar',
                        'name' => 'يوتيوب',
                    ]
                ],
            ],
            // TikTok
            [
                'link' => 'https://tiktok.com/@trandyhair',
                'icon' => 'social/tiktok.svg',
                'translations' => [
                    [
                        'language' => 'en',
                        'name' => 'TikTok',
                    ],
                    [
                        'language' => 'ar',
                        'name' => 'تيك توك',
                    ]
                ],
            ],
            // WhatsApp
            [
                'link' => 'https://wa.me/1234567890',
                'icon' => 'social/whatsapp.svg',
                'translations' => [
                    [
                        'language' => 'en',
                        'name' => 'WhatsApp',
                    ],
                    [
                        'language' => 'ar',
                        'name' => 'واتساب',
                    ]
                ],
            ],
            // Snapchat
            [
                'link' => 'https://snapchat.com/add/trandyhair',
                'icon' => 'social/snapchat.svg',
                'translations' => [
                    [
                        'language' => 'en',
                        'name' => 'Snapchat',
                    ],
                    [
                        'language' => 'ar',
                        'name' => 'سناب شات',
                    ]
                ],
            ],
        ];
    }
}
