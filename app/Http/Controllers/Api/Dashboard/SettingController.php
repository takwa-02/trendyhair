<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Read/write access to the settings key/value table.
 *
 * The table and its rows already existed, but there was no admin endpoint, so
 * the dashboard's content screen saved to its own localStorage instead — the
 * admin pressed save and nothing ever reached a customer.
 *
 * Only keys in EDITABLE_KEYS may be written, so the endpoint cannot be used to
 * invent arbitrary settings or overwrite ones the app reads structurally.
 */
class SettingController extends Controller
{
    /**
     * Writable keys and the validation each one needs.
     */
    private const EDITABLE_KEYS = [
        'email' => 'nullable|email|max:255',
        'phone' => 'nullable|string|max:50',
        'admin_whatsapp' => 'nullable|string|max:50',
        'tech_booking_url' => 'nullable|url|max:500',
        'terms_of_service' => 'nullable|string',
        'privacy_policy' => 'nullable|string',

        // Competition rules. These used to live as hardcoded constants in the
        // customer app's localStorage, which meant the server and the app
        // disagreed about the rules they were both enforcing.
        'competition_interval_minutes' => 'nullable|integer|min:0|max:10080',
        'competition_question_time' => 'nullable|integer|min:5|max:600',
        'game_balance_cap' => 'nullable|numeric|min:0|max:100000',
    ];

    public function index()
    {
        $stored = Setting::query()
            ->whereIn('key', array_keys(self::EDITABLE_KEYS))
            ->pluck('value', 'key');

        $settings = [];
        foreach (array_keys(self::EDITABLE_KEYS) as $key) {
            $settings[$key] = $stored[$key] ?? null;
        }

        return response_api(true, 200, null, ['settings' => $settings]);
    }

    public function update(Request $request)
    {
        $payload = (array) $request->input('settings', []);

        if ($payload === []) {
            // Also accept a flat body so the client may PUT {key: value} pairs.
            $payload = $request->only(array_keys(self::EDITABLE_KEYS));
        }

        $unknown = array_diff(array_keys($payload), array_keys(self::EDITABLE_KEYS));
        if ($unknown !== []) {
            return response_api(false, 422, 'Unknown setting key(s): ' . implode(', ', $unknown), empObj());
        }

        $rules = array_intersect_key(self::EDITABLE_KEYS, $payload);
        $validator = Validator::make($payload, $rules);

        if ($validator->fails()) {
            return response_api(false, 422, $validator->errors()->first(), empObj());
        }

        foreach ($validator->validated() as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'is_active' => 1,
                    'field_type' => is_numeric($value) ? 'number' : 'text',
                ]
            );
        }

        return $this->index();
    }
}
