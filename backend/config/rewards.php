<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Claimable reward levels
    |--------------------------------------------------------------------------
    |
    | Maps a claimable level key to the wallet amount credited when the user
    | claims it. Only keys listed here are accepted by the claim endpoint —
    | anything else fails validation, so adding a level is a config change.
    |
    | Each level may be claimed at most once per user; this is enforced by a
    | unique index on (user_id, level) in the reward_claims table.
    |
    */

    'levels' => [
        'level_one' => 10,
        'level_two' => 20,
        'level_three' => 30,
    ],

];
