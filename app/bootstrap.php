<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('STORAGE', ROOT . '/storage');

$GLOBALS['CFG'] = require ROOT . '/config.php';
if (is_file(ROOT . '/config.local.php')) $GLOBALS['CFG'] = array_replace_recursive($GLOBALS['CFG'], require ROOT . '/config.local.php');
date_default_timezone_set(cfg('timezone'));

if (cfg('env') !== 'production') { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else ini_set('display_errors', '0');

require APP . '/lib/db.php';
require APP . '/lib/security.php';
require APP . '/lib/helpers.php';
require APP . '/lib/rbac.php';
require APP . '/lib/view.php';
require APP . '/lib/kpis.php';
require APP . '/lib/range.php';
require APP . '/lib/dash.php';
foreach (glob(APP . '/services/*.php') as $f) require $f;

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

/** Thrown by services when a business rule blocks an action; the message is safe to show the user. */
class DomainError extends RuntimeException {}

if (PHP_SAPI !== 'cli') {
    session_name('ghs360');
    session_set_cookie_params(['lifetime' => 0, 'path' => cfg('base_path') . '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    send_security_headers();
    // Idle timeout for signed-in users
    if (!empty($_SESSION['uid'])) {
        $idle = cfg('session_idle_minutes', 30) * 60;
        if (!empty($_SESSION['seen']) && time() - $_SESSION['seen'] > $idle) {
            $_SESSION = []; session_regenerate_id(true);
            $_SESSION['flash'][] = ['type' => 'info', 'msg' => 'You were signed out after a period of inactivity.'];
        }
        $_SESSION['seen'] = time();
    }
}
