<?php

$demo = env('APP_ENV') === 'local' && env('DB_CONNECTION') === 'sqlite'
    && basename(str_replace('\\', '/', (string) env('DB_DATABASE'))) === 'iscp-expo.sqlite';

return [
    'ready_stock' => env('ISCP_READY_DP', $demo ? 0 : null),
    'custom' => env('ISCP_CUSTOM_DP', $demo ? 50 : null),
];
