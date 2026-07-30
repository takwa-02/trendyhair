<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;
use App\Models\SettingTranslation;

class SettingSeeder extends Seeder
{
    public function run(): void
    {

        $termsOfServiceSetting = Setting::updateOrCreate(
            ['key' => 'email'],
            [
                'value' => 'test@test.com',
                'has_translation' => 0,
                'is_array' => 0,
                'field_type' => 'text',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $termsOfServiceSetting = Setting::updateOrCreate(
            ['key' => 'phone'],
            [
                'value' => '12313123123',
                'has_translation' => 0,
                'is_array' => 0,
                'field_type' => 'text',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        Setting::updateOrCreate(
            ['key' => 'admin_whatsapp'],
            [
                'value' => '96550000000',
                'has_translation' => 0,
                'is_array' => 0,
                'field_type' => 'text',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        Setting::updateOrCreate(
            ['key' => 'competition_interval_minutes'],
            [
                'value' => '60',
                'has_translation' => 0,
                'is_array' => 0,
                'field_type' => 'number',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        // Insert actual settings
        $termsOfServiceSetting = Setting::updateOrCreate(
            ['key' => 'terms_of_service'],
            [
                'value' => '',
                'has_translation' => 1,
                'is_array' => 0,
                'field_type' => 'text',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $privacyPolicySetting = Setting::updateOrCreate(
            ['key' => 'privacy_policy'],
            [
                'value' => '',
                'has_translation' => 1,
                'is_array' => 0,
                'field_type' => 'text',
                'is_active' => 1,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Insert translations for the settings
        $this->insertOrUpdateTranslation($termsOfServiceSetting->id, 'en', 'By using test, you agree to comply with our Terms of Service. These terms govern your use of the services provided by test and any related activities.');
        $this->insertOrUpdateTranslation($termsOfServiceSetting->id, 'ar', 'من خلال استخدام test، فإنك توافق على الالتزام بشروط الخدمة الخاصة بنا. تحكم هذه الشروط استخدامك للخدمات المقدمة من test وأي أنشطة ذات صلة.');

        $this->insertOrUpdateTranslation($privacyPolicySetting->id, 'en', 'test is committed to protecting your privacy. We collect personal data only for necessary purposes, and we do not share it with third parties without your consent.');
        $this->insertOrUpdateTranslation($privacyPolicySetting->id, 'ar', 'تلتزم test بحماية خصوصيتك. نحن نجمع البيانات الشخصية فقط للأغراض الضرورية، ولا نشاركها مع أطراف ثالثة بدون موافقتك.');
    }

    private function insertOrUpdateTranslation($settingId, $language, $value)
    {
        // Check if the translation exists
        $translation = SettingTranslation::where('setting_id', $settingId)
            ->where('language', $language)
            ->first();

        if ($translation) {
            // If translation exists, update it
            $translation->update([
                'value' => $value,
                'updated_at' => now(),
            ]);
        } else {
            // If translation does not exist, create a new one
            SettingTranslation::create([
                'language' => $language,
                'value' => $value,
                'extra' => null,
                'setting_id' => $settingId,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
