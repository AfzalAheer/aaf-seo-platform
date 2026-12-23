<?php

declare(strict_types=1);

return [
    'google' => [
        'client_id' => getenv('GOOGLE_CLIENT_ID') ?: '',
        'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
        'redirect_uri' => getenv('GOOGLE_REDIRECT_URI') ?: '',
    ],
    'facebook' => [
        'client_id' => getenv('FACEBOOK_APP_ID') ?: '',
        'client_secret' => getenv('FACEBOOK_APP_SECRET') ?: '',
        'redirect_uri' => getenv('FACEBOOK_REDIRECT_URI') ?: '',
    ],
    'twitter' => [
        'client_id' => getenv('TWITTER_CLIENT_ID') ?: '',
        'client_secret' => getenv('TWITTER_CLIENT_SECRET') ?: '',
        'redirect_uri' => getenv('TWITTER_REDIRECT_URI') ?: '',
    ],
];
