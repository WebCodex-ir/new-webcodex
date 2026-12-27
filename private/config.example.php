<?php
// Copy to config.php outside the document root. Use a unique random installation key.
return [
    'dsn' => 'mysql:host=localhost;dbname=CPANEL_DATABASE;charset=utf8mb4',
    'user' => 'CPANEL_USER',
    'password' => '',
    'setup' => '',
    'base_url' => 'https://webcodex.ir', // No trailing slash. Use the staging URL while testing.
    'indexable' => false, // Enable only after replacing sample content and confirming the canonical URL.
    'sample_notice' => true, // Keep the preview labels until all sample content is removed.
    'media_origins' => [], // Optional: ['https://cdn.example.com'] without trailing slash.
    'analytics' => true, // Session-level traffic measurements.
    'ip_mode' => 'masked', // 'off', 'masked', or 'full' only with suitable privacy notice.
    'local' => false,
];
