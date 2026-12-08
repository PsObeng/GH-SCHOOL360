<?php
/**
 * GH-SCHOOL360 front controller.
 *   /            public school website (home, admissions, online application, fees, news, events, verify)
 *   /portal      parent & pupil portal (results, attendance, fees + MoMo payment, homework, consents)
 *   /app         staff webapp (all management modules, role-scoped)
 *   /print/...   printable documents (report cards, receipts, invoices, ID cards, transfer certificate)
 */
require __DIR__ . '/app/bootstrap.php';
foreach (glob(APP . '/controllers/*.php') as $f) require $f;

$routes = [
    // ---------- Public website ----------
    'GET /'                         => 'pub_home',
    'GET /about'                    => 'pub_about',
    'GET /academics'                => 'pub_academics',
    'GET /admissions'               => 'pub_admissions',
    'GET /apply'                    => 'pub_apply',
    'POST /apply'                   => 'pub_apply',
    'GET /apply/status'             => 'pub_apply_status',
    'GET /fees'                     => 'pub_fees',
    'GET /news'                     => 'pub_news',
    'GET /news/([a-z0-9-]+)'        => 'pub_post',
    'GET /calendar'                 => 'pub_calendar',
    'GET /contact'                  => 'pub_contact',
    'POST /contact'                 => 'pub_contact',
    'GET /verify'                   => 'pub_verify',
    'GET /privacy'                  => 'pub_privacy',
    'GET /login'                    => 'auth_login',
    'POST /login'                   => 'auth_login',
    'POST /logout'                  => 'auth_logout',
    'GET /account/password'         => 'auth_password',
    'POST /account/password'        => 'auth_password',

    // ---------- Parent / pupil portal ----------
    'GET /portal'                   => 'portal_home',
    'GET /portal/child/(\d+)'       => 'portal_child',
    'POST /portal/child/(\d+)'      => 'portal_child',
    'GET /pay/sandbox/([a-f0-9]{32})'  => 'portal_sandbox',
    'POST /pay/sandbox/([a-f0-9]{32})' => 'portal_sandbox',

    // ---------- Staff webapp ----------
    'GET /app'                      => 'app_dashboard',
    'GET /app/([a-z]+)'             => 'app_page',
    'POST /app/([a-z]+)'            => 'app_page',
    'GET /app/([a-z]+)/(\d+)'       => 'app_page',
    'POST /app/([a-z]+)/(\d+)'      => 'app_page',

    // ---------- Printables ----------
    'GET /print/([a-z]+)'           => 'print_doc',
    'GET /print/([a-z]+)/(\d+)'     => 'print_doc',

    // ---------- JSON ----------
    'GET /api/pupils'               => 'api_pupils',
    'GET /api/health'               => 'api_health',
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = cfg('base_path');
if ($base && str_starts_with($path, $base)) $path = substr($path, strlen($base));
$path = '/' . trim($path, '/');
if ($path === '/index.php') $path = '/';

try {
    foreach ($routes as $pattern => $handler) {
        [$m, $p] = explode(' ', $pattern, 2);
        if ($m !== $method) continue;
        if (preg_match('#^' . $p . '$#', $path, $mm)) {
            array_shift($mm);
            if ($method === 'POST') csrf_check();
            $handler(...$mm);
            exit;
        }
    }
    not_found();
} catch (DomainError $e) {
    flash('error', $e->getMessage());
    back();
} catch (Throwable $e) {
    error_log('[school360] ' . $e);
    http_response_code(500);
    $detail = cfg('env') !== 'production' ? $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : null;
    render('public/message', ['title' => 'Something went wrong', 'msg' => 'An unexpected error occurred. The school office has been notified in the error log.', 'detail' => $detail]);
}
