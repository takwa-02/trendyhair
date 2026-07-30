<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\CityTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            // Get governorates to map cities to them correctly
            $governorates = \App\Models\Governorate::all()->keyBy(function ($gov) {
                // Get the English name from translations
                $translation = $gov->translations()->where('language', 'en')->first();
                return $translation ? $translation->name : '';
            });

            $cities = [
                // Mubarak Al-Kabeer Governorate (id: 6)
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MUBARAK AL-KABEER',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مبارك الكبير',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FUNAITEES',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فنيطيس',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABHAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صبحان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ABU AL-HASANIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ابو الحصانية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ABU FTEIRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ابو فطيرة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MASAYEL',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المسايل',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MESSILA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المسيلة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-SALEM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح السالم',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QURAIN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القرين',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL-QUSOUR',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القصور',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ADAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العدان',
                        ]
                    ]
                ],

                // Jahra Governorate (id: 5)
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SAAD AL-ABDULLAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'سعد العبدالله',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL JAHRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الجهراء',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Cesarean',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القيصرية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'OYOUN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العيون',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NASEEM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'النسيم',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'TAIMA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'تيماء',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'WAHA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الواحة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QASR',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القصر',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NAEEM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'النعيم',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SULAIBIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الصليبية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JABER AL AHMED',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جابر الأحمد',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QAIRAWAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القيروان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Jahra']) ? $governorates['Jahra']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 20.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MUTLA SAKANIA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المطلاع السكنية',
                        ]
                    ]
                ],

                // Al-Asimah (Capital) Governorate (id: 4)
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NAHDHA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'النهضة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SULAIBIKHAT',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الصلبيخيات',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'Granada',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'غرناطة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RAI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الري',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QADSIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القادسية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'KHALDIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الخالدية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ADAILIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العديلية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RAWDA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الروضة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SHAMIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الشامية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FAIHA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الفيحاء',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NUZHA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'النزهة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ABDULLAH AL-SALEM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ضاحية عبدالله السالم',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MANSOURIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المنصورية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DAIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الدعية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DASMA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الدسمة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SHUWAIKH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الشويخ',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'YARMOUK',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'اليرموك',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SURRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'السرة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QORTUBA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'قرطبة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DOHA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الدوحة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'KAIFAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'كيفان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'BNIED AL-GAR',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'بنيد القار',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JIBLA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القبلة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MIRQAB',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المرقاب',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SHARQ',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شرق',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DASMAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'دسمان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => false,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'KUWAIT CITY',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مدينة الكويت',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'QAIRAWAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'القيروان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JABER AL-AHMAD',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جابر الأحمد',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Al-Asimah']) ? $governorates['Al-Asimah']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NORTH WEST SULAIBIKHAT',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شمال غرب الصليبيخات',
                        ]
                    ]
                ],

                // Farwaniya Governorate (id: 3)
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DAJEEJ',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الضجيج',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'WEST ABDULLAH AL-MUBARAK AL-SABAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'غرب عبدالله مبارك الصباح',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-NASSER',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الناصر',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RIGAI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الرقعي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'REHAB',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الرحاب',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RABIA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الرابية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL-SHADADIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الشدادية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL HASAWI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الحساوي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL-FARWANIYAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الفروانية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FIRDOUS',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الفردوس',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ARDIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العارضية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'OMARIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العمرية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'KHAITAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'خيطان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JELEEB AL-SHUYOUKH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جليب الشيوخ',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ISHBILIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'اشبيلية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ANDALOUS',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الأندلس',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ABDULLAH AL-MUBARAK AL-SABAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'عبدالله مبارك الصباح',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Farwaniya']) ? $governorates['Farwaniya']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'NORTH ABDULLAH MUBARAK',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جنوب عبدالله المبارك',
                        ]
                    ]
                ],

                // Hawally Governorate (id: 2)
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SALWA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'سلوى',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SHUHADA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الشهداء',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SALAM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'السلام',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'HATEEN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'حطين',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SIDDIQ',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الصديق',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ZAHRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الزهراء',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SOUTH SURRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جنوب السرة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MUBARAK AL-ABDULLAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مبارك العبدالله',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'BAYAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'بيان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MISHREF',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مشرف',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JABRIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الجابرية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RUMAITHIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الرميثية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SALMIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'السالمية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SHAAB',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الشعب',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'HAWALLY',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'حولي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'BEDAE',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'البدع',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Hawally']) ? $governorates['Hawally']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MAIDAN HAWALLY',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ميدان حولي',
                        ]
                    ]
                ],

                // Ahmadi Governorate (id: 1)
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 5.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ALI SABAH AL-SALEM',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'أم الهيمان',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FAHAD AL-AHMAD',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'فهد الأحمد',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'JABER AL-ALI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'جابر العلي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AHMADI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الأحمدي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FAHAHEEL',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الفحيحيل',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MANGAF',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المنقف',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAHIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الصباحية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'ABU HALIFA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'ابو حليفة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'HADIYA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'هدية',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'RIQQAH',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الرقة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'MAHBOULA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'المهبولة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'DAHER',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الظهر',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'EGAILA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'العقيلة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'FINTAS',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الفنطاس',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 10.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-AHMED 1',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الاحمد 1',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 10.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-AHMED 2',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الاحمد 2',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 10.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-AHMED 3',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الاحمد 3',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 10.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-AHMED 4',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الاحمد 4',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 10.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'SABAH AL-AHMED 5',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'صباح الاحمد 5',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 2.000,
                    'order_limit' => 7.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'KHAIRAN',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الخيران',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 1.000,
                    'order_limit' => 4.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'EAST AHMADI',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'شرق الاحمدي',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 5.000,
                    'order_limit' => 30.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'WAFRA',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'الوفرة',
                        ]
                    ]
                ],
                [
                    'governorate_id' => isset($governorates['Ahmadi']) ? $governorates['Ahmadi']->id : null,
                    'delivery_cost' => 5.000,
                    'order_limit' => 30.000,
                    'is_active' => true,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'AL-WAFRA FARMS',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'مزارع الوفرة',
                        ]
                    ]
                ],

                // Test city (inactive)
                [
                    'governorate_id' => isset($governorates['Mubarak Al-Kabeer']) ? $governorates['Mubarak Al-Kabeer']->id : null,
                    'delivery_cost' => 0.000,
                    'order_limit' => 0.000,
                    'is_active' => false,
                    'translations' => [
                        [
                            'language' => 'en',
                            'name' => 'test',
                        ],
                        [
                            'language' => 'ar',
                            'name' => 'test',
                        ]
                    ]
                ],
            ];

            foreach ($cities as $cityData) {
                // Skip if governorate_id is null (governorate not found)
                if (!$cityData['governorate_id']) {
                    continue;
                }

                // Extract translations
                $translations = $cityData['translations'];
                unset($cityData['translations']);

                // Create city
                $city = City::create($cityData);

                // Create city translations
                foreach ($translations as $translation) {
                    CityTranslation::create([
                        'city_id' => $city->id,
                        'language' => $translation['language'],
                        'name' => $translation['name'],
                    ]);
                }
            }
        });
    }
}
