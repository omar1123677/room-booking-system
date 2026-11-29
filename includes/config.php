<?php

$dbConfig = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
    'name' => getenv('DB_NAME') ?: 'room_booking',
    'port' => (int) (getenv('DB_PORT') ?: 3308),
];
    