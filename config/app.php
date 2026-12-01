<?php
declare(strict_types=1);

return [
    'name' => getenv('APP_NAME') ?: 'FORJA HOSTING',
    'env' => getenv('APP_ENV') ?: 'production',
    'url' => getenv('APP_URL') ?: 'http://localhost',
    'key' => getenv('APP_KEY') ?: 'change-this-in-production',
    'control_plane_url' => getenv('CONTROL_PLANE_URL') ?: 'http://control-plane:8080',
    'control_plane_token' => getenv('CONTROL_PLANE_TOKEN') ?: '',
];
