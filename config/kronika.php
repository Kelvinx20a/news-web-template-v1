<?php

return [
    'name' => env('APP_NAME', 'KRONIKA'),
    'tagline' => 'Jurnalisme Terpercaya, Jernih, dan Mendalam',
    'features' => [
        'auth_buttons' => true,
        'registration' => true,
        'email_verification' => false,
        'language_switcher' => true,
        'hijri_date' => false,
        'market_ticker' => false,
        'dark_mode' => false,
    ],
    'ads' => ['enabled' => true],
    'live_tv_embed' => env('KRONIKA_LIVE_TV_EMBED'),
    'data_source' => env('KRONIKA_DATA_SOURCE', 'dummy'),
    'locales' => ['id', 'en', 'zh'],
    'default_locale' => 'id',
];
