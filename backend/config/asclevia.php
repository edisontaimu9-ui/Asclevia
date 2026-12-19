<?php

return [
    'name' => 'Asclevia',
    'tagline' => 'Smarter Practice. Better Care.',
    'api_version' => 'v1',
    'version' => '0.1.0',

    // API tokens expire after this many minutes (default 12 hours).
    'token_expiration_minutes' => (int) env('TOKEN_EXPIRATION_MINUTES', 720),
];
