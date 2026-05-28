<?php

return [

    'schedule_cron' => env('POSTIMPORTER_SCHEDULE_CRON', '0 */6 * * *'),

    'reddit' => [
        'default_queries' => [
            'condo buying',
            'condo looking budget',
            '1BR 2BR studio buy',
        ],

        'subreddits' => [
            'phinvest' => [],
            'Philippines' => [],
            'manila' => [],
        ],
    ],

    'telegram' => [
        'channels' => [
            'condoph' => [],
            'manilacondo' => [],
            'BGCForSale' => [],
        ],
    ],

    'facebook' => [
        'pages' => [],
    ],

];
