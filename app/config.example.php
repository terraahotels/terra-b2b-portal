<?php
declare(strict_types=1);

/**
 * Copy this file to app/config.php and update with your Hostinger credentials.
 */
return [
    'env'       => 'production',
    'base_url'  => 'https://partners.terraahotels.com',

    'db_host'   => '127.0.0.1',
    'db_port'   => 3306,
    'db_name'   => 'u123456789_terraa_b2b',
    'db_user'   => 'u123456789_terraa_user',
    'db_pass'   => 'YOUR_DB_PASSWORD',

    'app_key'   => 'REPLACE_WITH_64_HEX_CHAR_KEY_FROM_RANDOM_BYTES_32',

    'initial_owner_name'     => 'Terraa Admin',
    'initial_owner_email'    => 'owner@terraahotels.com',
    'initial_owner_password' => 'REPLACE_WITH_TEMPORARY_FIRST_RUN_PASSWORD',

    'root_path'    => dirname(__DIR__),
    'public_path'  => dirname(__DIR__) . '/public_html',
    'storage_path' => dirname(__DIR__) . '/storage',
    'uploads_path' => dirname(__DIR__) . '/public_html/uploads',
];
