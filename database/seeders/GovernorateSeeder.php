<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\GovernorateTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GovernorateSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $governorates = [
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Ahmadi',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة الاحمدي',
                        ]
                    ]
                ],
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Hawally',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة حولى',
                        ]
                    ]
                ],
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Farwaniya',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة الفروانية',
                        ]
                    ]
                ],
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Al-Asimah',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة العاصمة',
                        ]
                    ]
                ],
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Jahra',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة الجهراء',
                        ]
                    ]
                ],
                [
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Mubarak Al-Kabeer',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'محافظة مبارك الكبير',
                        ]
                    ]
                ],
            ];

            foreach ($governorates as $governorateData) {
                // Extract translations
                $translations = $governorateData['translations'];
                unset($governorateData['translations']);

                // Create governorate
                $governorate = Governorate::create($governorateData);

                // Create governorate translations
                foreach ($translations as $translation) {
                    GovernorateTranslation::create([
                        'governorate_id' => $governorate->id,
                        'language' => $translation['language'],
                        'name' => $translation['name'],
                    ]);
                }
            }
        });
    }
}
