<?php
/**
 * GoTogether — Application configuration (P1)
 * Path: config/app.php
 *
 * Responsibility: central, non-secret application settings (timezone, pagination,
 * upload limits, session cookie parameters). Secret DB credentials live only in
 * config/database.php which is git-ignored.
 *
 * Dependencies: none (plain array). Consumed by app/Core/App.php.
 */

return [
    // --- Identity -------------------------------------------------------
    'app_name'    => 'GoTogether',
    'app_version' => '0.1.0-P1',

    // --- Official timezone (v2.1: Africa/Cairo) -------------------------
    'timezone'    => 'Africa/Cairo',

    // --- Error display ---------------------------------------------------
    // When false: no PHP errors are shown to users; details go to storage/logs/app.log.
    // Defaults to on for the student's local XAMPP demo; the README (Phase D)
    // documents setting it to false for a production-like demonstration.
    'debug'       => true,

    // --- Pagination -------------------------------------------------------
    'per_page'    => 12,

    // --- Uploads (used from P4 onward) -------------------------------------
    'uploads' => [
        'max_bytes'   => 2 * 1024 * 1024, // 2 MB
        'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
        'allowed_ext'  => ['jpg', 'jpeg', 'png', 'webp'],
        'avatars_dir'  => 'uploads/avatars',
        'vehicles_dir' => 'uploads/vehicles',
    ],

    // --- Session hardening (used from P2 onward) --------------------------
    'session' => [
        'name'     => 'GOTOGETHER_SID',
        'lifetime' => 0,      // per-request session until browser closes
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => false,  // local HTTP exam environment; enable under HTTPS
    ],
];
