<?php
/* The page date window — the specification's range card (".card.rngcard"): one "Show" preset with
   From / To, shared by every dated page and remembered for the session, so a bursar who picks
   "This month" on Finance sees this month on Expenses, Health and Audit too. It narrows the lists
   on a page; the stat cylinders above them keep their own fixed periods, as in the specification. */

const RANGE_PAGES = ['admissions', 'exits', 'documents', 'lessons', 'attendance', 'finance', 'communication',
    'events', 'health', 'welfare', 'staff', 'library', 'inventory', 'audit'];

function rng_presets(): array
{
    $t = today(); $add = fn(int $n) => date('Y-m-d', strtotime("$t $n days"));
    $m0 = date('Y-m-01', strtotime($t)); $pm = date('Y-m-01', strtotime("$m0 -1 month"));
    $term = current_term();
    $yr = row('SELECT start_date, end_date FROM academic_years WHERE id=?', [current_year_id()]);
    return [
        'all' => ['All dates', null, null],
        'today' => ['Today', $t, $t],
        'last7' => ['Last 7 days', $add(-6), $t],
        'last14' => ['Last 14 days', $add(-13), $t],
        'last30' => ['Last 30 days', $add(-29), $t],
        'thism' => ['This month', $m0, date('Y-m-t', strtotime($m0))],
        'lastm' => ['Last month', $pm, date('Y-m-t', strtotime($pm))],
        'term' => ['This term', $term['start_date'] ?? $t, $term['end_date'] ?? $t],
        'year' => ['This academic year', $yr['start_date'] ?? $t, $yr['end_date'] ?? $t],
    ];
}

function rng_date_ok($d): bool
{
    return is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/** The window in force: ['q' => preset, 'from' => ?Y-m-d, 'to' => ?Y-m-d]. GET rq/rf/rt change it. */
function rng(): array
{
    static $r = null;
    if ($r !== null) return $r;
    $p = rng_presets();
    $s = $_SESSION['rng'] ?? ['q' => 'all'];
    if (isset($_GET['rq'])) {
        $q = (string) $_GET['rq'];
        if ($q === 'custom') {
            $f = $_GET['rf'] ?? ''; $t = $_GET['rt'] ?? '';
            if (!rng_date_ok($f) && !rng_date_ok($t)) $s = ['q' => 'all'];
            else {
                if (!rng_date_ok($f)) $f = $t;
                if (!rng_date_ok($t)) $t = $f;
                if ($f > $t) [$f, $t] = [$t, $f];   // a back-to-front pair is read the right way round
                $s = ['q' => 'custom', 'from' => $f, 'to' => $t];
            }
        } elseif (isset($p[$q])) $s = ['q' => $q];
        $_SESSION['rng'] = $s;
    }
    $q = $s['q'] ?? 'all';
    if ($q === 'custom' && rng_date_ok($s['from'] ?? null) && rng_date_ok($s['to'] ?? null)) return $r = $s;
    if (!isset($p[$q]) || $q === 'custom') $q = 'all';
    return $r = ['q' => $q, 'from' => $p[$q][1], 'to' => $p[$q][2]];
}

/** SQL condition for a DATE or DATETIME column ("1" when every date is shown). Dates are validated. */
function rng_sql(string $col): string
{
    $r = rng();
    if (!$r['from']) return '1';
    $end = date('Y-m-d', strtotime($r['to'] . ' +1 day'));
    return "($col >= '{$r['from']}' AND $col < '$end')";
}

/** SQL condition for something that spans dates (leave, events): kept when it overlaps the window. */
function rng_overlap(string $startCol, string $endCol): string
{
    $r = rng();
    if (!$r['from']) return '1';
    return "($startCol <= '{$r['to']}' AND COALESCE($endCol, $startCol) >= '{$r['from']}')";
}

function rng_label(): string
{
    $r = rng();
    if (!$r['from']) return 'Showing every date on record';
    return 'Showing ' . fdate($r['from'], 'd M Y') . ($r['from'] === $r['to'] ? '' : ' → ' . fdate($r['to'], 'd M Y'));
}

/** True when a window narrows the page — for "nothing in this window" empty messages. */
function rng_on(): bool { return rng()['from'] !== null; }

/** The range card itself, inserted by the layout above the stat cylinders on RANGE_PAGES. */
function range_card(): string
{
    $r = rng();
    $keep = '';
    foreach ($_GET as $k => $v) {
        if (in_array($k, ['rq', 'rf', 'rt', 'edit', 'page', 'msg'], true) || !is_scalar($v)) continue;
        $keep .= '<input type="hidden" name="' . e((string) $k) . '" value="' . e((string) $v) . '">';
    }
    $opts = '';
    foreach (rng_presets() as $k => $p) $opts .= '<option value="' . $k . '"' . ($k === $r['q'] ? ' selected' : '') . '>' . e($p[0]) . '</option>';
    $opts .= '<option value="custom"' . ($r['q'] === 'custom' ? ' selected' : '') . '>Custom range…</option>';
    return '<form method="get" class="card rngcard noprint" aria-label="Date window">' . $keep
        . '<div class="row fsrow rngbar">'
        . '<div class="fld"><label for="rgQ">Show</label><select class="inp" id="rgQ" name="rq" data-autosubmit>' . $opts . '</select></div>'
        . '<div class="fld"><label for="rgF">From</label><input type="date" class="inp" id="rgF" name="rf" value="' . e((string) $r['from']) . '" data-custom="rgQ"></div>'
        . '<div class="fld"><label for="rgT">To</label><input type="date" class="inp" id="rgT" name="rt" value="' . e((string) $r['to']) . '" data-custom="rgQ"></div>'
        . '<span class="sp"></span><span class="selnote">' . e(rng_label()) . '</span>'
        . '<noscript><button class="btn sm">Apply</button></noscript>'
        . '</div></form>';
}
