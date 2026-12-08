<?php
/** General helpers: URLs, input, flash, formatting, school lookups. */

function url(string $path = ''): string { return cfg('base_path') . '/' . ltrim($path, '/'); }

function asset(string $path): string
{
    $f = ROOT . '/assets/' . $path;
    return url('assets/' . $path) . '?v=' . (is_file($f) ? filemtime($f) : 1);
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(string $fallback = 'app'): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) { header('Location: ' . $ref); exit; }
    redirect($fallback);
}

function input(string $k, $default = null)
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}
function input_int(string $k, int $default = 0): int { $v = input($k); return is_numeric($v) ? (int) $v : $default; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

/** Cedi amount typed by a user → pesewas. Null when blank/invalid. */
function to_p($v): ?int
{
    if ($v === null || $v === '') return null;
    $v = str_replace([',', ' ', 'GH₵', 'GHS'], '', (string) $v);
    return is_numeric($v) ? (int) round(((float) $v) * 100) : null;
}
function ghs($p, bool $cur = true): string { return ($cur ? "GH₵\u{00A0}" : '') . number_format(((int) $p) / 100, 2); }
function cedis($p): string { return number_format(((int) $p) / 100, 2, '.', ''); }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function today(): string { return date('Y-m-d'); }
function fdate(?string $d, string $fmt = 'j M Y'): string { if (!$d || str_starts_with($d, '0000')) return '—'; $t = strtotime($d); return $t ? date($fmt, $t) : '—'; }
function fdt(?string $d): string { return fdate($d, 'j M Y, H:i'); }
function age(?string $dob, ?string $at = null): int { if (!$dob) return 0; return (new DateTime($dob))->diff(new DateTime($at ?: today()))->y; }
function age_text(?string $dob): string
{
    if (!$dob) return '';
    $d = (new DateTime($dob))->diff(new DateTime());
    $m = $d->y * 12 + $d->m;
    return $m < 36 ? $m . ' mths' : $d->y . ' yrs';
}
function ago(?string $dt): string
{
    if (!$dt) return '';
    $s = time() - strtotime($dt);
    if ($s < 60) return 'just now';
    if ($s < 3600) return intdiv($s, 60) . ' min ago';
    if ($s < 86400) return intdiv($s, 3600) . ' h ago';
    return intdiv($s, 86400) . ' d ago';
}
function ordinal(?int $n): string
{
    if (!$n) return '—';
    $s = ['th', 'st', 'nd', 'rd']; $v = $n % 100;
    return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
}
function initials(string $n): string
{
    $p = array_values(array_filter(preg_split('/\s+/', $n)));
    return strtoupper(substr($p[0] ?? '?', 0, 1) . substr($p[1] ?? '', 0, 1));
}
function pct($a, $b, int $d = 1): float { return $b ? round($a / $b * 100, $d) : 0.0; }

/** Status pill — never colour-only: always text plus a glyph. */
function pill(?string $status): string
{
    // colour map taken from the specification's statusBadge(); statuses it does not name fall back to ours
    static $spec = ['Active' => 'ok', 'Approved' => 'ok', 'Published' => 'ok', 'Locked' => 'info', 'Paid' => 'ok', 'Successful' => 'ok', 'Manually Verified' => 'ok', 'Sent' => 'ok', 'Enrolled' => 'ok', 'Returned' => 'ok', 'Closed' => 'neu', 'Completed' => 'info', 'Resolved' => 'ok', 'In Stock' => 'ok',
        'Pending' => 'warn', 'Draft' => 'neu', 'Submitted' => 'warn', 'Under Review' => 'warn', 'Reviewed' => 'warn', 'Teacher Submitted' => 'warn', 'Waitlisted' => 'warn', 'Part Paid' => 'warn', 'Unpaid' => 'bad', 'Overdue' => 'bad', 'Scheduled' => 'info', 'Pending Approval' => 'warn', 'Awaiting Approval' => 'warn', 'Open' => 'bad', 'In Progress' => 'warn', 'Interview Scheduled' => 'info', 'Offer Sent' => 'info', 'Offer Accepted' => 'ok', 'Deferred' => 'neu', 'Changes Requested' => 'warn',
        'Rejected' => 'bad', 'Failed' => 'bad', 'Reversed' => 'bad', 'Refunded' => 'bad', 'Withdrawn' => 'bad', 'Transferred' => 'neu', 'Cancelled' => 'neu', 'High' => 'bad', 'Critical' => 'bad', 'Medium' => 'warn', 'Lost' => 'bad', 'Inactive' => 'neu', 'Repeat' => 'bad', 'Promote' => 'ok', 'Conditional Promote' => 'warn', 'Present' => 'ok', 'Absent' => 'bad', 'Late' => 'warn', 'Excused' => 'info'];
    static $more = [
        'ok'   => ['Applied', 'Answered', 'Yes', 'Valid'],
        'info' => ['Teacher Recommended', 'Calculated', 'Borrowed', 'Action Taken', 'Follow-up', 'Clearance', 'Queued', 'New', 'Planned', 'Complete', 'Low'],
        'warn' => ['Reported', 'On Leave', 'Expiring', 'Not started', 'In Garage'],
        'bad'  => ['Out of Stock', 'Expired', 'Suspended', 'Left', 'No', 'Retired'],
    ];
    $s = (string) $status;
    $k = $spec[$s] ?? null;
    if ($k === null) { $k = 'neu'; foreach ($more as $c => $list) if (in_array($s, $list, true)) { $k = $c; break; } }
    return '<span class="badge b-' . $k . '">' . e($s) . '</span>';
}

function paginate(int $total, int $per = 30): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, input_int('page', 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
function pager(array $p): string
{
    $from = $p['total'] ? $p['offset'] + 1 : 0; $to = min($p['total'], $p['offset'] + $p['per']);
    if ($p['pages'] <= 1) return '<nav class="pager" data-offset="0" data-total="' . (int) $p['total'] . '"></nav>';
    $qs = $_GET;
    $hp = fn(int $n) => '?' . e(http_build_query(['page' => $n] + $qs));
    // the table's own pager line (assets/js/app.js) offers ‹ Prev / Next › from these, as the specification does
    $out = '<nav class="pager" aria-label="Pages" data-offset="' . (int) $p['offset'] . '" data-total="' . (int) $p['total'] . '"'
        . ($p['page'] > 1 ? ' data-prev="' . $hp($p['page'] - 1) . '"' : '') . ($p['page'] < $p['pages'] ? ' data-next="' . $hp($p['page'] + 1) . '"' : '') . '><span class="gap">' . $from . '–' . $to . ' of ' . number_format($p['total']) . '</span>';
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($p['pages'] > 12 && abs($i - $p['page']) > 3 && $i !== 1 && $i !== $p['pages']) { if (!str_ends_with($out, '…')) $out .= '<span class="gap">…</span>'; continue; }
        $qs['page'] = $i;
        $out .= $i === $p['page'] ? '<span aria-current="page">' . $i . '</span>' : '<a href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $out . '</nav>';
}

/** Stream rows as a CSV download (Excel-friendly UTF-8 BOM). */
function csv_download(string $filename, array $header, array $data): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($data as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, array_values($r)));
    fclose($out);
    exit;
}

/** Sequential document numbers (receipts, invoices, admissions) — race-safe via row lock. */
function next_no(string $counter, string $prefix, int $width = 5): string
{
    return tx(function () use ($counter, $prefix, $width) {
        q('INSERT INTO counters (name, n) VALUES (?, 0) ON DUPLICATE KEY UPDATE n = n', [$counter]);
        $n = (int) val('SELECT n FROM counters WHERE name=? FOR UPDATE', [$counter]) + 1;
        q('UPDATE counters SET n=? WHERE name=?', [$n, $counter]);
        return $prefix . str_pad((string) $n, $width, '0', STR_PAD_LEFT);
    });
}

// ---------------- School lookups (cached per request) ----------------
function school(string $k, $default = '') { return setting($k, $default); }

function current_term(): ?array
{
    static $t = false;
    if ($t === false) $t = row('SELECT t.*, y.name AS year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.id=?', [(int) setting('current_term_id', 0)]);
    return $t;
}
function current_year_id(): int { return (int) setting('current_year_id', 0); }
function term_name(?int $id): string
{
    static $c = [];
    if (!$id) return '—';
    return $c[$id] ??= (string) val("SELECT CONCAT(y.name, ' · ', t.name) FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.id=?", [$id]);
}
function all_terms(): array { return rows("SELECT t.*, y.name AS year_name FROM terms t JOIN academic_years y ON y.id=t.year_id ORDER BY t.start_date DESC"); }
function all_classes(bool $activeOnly = true): array
{
    static $c = null;
    $c ??= rows('SELECT c.*, l.stage, l.ord, l.name AS level_name, l.is_final FROM classes c JOIN levels l ON l.id=c.level_id ORDER BY l.ord, c.stream');
    return $activeOnly ? array_values(array_filter($c, fn($x) => $x['active'])) : $c;
}
function class_row(?int $id): ?array { foreach (all_classes(false) as $c) if ((int) $c['id'] === (int) $id) return $c; return null; }
function class_name(?int $id): string { return class_row($id)['name'] ?? '—'; }
function is_ecd(string $stage): bool { return in_array($stage, ['Creche', 'Nursery'], true); }
function pupil_name(array $p): string { return trim($p['first_name'] . ' ' . ($p['other_names'] ?? '') . ' ' . $p['last_name']); }
function staff_name(?array $s): string { return $s ? trim($s['title'] . ' ' . $s['first_name'] . ' ' . $s['last_name']) : '—'; }
function staff_by_id(?int $id): ?array { static $c = []; if (!$id) return null; return $c[$id] ??= row('SELECT * FROM staff WHERE id=?', [$id]); }
function subjects_for_level(int $levelId, bool $examOnly = false): array
{
    return rows('SELECT s.* FROM subjects s JOIN subject_levels sl ON sl.subject_id=s.id WHERE sl.level_id=? AND s.active=1' . ($examOnly ? ' AND s.examinable=1' : '') . ' ORDER BY s.is_core DESC, s.name', [$levelId]);
}
function primary_guardian(int $pupilId): ?array
{
    return row('SELECT g.*, pg.relation FROM pupil_guardians pg JOIN guardians g ON g.id=pg.guardian_id WHERE pg.pupil_id=? ORDER BY pg.is_primary DESC LIMIT 1', [$pupilId]);
}
function grade_for(?float $score, string $stage): array
{
    if ($score === null) return ['grade' => '—', 'remark' => ''];
    static $bands = null;
    $bands ??= rows('SELECT * FROM grade_bands ORDER BY min_score DESC');
    $scale = $stage === 'JHS' ? 'JHS' : 'BASIC';
    foreach ($bands as $b) if ($b['scale'] === $scale && $score >= (float) $b['min_score']) return ['grade' => $b['grade'], 'remark' => $b['remark']];
    return ['grade' => '—', 'remark' => ''];
}
function opt(array $items, $selected, string $valKey = 'id', string $labelKey = 'name', string $blank = ''): string
{
    $h = $blank !== '' ? '<option value="">' . e($blank) . '</option>' : '';
    foreach ($items as $k => $it) {
        $v = is_array($it) ? $it[$valKey] : (is_int($k) ? $it : $k);
        $l = is_array($it) ? $it[$labelKey] : $it;
        $h .= '<option value="' . e($v) . '"' . ((string) $v === (string) $selected ? ' selected' : '') . '>' . e($l) . '</option>';
    }
    return $h;
}
function is_school_day(string $d): bool
{
    $w = (int) date('N', strtotime($d));
    if ($w >= 6) return false;
    if (val('SELECT 1 FROM holidays WHERE hdate=?', [$d])) return false;
    $t = row('SELECT * FROM terms WHERE ? BETWEEN start_date AND end_date', [$d]);
    if (!$t) return false;
    if ($t['mid_break_from'] && $d >= $t['mid_break_from'] && $d <= $t['mid_break_to']) return false;
    return true;
}

/** Today if it is a school day, otherwise the most recent school day (looks back up to 3 weeks). */
function last_school_day(): string
{
    $d = today();
    for ($i = 0; $i < 21 && !is_school_day($d); $i++) $d = date('Y-m-d', strtotime($d . ' -1 day'));
    return is_school_day($d) ? $d : today();
}

/** A name on two balanced rows, as the specification's header and sidebar draw it. */
function two_lines(string $name): string
{
    $w = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (count($w) < 2) return '<i>' . e($name) . '</i>';
    $best = PHP_INT_MAX; $cut = 1;
    for ($i = 1; $i < count($w); $i++) {
        $d = abs(mb_strlen(implode(' ', array_slice($w, 0, $i))) - mb_strlen(implode(' ', array_slice($w, $i))));
        if ($d < $best) { $best = $d; $cut = $i; }
    }
    return '<i>' . e(implode(' ', array_slice($w, 0, $cut))) . '</i><i>' . e(implode(' ', array_slice($w, $cut))) . '</i>';
}

/** Record that the signed-in user is active (at most once a minute) and count who is on the system. */
function presence(array $u): int
{
    if (($_SESSION['seen_at'] ?? 0) < time() - 60) {
        try { q('UPDATE users SET last_seen=NOW() WHERE id=?', [$u['id']]); } catch (Throwable $e) { }
        $_SESSION['seen_at'] = time();
    }
    try { return max(1, (int) val("SELECT COUNT(*) FROM users WHERE active=1 AND last_seen >= NOW() - INTERVAL 5 MINUTE")); } catch (Throwable $e) { return 1; }
}
