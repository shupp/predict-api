<?php

/*
| This is a public, read-mostly API without credentials, so any origin may
| call any path. Laravel's default only covers api/*, which we don't use.
*/
return [
    'paths' => ['*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
