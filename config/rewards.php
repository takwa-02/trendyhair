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

    /*
    |--------------------------------------------------------------------------
    | Criteria for each level
    |--------------------------------------------------------------------------
    |
    | What a user must do before a level can be claimed. `completed_stages` is
    | the number of DISTINCT competition stages they must have completed — a
    | replayed stage counts once, so a stage cannot be farmed into a claim.
    |
    | Set a level to 0 to make it claimable by anyone; that is what the code
    | effectively did before these criteria existed.
    |
    */

    'criteria' => [
        'level_one' => ['completed_stages' => 1],
        'level_two' => ['completed_stages' => 3],
        'level_three' => ['completed_stages' => 5],
    ],

    /*
    |--------------------------------------------------------------------------
    | Maximum wallet redeemable on a single order
    |--------------------------------------------------------------------------
    |
    | The customer app already caps redemption at 5 KWD
    | (GAME_REDEMPTION_CAP_KD in frontend/constants.ts) and the dashboard's
    | wallet screen advertises the same rule — but nothing enforced it on the
    | server, so a modified client could spend the entire balance at once.
    |
    | null = no cap (current behaviour, unchanged). Set this to 5 to make the
    | server enforce the rule the rest of the product already assumes.
    |
    */

    'max_wallet_redemption_per_order' => env('MAX_WALLET_REDEMPTION_PER_ORDER'),

];
