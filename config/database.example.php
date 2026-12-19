<?php
/**
 * GoTogether — Database configuration TEMPLATE
 * Path: config/database.example.php
 *
 * Copy this file to config/database.php and adjust the values for your XAMPP
 * installation. config/database.php is git-ignored and must never be committed.
 *
 * XAMPP defaults: host 127.0.0.1, port 3306, user root, empty password.
 */

return [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'database' => 'gotogether',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
    // 'false' is required for MariaDB/MySQL to use real server-side prepared statements.
    'emulate_prepares' => false,
];
