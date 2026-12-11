<?php
// XAMPP defaults. Override with PREVERIX_DB_* environment variables if needed.
return [
    'host' => getenv('PREVERIX_DB_HOST') ?: '127.0.0.1',
    'database' => getenv('PREVERIX_DB_NAME') ?: 'preverix',
    'username' => getenv('PREVERIX_DB_USER') ?: 'root',
    'password' => getenv('PREVERIX_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
