<?php

use App\Repositories\Eloquents\NotificationSystemEloquent;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['status' => 'ok']);
});

Route::get('/php-info', function () {
    return [
        'PHP Version' => phpversion(),
        'precision' => ini_get('precision'),
        'round(22.239999..., 2)' => round(22.239999999999998, 2),
        'number_format' => number_format(22.239999999999998, 2),
        'sprintf' => sprintf('%.2f', 22.239999999999998),
        'Actual Value' => 22.239999999999998,
    ];
});
