<?php
/** Security primitives: headers, CSRF, escaping, tokens, login throttling, tamper-evident audit chain. */

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; script-src 'self'; style-src 'self' 'unsafe-inline'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(403); // Apache maps the non-standard 419 to 500
        exit('Your session has expired or the form was changed. Please go back, refresh the page and try again.');
    }
}

/** Unambiguous code (no 0/O/1/I) — used for report-card verification codes. */
function make_code(int $len = 10): string
{
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $a[random_int(0, 31)];
    return $s;
}

function client_ip_hash(): string
{
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'cli') . cfg('app_secret'));
}

/** Ghana numbers kept in local 10-digit form: 0XX XXX XXXX (MTN 024/054/055/059/025/053, Telecel 020/050, AT 026/056/027/057). */
function norm_phone(?string $p): string
{
    $d = preg_replace('/\D+/', '', (string) $p);
    if (strlen($d) === 12 && str_starts_with($d, '233')) $d = '0' . substr($d, 3);
    if (strlen($d) === 9) $d = '0' . $d;
    return $d;
}

function phone_ok(?string $p): bool
{
    return (bool) preg_match('/^0(2[0-9]|5[0-9])\d{7}$/', norm_phone($p));
}

function phone_fmt(?string $p): string
{
    $s = norm_phone($p);
    return strlen($s) === 10 ? substr($s, 0, 3) . ' ' . substr($s, 3, 3) . ' ' . substr($s, 6) : (string) $p;
}

function gps_ok(?string $g): bool
{
    return !$g || (bool) preg_match('/^[A-Z]{2}-\d{3,4}-\d{3,5}$/', strtoupper($g));
}

/** 5 failed attempts per username or 20 per IP within 15 minutes. */
function login_throttled(string $identifier): bool
{
    $ih = hash('sha256', strtolower($identifier));
    $f1 = (int) val("SELECT COUNT(*) FROM login_attempts WHERE identifier_hash=? AND success=0 AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$ih]);
    $f2 = (int) val("SELECT COUNT(*) FROM login_attempts WHERE ip_hash=? AND success=0 AND attempted_at > NOW() - INTERVAL 15 MINUTE", [client_ip_hash()]);
    return $f1 >= 5 || $f2 >= 20;
}

function record_login_attempt(string $identifier, bool $ok): void
{
    insert('login_attempts', ['identifier_hash' => hash('sha256', strtolower($identifier)), 'ip_hash' => client_ip_hash(), 'success' => $ok ? 1 : 0]);
}

function rate_limit(string $bucket, int $max, int $seconds): bool
{
    $now = time(); $k = 'rl_' . $bucket;
    $w = $_SESSION[$k] ?? ['start' => $now, 'n' => 0];
    if ($now - $w['start'] > $seconds) $w = ['start' => $now, 'n' => 0];
    $w['n']++; $_SESSION[$k] = $w;
    return $w['n'] <= $max;
}

/** Append-only, hash-chained audit log. Any edit or deletion breaks the chain and shows on the Audit page. */
function audit(string $action, string $entity, $entityId = null, ?array $before = null, ?array $after = null, ?string $reason = null): void
{
    $u = current_user();
    $prev = val('SELECT hash FROM audit_events ORDER BY id DESC LIMIT 1') ?: str_repeat('0', 64);
    $at = date('Y-m-d H:i:s');
    $actor = $u ? $u['name'] . ' (' . role_name($u['role']) . ')' : 'system / public';
    $b = $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null;
    $a = $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null;
    $payload = json_encode([$u['id'] ?? null, $action, $entity, (string) $entityId, $reason, $b, $a, $at, $prev]);
    insert('audit_events', [
        'user_id' => $u['id'] ?? null, 'actor' => $actor, 'action' => $action, 'entity' => $entity,
        'entity_id' => $entityId === null ? null : (string) $entityId, 'reason' => $reason, 'before_json' => $b, 'after_json' => $a,
        'ip_hash' => PHP_SAPI === 'cli' ? null : client_ip_hash(), 'prev_hash' => $prev, 'hash' => hash('sha256', $payload), 'occurred_at' => $at,
    ]);
}

function audit_verify_chain(): array
{
    $prev = str_repeat('0', 64); $n = 0;
    foreach (rows('SELECT id, user_id, action, entity, entity_id, reason, before_json, after_json, occurred_at, prev_hash, hash FROM audit_events ORDER BY id') as $r) {
        $payload = json_encode([$r['user_id'] === null ? null : (int) $r['user_id'], $r['action'], $r['entity'], (string) $r['entity_id'], $r['reason'], $r['before_json'], $r['after_json'], $r['occurred_at'], $prev]);
        if ($r['prev_hash'] !== $prev || !hash_equals($r['hash'], hash('sha256', $payload))) return [false, $n, (int) $r['id']];
        $prev = $r['hash']; $n++;
    }
    return [true, $n, null];
}
