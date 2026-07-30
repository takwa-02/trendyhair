<?php

function generateVerificationCode($digits = 6)
{
    if (app()->environment('local'))
        return '1234';

    $i = 0; //counter
    $pin = ""; //our default pin is blank.
    while ($i < $digits) {
        //generate a random number between 0 and 9.
        if ($i == 0) {
            $pin .= mt_rand(1, 9);
        } else {
            $pin .= mt_rand(0, 9);
        }

        $i++;
    }
    return $pin;
}

function empObj()
{
    return new stdClass();
}

function version_api()
{
    return '/v1';
}

function namespace_api()
{
    return 'Api';
}

function admin_url($path = null)
{
    return isset($path) ? 'admin/' . $path : 'admin';
}

function authAdmin()
{
    if (auth()->guard('admin')->check()) {
        return auth()->guard('admin')->user();
    }

    return null;
}

function authAdminId()
{
    if (auth()->guard('admin')->check()) {
        return auth()->guard('admin')->user()->id;
    }

    return null;
}

function authApi()
{
    if (auth()->guard('api')->check()) {
        return auth()->guard('api')->user();
    }

    return null;
}

function authApiId()
{
    if (auth()->guard('api')->check()) {
        return auth()->guard('api')->user()->id;
    }

    return null;
}

function timezone()
{
    // FIXME validate timezone first
    $headerTimezone = request()->header('timezone');

    return $headerTimezone ?? config('app.timezone');
    /**
     * TODO Validate timezone
     * $allowedTimezones = [];
     * if(array_key_exists($headerTimezone, $allowedTimezones)){
     * return $headerTimezone;
     * }
     *
     * return 'UTC';
     */
}

function currentLang()
{
    // FIXME validate lang first
    return request()->header('lang') ?? 'en';
}


function generateUserNameUnique($username)
{
    if (!isset($username)) {
        $username = strtolower(generateRandomString(5));
    }
    $username = strtolower($username) . strtolower(generateRandomString(4));

    return $username;
}

function generateRandomString($length = 10)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }

    return $randomString;
}

function notFoundImage()
{
    return 'http://www.pentars.com/wp-content/plugins/lightbox/images/No-image-found.jpg';
}

function modals($page)
{
    return 'admin.modals.' . $page;
}

function dashboard()
{
    return 'Dashboard';
}

function admin_vw()
{
    return 'admin';
}

function admin_page_vw($page)
{
    return 'admin.' . $page;
}

function upload_url()
{
    return base_path() . '/assets/upload';
}

function upload_assets()
{
    return url('/assets/upload');
}

function storage_public($path)
{
    return (isset($path)) ? url('/storage/' . $path) : null;
}

function admin_dashboard_url()
{
    return '/admin/dashboard';
}

function admin_admin_url()
{
    return '/admin/admins';
}

function myFilter($var)
{
    return ($var !== null && $var !== false && $var !== '');
}

function objectFilter($item1)
{
    if (is_array(json_decode(json_encode(json_decode($item1))))) {
        $element = array_map('valueFilter', json_decode(json_encode(json_decode($item1)), true));
    } else {
        $element = null;
    }

    return $element;
}

function valueFilter($item1)
{
    return array_values($item1)[0];
}

function objectCountFilter($item1)
{
    if (is_array(json_decode(json_encode(json_decode($item1)), true))) {
        return count(json_decode(json_encode(json_decode($item1)), true));
    } else {
        return 0;
    }
}

function getVersionAssets()
{
    return env('VERSION_ASSETS');
}


function assets($folder)
{
    return url('assets/' . $folder);
}

function assets_url()
{
    return url('assets');
}

function public_url()
{
    return url('public/');
}

function __admin_lang($key, $data = [])
{
    return __(admin_lang() . '.' . $key, $data);
}

function cpanel_vw($page)
{
    return 'cpanel.' . $page;
}

function admin_layout_vw()
{
    return 'admin.layout';
}

function admin_settings_vw()
{
    return 'admin.settings';
}

function admin_influencers_vw()
{
    return 'admin.influencers';
}

function admin_notifications_vw()
{
    return 'admin.notifications';
}

function admin_notifications_url()
{
    return '/admin/notifications';
}

function admin_lang()
{
    return 'admin';
}

function notification_action_trans()
{
    return 'app.notification-action';
}

function message($status_code)
{
    switch ($status_code) {
        case 200:
            return __('app.success');
        case 400:
            return __('app.error');
        case 401:
            return __('app.invalid_token');
        case 404:
            return __('app.error');
        case 422:
            return __('app.error'); //'Client input error.';
        case 500:
            return __('app.error'); //'Something went wrong. Please try again later.';
    }

    return 'Sorry! You do not have permission.';
}

function response_api(
    $status,
    $statusCode,
    $message = null,
    $object = null,
    $page_count = null,
    $page = null,
    $count = null,
    $errors = null,
    $another_data = null,
    $cart_items_count = null,
    $another_data_items = null
) {
    $message = $message ?? message($statusCode);
    $error = ['status' => false, 'statusCode' => $statusCode, 'message' => $message];
    $success = ['status' => true, 'statusCode' => $statusCode, 'message' => $message];

    if (!$status == 200) {
        $errorLogMessage = "response_api received a non-200 response.";

        if ($message) {
            $errorLogMessage .= 'with the message: ' . $message;
        } else {
            $errorLogMessage .= ' no `message` provided.';
        }
        // Log::warning($errorLogMessage);
    }

    if ($status && isset($object)) {
        if (isset($page_count) && isset($page)) {
            $success['items'] = [
                'data' => $object,
                'total_pages' => $page_count,
                'current_page' => $page + 1,
                'total_records' => $count,
            ];
            if (isset($another_data_items)) {
                foreach ($another_data_items as $key => $another_data_item) {
                    $success['items'][$key] = $another_data_item;
                }
                //                $success['items'] = $another_data_items;
                //                $success['items']['cash_received'] = $another_data_items;
            }
            if (isset($cart_items_count)) {
                $success['items'] = [
                    'data' => $object,
                    'cart_items_count' => $cart_items_count,
                    'total_pages' => $page_count,
                    'current_page' => $page + 1,
                    'total_records' => $count,
                ];
            }
        } else {
            $success['items'] = $object;

            if (isset($cart_items_count)) {
                $success['items'] = ['data' => $object, 'cart_items_count' => $cart_items_count];
            }
        }
    } elseif (!$status && isset($errors)) {
        $error['errors'] = $errors;
    } elseif (isset($object) || (is_array($object) && empty($object))) {
        $error['items'] = $object;
    } else {
        $success['items'] = null;
    }

    if (isset($another_data)) {
        foreach ($another_data as $key => $value) {
            $success[$key] = $value;
        }
    }

    $response = ($status) ? $success : $error;

    //    $response['post_data'] = request()->all();
    return response()->json($response);
}


function iconSVG($key)
{
    $lists = [
        'dashboard' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <rect fill="#464852" opacity="0.3" x="13" y="4" width="3"
                                    height="16" rx="1.5" />
                                <rect fill="#464852" x="8" y="9" width="3" height="11"
                                    rx="1.5" />
                                <rect fill="#464852" x="18" y="11" width="3" height="9"
                                    rx="1.5" />
                                <rect fill="#464852" x="3" y="13" width="3" height="7"
                                    rx="1.5" />
                            </g>
                        </svg>',
        'admin' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                        width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                        <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                            <rect x="0" y="0" width="24" height="24" />
                            <path
                                d="M4,4 L11.6314229,2.5691082 C11.8750185,2.52343403 12.1249815,2.52343403 12.3685771,2.5691082 L20,4 L20,13.2830094 C20,16.2173861 18.4883464,18.9447835 16,20.5 L12.5299989,22.6687507 C12.2057287,22.8714196 11.7942713,22.8714196 11.4700011,22.6687507 L8,20.5 C5.51165358,18.9447835 4,16.2173861 4,13.2830094 L4,4 Z"
                                fill="#464852" opacity="0.3" />
                            <path
                                d="M12,11 C10.8954305,11 10,10.1045695 10,9 C10,7.8954305 10.8954305,7 12,7 C13.1045695,7 14,7.8954305 14,9 C14,10.1045695 13.1045695,11 12,11 Z"
                                fill="#464852" opacity="0.3" />
                            <path
                                d="M7.00036205,16.4995035 C7.21569918,13.5165724 9.36772908,12 11.9907452,12 C14.6506758,12 16.8360465,13.4332455 16.9988413,16.5 C17.0053266,16.6221713 16.9988413,17 16.5815,17 C14.5228466,17 11.463736,17 7.4041679,17 C7.26484009,17 6.98863236,16.6619875 7.00036205,16.4995035 Z"
                                fill="#464852" opacity="0.3" />
                        </g>
                    </svg>',
        'influencer' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <polygon points="0 0 24 0 24 24 0 24" />
                                <path
                                    d="M18,14 C16.3431458,14 15,12.6568542 15,11 C15,9.34314575 16.3431458,8 18,8 C19.6568542,8 21,9.34314575 21,11 C21,12.6568542 19.6568542,14 18,14 Z M9,11 C6.790861,11 5,9.209139 5,7 C5,4.790861 6.790861,3 9,3 C11.209139,3 13,4.790861 13,7 C13,9.209139 11.209139,11 9,11 Z"
                                    fill="#464852" fill-rule="nonzero" opacity="0.3" />
                                <path
                                    d="M17.6011961,15.0006174 C21.0077043,15.0378534 23.7891749,16.7601418 23.9984937,20.4 C24.0069246,20.5466056 23.9984937,21 23.4559499,21 L19.6,21 C19.6,18.7490654 18.8562935,16.6718327 17.6011961,15.0006174 Z M0.00065168429,20.1992055 C0.388258525,15.4265159 4.26191235,13 8.98334134,13 C13.7712164,13 17.7048837,15.2931929 17.9979143,20.2 C18.0095879,20.3954741 17.9979143,21 17.2466999,21 C13.541124,21 8.03472472,21 0.727502227,21 C0.476712155,21 -0.0204617505,20.45918 0.00065168429,20.1992055 Z"
                                    fill="#464852" fill-rule="nonzero" />
                            </g>
                        </svg>',
        'farms' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                <rect x="0" y="0" width="24" height="24"/>
                <path d="M5,18 L19,18 C19.5522847,18 20,18.4477153 20,19 C20,19.5522847 19.5522847,20 19,20 L5,20 C4.44771525,20 4,19.5522847 4,19 C4,18.4477153 4.44771525,18 5,18 Z M5,5 L19,5 C19.5522847,5 20,5.44771525 20,6 C20,6.55228475 19.5522847,7 19,7 L5,7 C4.44771525,7 4,6.55228475 4,6 C4,5.44771525 4.44771525,5 5,5 Z" fill="#464852"/>
                <rect fill="#464852" opacity="0.3" x="5" y="9" width="14" height="2" rx="1"/>
                <rect fill="#464852" opacity="0.3" x="5" y="13" width="14" height="2" rx="1"/>
                <path d="M9.79289322,2.79289322 C10.1834175,2.40236893 10.8165825,2.40236893 11.2071068,2.79289322 C11.5976311,3.18341751 11.5976311,3.81658249 11.2071068,4.20710678 L8.20710678,7.20710678 C7.81658249,7.59763107 7.18341751,7.59763107 6.79289322,7.20710678 L3.79289322,4.20710678 C3.40236893,3.81658249 3.40236893,3.18341751 3.79289322,2.79289322 C4.18341751,2.40236893 4.81658249,2.40236893 5.20710678,2.79289322 L7.5,5.08578644 L9.79289322,2.79289322 Z" fill="#464852" fill-rule="nonzero"/>
            </g>
        </svg>',
        'cattles' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" style="fill: #464852 !important;">
        <path d="M96 288L96 480C96 497.7 110.3 512 128 512L160 512C177.7 512 192 497.7 192 480L192 391.8C201.9 398.4 212.6 403.8 224 407.9L224 432.1C224 440.9 231.2 448.1 240
        448.1C248.8 448.1 256 440.9 256 432.1L256 415.2C261.3 415.8 266.6 416.1 272 416.1C277.4 416.1 282.7 415.8 288 415.2L288 432.1C288 440.9 295.2 448.1 304
        448.1C312.8 448.1 320 440.9 320 432.1L320 407.9C331.4 403.9 342.1 398.5 352 391.8L352 480C352 497.7 366.3 512 384 512L416 512C433.7 512 448 497.7
        448 480L448 320L480 352L480 401.5C480 411 482.8 420.2 488.1 428.1L530 491C538.8 504.1 553.5 512 569.3 512C591.8 512 611.2 496.1 615.6 474L635.9
        372.4C638.5 359.4 635.6 345.9 627.9 335.1L624 329.6L624 248C624 234.7 613.3 224 600 224C586.7 224 576 234.7 576 248L576 262.4L523.1 188.3C496
        150.5 452.4 128 405.9 128L144 128C77.7 128 24 181.7 24 248L24 302C9.4 313.8 0 331.8 0 352L0 369.6C0 377.6 6.4 384 14.4 384C46.2 384 72 358.2
        72 326.4L72 248C72 223.7 84.1 202.2 102.5 189.1C98.3 199.9 96 211.7 96 224L96 288zM560 400C560 391.2 567.2 384 576 384C584.8 384 592 391.2
        592 400C592 408.8 584.8 416 576 416C567.2 416 560 408.8 560 400zM166.6 230.6C162.4 226.4 160 220.6 160 214.6C160 202.1 170.1 192 182.6
        192L361.3 192C373.8 192 383.9 202.1 383.9 214.6C383.9 220.6 381.5 226.4 377.3 230.6L353.9 254C332.2 275.8 302.7 288 272 288C241.3 288
        211.8 275.8 190.1 254.1L166.7 230.7z"/></svg>',
        'wallet_transactions' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                <rect x="0" y="0" width="24" height="24"/>
                <path d="M5,3 L6,3 C6.55228475,3 7,3.44771525 7,4 L7,20 C7,20.5522847 6.55228475,21 6,21 L5,21 C4.44771525,21 4,20.5522847 4,20 L4,4 C4,3.44771525 4.44771525,3 5,3 Z M10,3 L11,3 C11.5522847,3 12,3.44771525 12,4 L12,20 C12,20.5522847 11.5522847,21 11,21 L10,21 C9.44771525,21 9,20.5522847 9,20 L9,4 C9,3.44771525 9.44771525,3 10,3 Z" fill="#464852"/>
                <rect fill="#464852" opacity="0.3" transform="translate(17.825568, 11.945519) rotate(-19.000000) translate(-17.825568, -11.945519)" x="16.3255682" y="2.94551858" width="3" height="18" rx="1"/>
            </g>
        </svg>',

        'notifications' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>',

        'contact-us' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <path
                                    d="M11.914857,14.1427403 L14.1188827,11.9387145 C14.7276032,11.329994 14.8785122,10.4000511 14.4935235,9.63007378 L14.3686433,9.38031323 C13.9836546,8.61033591 14.1345636,7.680393 14.7432841,7.07167248 L17.4760882,4.33886839 C17.6713503,4.14360624 17.9879328,4.14360624 18.183195,4.33886839 C18.2211956,4.37686904 18.2528214,4.42074752 18.2768552,4.46881498 L19.3808309,6.67676638 C20.2253855,8.3658756 19.8943345,10.4059034 18.5589765,11.7412615 L12.560151,17.740087 C11.1066115,19.1936265 8.95659008,19.7011777 7.00646221,19.0511351 L4.5919826,18.2463085 C4.33001094,18.1589846 4.18843095,17.8758246 4.27575484,17.613853 C4.30030124,17.5402138 4.34165566,17.4733009 4.39654309,17.4184135 L7.04781491,14.7671417 C7.65653544,14.1584211 8.58647835,14.0075122 9.35645567,14.3925008 L9.60621621,14.5173811 C10.3761935,14.9023698 11.3061364,14.7514608 11.914857,14.1427403 Z"
                                    fill="#464852" />
                            </g>
                        </svg>',
        'about-us' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <circle fill="#464852" opacity="0.3" cx="12" cy="12"
                                    r="10" />
                                <rect fill="#464852" x="11" y="10" width="2"
                                    height="7" rx="1" />
                                <rect fill="#464852" x="11" y="7" width="2"
                                    height="2" rx="1" />
                            </g>
                        </svg>',
        'setting' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <path
                                    d="M18.6225,9.75 L18.75,9.75 C19.9926407,9.75 21,10.7573593 21,12 C21,13.2426407 19.9926407,14.25 18.75,14.25 L18.6854912,14.249994 C18.4911876,14.250769 18.3158978,14.366855 18.2393549,14.5454486 C18.1556809,14.7351461 18.1942911,14.948087 18.3278301,15.0846699 L18.372535,15.129375 C18.7950334,15.5514036 19.03243,16.1240792 19.03243,16.72125 C19.03243,17.3184208 18.7950334,17.8910964 18.373125,18.312535 C17.9510964,18.7350334 17.3784208,18.97243 16.78125,18.97243 C16.1840792,18.97243 15.6114036,18.7350334 15.1896699,18.3128301 L15.1505513,18.2736469 C15.008087,18.1342911 14.7951461,18.0956809 14.6054486,18.1793549 C14.426855,18.2558978 14.310769,18.4311876 14.31,18.6225 L14.31,18.75 C14.31,19.9926407 13.3026407,21 12.06,21 C10.8173593,21 9.81,19.9926407 9.81,18.75 C9.80552409,18.4999185 9.67898539,18.3229986 9.44717599,18.2361469 C9.26485393,18.1556809 9.05191298,18.1942911 8.91533009,18.3278301 L8.870625,18.372535 C8.44859642,18.7950334 7.87592081,19.03243 7.27875,19.03243 C6.68157919,19.03243 6.10890358,18.7950334 5.68746499,18.373125 C5.26496665,17.9510964 5.02757002,17.3784208 5.02757002,16.78125 C5.02757002,16.1840792 5.26496665,15.6114036 5.68716991,15.1896699 L5.72635306,15.1505513 C5.86570889,15.008087 5.90431906,14.7951461 5.82064513,14.6054486 C5.74410223,14.426855 5.56881236,14.310769 5.3775,14.31 L5.25,14.31 C4.00735931,14.31 3,13.3026407 3,12.06 C3,10.8173593 4.00735931,9.81 5.25,9.81 C5.50008154,9.80552409 5.67700139,9.67898539 5.76385306,9.44717599 C5.84431906,9.26485393 5.80570889,9.05191298 5.67216991,8.91533009 L5.62746499,8.870625 C5.20496665,8.44859642 4.96757002,7.87592081 4.96757002,7.27875 C4.96757002,6.68157919 5.20496665,6.10890358 5.626875,5.68746499 C6.04890358,5.26496665 6.62157919,5.02757002 7.21875,5.02757002 C7.81592081,5.02757002 8.38859642,5.26496665 8.81033009,5.68716991 L8.84944872,5.72635306 C8.99191298,5.86570889 9.20485393,5.90431906 9.38717599,5.82385306 L9.49484664,5.80114977 C9.65041313,5.71688974 9.7492905,5.55401473 9.75,5.3775 L9.75,5.25 C9.75,4.00735931 10.7573593,3 12,3 C13.2426407,3 14.25,4.00735931 14.25,5.25 L14.249994,5.31450877 C14.250769,5.50881236 14.366855,5.68410223 14.552824,5.76385306 C14.7351461,5.84431906 14.948087,5.80570889 15.0846699,5.67216991 L15.129375,5.62746499 C15.5514036,5.20496665 16.1240792,4.96757002 16.72125,4.96757002 C17.3184208,4.96757002 17.8910964,5.20496665 18.312535,5.626875 C18.7350334,6.04890358 18.97243,6.62157919 18.97243,7.21875 C18.97243,7.81592081 18.7350334,8.38859642 18.3128301,8.81033009 L18.2736469,8.84944872 C18.1342911,8.99191298 18.0956809,9.20485393 18.1761469,9.38717599 L18.1988502,9.49484664 C18.2831103,9.65041313 18.4459853,9.7492905 18.6225,9.75 Z"
                                    fill="#464852" fill-rule="nonzero" opacity="0.3" />
                                <path
                                    d="M12,15 C13.6568542,15 15,13.6568542 15,12 C15,10.3431458 13.6568542,9 12,9 C10.3431458,9 9,10.3431458 9,12 C9,13.6568542 10.3431458,15 12,15 Z"
                                    fill="#464852" />
                            </g>
                        </svg>',
        'constant' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect opacity="0.200000003" x="0" y="0" width="24"
                                    height="24" />
                                <path
                                    d="M4.5,7 L9.5,7 C10.3284271,7 11,7.67157288 11,8.5 C11,9.32842712 10.3284271,10 9.5,10 L4.5,10 C3.67157288,10 3,9.32842712 3,8.5 C3,7.67157288 3.67157288,7 4.5,7 Z M13.5,15 L18.5,15 C19.3284271,15 20,15.6715729 20,16.5 C20,17.3284271 19.3284271,18 18.5,18 L13.5,18 C12.6715729,18 12,17.3284271 12,16.5 C12,15.6715729 12.6715729,15 13.5,15 Z"
                                    fill="#464852" opacity="0.3" />
                                <path
                                    d="M17,11 C15.3431458,11 14,9.65685425 14,8 C14,6.34314575 15.3431458,5 17,5 C18.6568542,5 20,6.34314575 20,8 C20,9.65685425 18.6568542,11 17,11 Z M6,19 C4.34314575,19 3,17.6568542 3,16 C3,14.3431458 4.34314575,13 6,13 C7.65685425,13 9,14.3431458 9,16 C9,17.6568542 7.65685425,19 6,19 Z"
                                    fill="#464852" />
                            </g>
                        </svg>',
        'reports' => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                            width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect opacity="0.200000003" x="0" y="0" width="24"
                                    height="24" />
                                <path
                                    d="M4.5,7 L9.5,7 C10.3284271,7 11,7.67157288 11,8.5 C11,9.32842712 10.3284271,10 9.5,10 L4.5,10 C3.67157288,10 3,9.32842712 3,8.5 C3,7.67157288 3.67157288,7 4.5,7 Z M13.5,15 L18.5,15 C19.3284271,15 20,15.6715729 20,16.5 C20,17.3284271 19.3284271,18 18.5,18 L13.5,18 C12.6715729,18 12,17.3284271 12,16.5 C12,15.6715729 12.6715729,15 13.5,15 Z"
                                    fill="#464852" opacity="0.3" />
                                <path
                                    d="M17,11 C15.3431458,11 14,9.65685425 14,8 C14,6.34314575 15.3431458,5 17,5 C18.6568542,5 20,6.34314575 20,8 C20,9.65685425 18.6568542,11 17,11 Z M6,19 C4.34314575,19 3,17.6568542 3,16 C3,14.3431458 4.34314575,13 6,13 C7.65685425,13 9,14.3431458 9,16 C9,17.6568542 7.65685425,19 6,19 Z"
                                    fill="#464852" />
                            </g>
                        </svg>',
        'website' => '<svg xmlns="http://www.w3.org/2000/svg"
                        xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px"
                        viewBox="0 0 24 24" version="1.1">
                        <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                            <rect x="0" y="0" width="24" height="24" />
                            <rect fill="#464852" opacity="0.3" x="2" y="6"
                                width="21" height="12" rx="6" />
                            <circle fill="#464852" cx="17" cy="12"
                                r="4" />
                        </g>
                    </svg>',
        'daily_income' => '<i class="fas fa-dollar-sign fs-1x"></i>',
        'sales' => '<i class="fas fa-dollar-sign fs-1x"></i>',
    ];

    return $lists[$key] ?? 'menu-bullet menu-bullet-line';
}

function postCUrl($url, $parameters)
{
    // create curl resource
    $ch = curl_init();

    // set url
    curl_setopt($ch, CURLOPT_URL, $url);

    //return the transfer as a string
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

    curl_setopt($ch, CURLOPT_POST, true);

    curl_setopt($ch, CURLOPT_POSTFIELDS, $parameters);

    // $output contains the output string
    $output = curl_exec($ch);

    $output = json_decode($output, true);

    // close curl resource to free up system resources
    curl_close($ch);

    return $output;
}

function max_pagination($record = 10.0)
{
    return $record;
}

function page_count($num_object, $page_size)
{
    return ceil($num_object / (doubleval($page_size)));
}

function storageUrl($link)
{
    if (!isset($link)) return null;
    $link = trim((string) $link);
    if ($link === '') return null;

    if (preg_match('/^https?:\/\//i', $link)) {
        return $link;
    }

    $defaultDesk = config('filesystems.default');
    $baseUrl = rtrim((string) config('filesystems.disks.' . $defaultDesk . '.url'), '/');

    return $baseUrl . '/' . ltrim($link, '/');
}
