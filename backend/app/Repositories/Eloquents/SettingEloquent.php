<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CityResource;
use App\Http\Resources\GovernorateResource;
use App\Http\Resources\SocialLinkResource;
use App\Models\City;
use App\Models\Governorate;
use App\Models\Setting;
use App\Models\SettingTranslation;
use App\Models\SocialLink;
use App\Repositories\Uploader;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


/**
 *
 */
class SettingEloquent extends Uploader
{

    /**
     * @var \App\Models\Setting
     */
    /**
     * @var \App\Models\Setting|\App\Models\SettingTranslation
     */
    private $model, $settingTranslation;

    /**
     * @param \App\Models\Setting $model
     * @param \App\Models\SettingTranslation $settingTranslation
     */
    public function __construct(Setting $model, SettingTranslation $settingTranslation)
    {
        $this->model = $model;
        $this->settingTranslation = $settingTranslation;
    }

    /**
     * @param $id
     *
     * @return mixed
     */
    function getById($id)
    {
        return $this->model->find($id);
    }

    function all()
    {
        return $this->model->all();
    }

    function hasAttributeTranslation()
    {
        return $this->model->where('has_translation', 1)->count() > 0;
    }

    /**
     * @param $data
     *
     * @return \Illuminate\Http\JsonResponse
     */
    function update($data)
    {

        foreach ($data as $key => $value) {
            $setting = Setting::where('key', $key)->first();

            if (!isset($setting)) {
                continue;
            }

            if ($setting->has_translation == 0) {
                $setting->value = $value;
                $setting->save();
            } else {
                foreach (getLanguages() as $lang) {
                    $sett = SettingTranslation::where('setting_id', $setting->id)->where('language', $lang)->get()[0];
                    $sett->value = $value[$lang];
                    $sett->save();
                }
            }
        }

        return response_api(true, 200, null, $data);
    }

    /**
     * @return \Illuminate\Http\JsonResponse
     */
    function getLookUps($request)
    {
        $object = new \stdClass();

        if ($request->has('slug') and $request->slug != null) {
            if ($request->slug == 'test') {
            } else if ($request->slug == 'categories') {
                $item = collect($this->fetchShopifyLiveCategories());
            } else if ($request->slug == 'governorates') {
                $item = GovernorateResource::collection(Governorate::all());
            } else if ($request->slug == 'cities') {
                $item = CityResource::collection(City::when($request->governorate_id, function ($q) use ($request) {
                    $q->where('governorate_id', $request->governorate_id);
                })->get());
            } else if ($request->slug == 'social_links') {
                $item = SocialLinkResource::collection(SocialLink::all());
            } else if ($request->slug == 'setting') {
                $settings = Setting::all();

                $item = new \stdClass();
                foreach ($settings as $setting) {
                    if ($setting->has_translation) {
                        $item->{$setting->key} = $setting->translation()->value ?? null;
                    } else {
                        if ($setting->field_type == 'checkbox') {
                            $item->{$setting->key} = (int)$setting->value;
                        } else {
                            $item->{$setting->key} = $setting->value;
                        }
                    }
                }
            }

            $object->{$request->slug} = $item;
            return response_api(true, 200, null, $object);
        }

        $settings = Setting::all();
        $governorates = Governorate::all();
        $cities = City::when($request->governorate_id, function ($q) use ($request) {
            $q->where('governorate_id', $request->governorate_id);
        })->get();
        $socialLinks = SocialLink::all();

        $object->governorates = GovernorateResource::collection($governorates);
        $object->cities = CityResource::collection($cities);
        $object->categories = collect($this->fetchShopifyLiveCategories());
        $object->social_links = SocialLinkResource::collection($socialLinks);

        foreach ($settings as $item) {
            if ($item->has_translation) {
                $object->{$item->key} = $item->translation()->value ?? null;
            } else {
                if ($item->field_type == 'checkbox') {
                    $object->{$item->key} = (int)$item->value;
                } else {
                    $object->{$item->key} = $item->value;
                }
            }
        }

        return response_api(true, 200, null, $object);
    }

    private function fetchShopifyLiveCategories(): array
    {
        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');

        if ($storeDomain === '' || $adminToken === '') {
            Log::warning('Shopify categories lookup skipped: missing configuration.');
            return [];
        }

        $headers = ['X-Shopify-Access-Token' => $adminToken];
        $customUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/custom_collections.json";
        $smartUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/smart_collections.json";
        $params = [
            'limit' => 250,
            'fields' => 'id,title,handle,image',
        ];

        $customResponse = Http::withHeaders($headers)->get($customUrl, $params);
        $smartResponse = Http::withHeaders($headers)->get($smartUrl, $params);

        if (!$customResponse->successful() || !$smartResponse->successful()) {
            Log::error('Failed to fetch Shopify categories for lookups.', [
                'custom_status' => $customResponse->status(),
                'smart_status' => $smartResponse->status(),
            ]);
            return [];
        }

        $customCollections = collect($customResponse->json('custom_collections') ?? [])
            ->map(function ($collection) {
                return [
                    'id' => (int) ($collection['id'] ?? 0),
                    'name' => trim((string) ($collection['title'] ?? '')),
                    'image' => data_get($collection, 'image.src'),
                    'position' => 1,
                    'is_active' => 1,
                ];
            });

        $smartCollections = collect($smartResponse->json('smart_collections') ?? [])
            ->map(function ($collection) {
                return [
                    'id' => (int) ($collection['id'] ?? 0),
                    'name' => trim((string) ($collection['title'] ?? '')),
                    'image' => data_get($collection, 'image.src'),
                    'position' => 1,
                    'is_active' => 1,
                ];
            });

        return $customCollections
            ->concat($smartCollections)
            ->filter(fn($category) => !empty($category['id']) && $category['name'] !== '')
            ->unique('id')
            ->values()
            ->all();
    }
}
