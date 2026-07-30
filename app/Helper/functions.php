<?php

use App\Models\Language;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;

/**
 * Build an internal Passport token request from the current HTTP request.
 */
function passportTokenRequest(): Request
{
    return Request::create('oauth/token', 'POST', array_filter([
        'grant_type' => request('grant_type'),
        'client_id' => request('client_id'),
        'client_secret' => request('client_secret'),
        'username' => request('username', request('phone')),
        'password' => request('password'),
        'refresh_token' => request('refresh_token'),
        'scope' => request('scope', ''),
    ], fn ($value) => $value !== null && $value !== ''));
}

function settingByKey($key)
{
    $setting = \App\Models\Setting::where('key', $key)->where('is_active', 1)->first();

    if (isset($setting)) {
        if ($setting->has_translation) {
            return $setting->translation()->value;
        }

        return $setting->value;
    }

    return 0;
}
function getLanguages($is_all = null, $get_name = null)
{
    if ($is_all) {
        return Language::active()->pluck('name', 'iso')->toArray();
    } else {
        if ($get_name) {
            return Language::active()->pluck('name', 'iso')->toArray();
        } else {
            return Language::active()->pluck('iso')->toArray();
        }
    }
}

function walletTransaction($user_id, $action, $amount, $wallet_balance)
{
    $wallet_transaction = new WalletTransaction();

    $wallet_transaction->user_id = $user_id;
    $wallet_transaction->action = $action;
    $wallet_transaction->cost = $amount;
    $wallet_transaction->balance = $wallet_balance;

    $wallet_transaction->save();
}

function saveFcmToken($user, $fcmToken, $deviceId, $deviceType)
{

    if (isset($deviceType)) {
        $device = \App\Models\FcmToken::where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->first();
        if (!isset($device))
            // register device token
            $device = new \App\Models\FcmToken();
        $device->user_id = $user->id;

        if (isset($deviceId))
            $device->device_id = $deviceId;
        $device->fcm_token = $fcmToken;
        $device->type = $deviceType == 'A' ? 'android' : 'ios';
        $device->status = 'on';
        $device->save();

        return $device;
    }
    return null;
}

function deleteAllBetween($beginning, $end, $string)
{
    $beginningPos = strpos($string, $beginning);
    $endPos = strpos($string, $end);
    if ($beginningPos === false || $endPos === false) {
        return $string;
    }

    $textToDelete = substr(
        $string,
        $beginningPos,
        ($endPos + strlen($end)) - $beginningPos
    );

    return deleteAllBetween(
        $beginning,
        $end,
        str_replace(
            $textToDelete,
            '',
            $string
        )
    ); // recursion to ensure all occurrences are replaced
}

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

function getPexelsImage($item, $type = 'food')
{
    sleep(1);
    $client = new \GuzzleHttp\Client();
    $response = $client->request('GET', 'https://api.pexels.com/v1/search', [
        'query' => [
            'query' => $item . ' ' . $type,
            'per_page' => 1,
        ],
        'headers' => [
            'Authorization' => 'WetdDastycrJaVkmFX2EAWWHKAnvR1XvS13zinSnsVqlT9I99jkZ4tiq', // Replace with your API key
        ],
    ]);

    $data = json_decode($response->getBody(), true);

    if ($type == 'food') {
        $path = 'meals';
    } else {
        $path = 'restaurants';
    }
    if (!empty($data['photos'])) {
        $imageUrl = $data['photos'][0]['src']['landscape']; // Get image URL
        $imageContents = file_get_contents($imageUrl); // Fetch image data
        $imageName = time() . '.jpg'; // Unique filename
        Storage::disk('public')->put($path . '/' . $imageName, $imageContents); // Save to storage

        return $path . '/' . $imageName; // Return local URL
    }

    return asset('storage/default.jpg'); // Fallback image
}

function formatWawpChatId(string $phone, $dedupKey = null): string
{
    $phone = trim($phone);

    // لو أصلاً جايك chatId جاهز من webhook
    if (str_contains($phone, '@c.us') || str_contains($phone, '@g.us') || str_contains($phone, '@lid')) {
        return $phone;
    }

    // شيل كل شيء غير أرقام
    $digits = preg_replace('/\D+/', '', $phone);

    // لو بدأ بـ 00 (مثل 00970...) احذفها
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }

    if (str_starts_with($digits, '0')) {
        $digits =  substr($digits, 1);
    }

    // الآن صار E.164 بدون +
    return $digits . '@c.us';
}

function whatsapp($phone, $body, $dedupKey = null)
{
    $instanceId = '3A8430C0E496';
    $accessToken = 'rhS3eDMYV7goCg';

    $chatId = formatWawpChatId($phone, $dedupKey);

//    $url = "https://wawp.net/wp-json/awp/v1/send";
    $url = "https://api.wawp.net/v2/send/text";
    $response = Illuminate\Support\Facades\Http::timeout(20)->post($url, [
        'instance_id'   => $instanceId,
        'access_token'  => $accessToken,
        'chatId'        => $chatId,
        'message'       => $body,
    ]);
    return $response;
}
