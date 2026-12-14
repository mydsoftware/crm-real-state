<?php
declare(strict_types=1);
/*
 * Copy this file to config.php and enter your hosting MySQL credentials.
 * Keep config.php private; .htaccess blocks direct access.
 */
return [
    'db_host' => 'localhost',
    'db_name' => 'YOUR_DATABASE_NAME',
    'db_user' => 'YOUR_DATABASE_USER',
    'db_pass' => 'YOUR_DATABASE_PASSWORD',
    'upload_dir' => dirname(__DIR__) . '/uploads',
    'upload_url' => '../uploads',
];
