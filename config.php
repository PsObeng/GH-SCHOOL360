<?php
/**
 * GH-SCHOOL360 configuration.
 * Secrets come from environment variables or config.local.php (denied by .htaccess, never committed).
 * School-specific policy (name, grading, fees, thresholds) lives in the `settings` table and is edited in the app.
 */

/* The test suite (tests/run.sh) works on its own database, gh_school360_test, so running it never touches the
   live demo data. Its requests carry an X-Test-DB header that must match the one-off token run.sh writes to
   storage/test-db.token, and they must come from this machine; every other request uses the live database. */
if (!function_exists('school360_test_request')) {
    function school360_test_request(): bool
    {
        if (PHP_SAPI === 'cli') return false;
        $h = (string) ($_SERVER['HTTP_X_TEST_DB'] ?? '');
        if ($h === '' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) return false;
        $f = __DIR__ . '/storage/test-db.token';
        $t = is_file($f) ? trim((string) file_get_contents($f)) : '';
        return $t !== '' && hash_equals($t, $h);
    }
}

return [
    'app_name'  => 'GH-SCHOOL360',
    'base_path' => '/school360',                 // URL prefix under Apache htdocs
    'env'       => getenv('APP_ENV') ?: 'development',
    'demo_mode' => true,                         // shows a sample-data banner and the sandbox MoMo payment page
    'timezone'  => 'Africa/Accra',

    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: (school360_test_request() ? 'gh_school360_test' : 'gh_school360'),
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
    ],
    'app_secret' => getenv('APP_SECRET') ?: 'dev-only-secret-change-me-school360-5c1d9e',

    // Session hardening
    'session_idle_minutes' => 30,

    /*
     * SMS gateway. 'log' writes to the outbox only (default, safe for demos).
     * For production set driver 'hubtel' or 'arkesel' and the credentials in config.local.php.
     */
    'sms' => [
        'driver'    => getenv('SMS_DRIVER') ?: 'log',
        'sender_id' => getenv('SMS_SENDER') ?: 'HANSUA MS',
        'api_key'   => getenv('SMS_API_KEY') ?: '',
        'client_id' => getenv('SMS_CLIENT_ID') ?: '',
        'client_secret' => getenv('SMS_CLIENT_SECRET') ?: '',
    ],
    'upload_max_bytes' => 4 * 1024 * 1024,
];
