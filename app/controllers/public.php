<?php
/** Public school website, online admissions, report-card verification and sign-in. */

function pub_home(): void
{
    $stats = [
        'pupils' => (int) val("SELECT COUNT(*) FROM pupils WHERE status='Active'"),
        'teachers' => (int) val("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%')"),
        'classes' => (int) val('SELECT COUNT(*) FROM classes WHERE active=1'),
        'founded' => school('founded'),
    ];
    $posts = rows("SELECT * FROM posts WHERE status='Published' ORDER BY published_at DESC LIMIT 3");
    $events = rows("SELECT * FROM events WHERE is_public=1 AND start_date >= CURDATE() ORDER BY start_date LIMIT 4");
    render('public/home', ['title' => '', 'stats' => $stats, 'posts' => $posts, 'events' => $events]);
}

function pub_about(): void { render('public/about', ['title' => 'About us']); }

function pub_academics(): void
{
    $levels = rows('SELECT * FROM levels ORDER BY ord');
    $subs = [];
    foreach (rows('SELECT s.name, l.stage FROM subjects s JOIN subject_levels sl ON sl.subject_id=s.id JOIN levels l ON l.id=sl.level_id WHERE s.active=1 GROUP BY s.id, l.stage ORDER BY s.name') as $r) $subs[$r['stage']][] = $r['name'];
    render('public/academics', ['title' => 'Academics', 'levels' => $levels, 'subs' => $subs]);
}

function pub_admissions(): void
{
    render('public/admissions', ['title' => 'Admissions', 'levels' => rows('SELECT * FROM levels ORDER BY ord')]);
}

function pub_apply(): void
{
    $levels = rows('SELECT * FROM levels ORDER BY ord');
    $v = $_POST; $errors = [];
    if (is_post()) {
        if (!empty($_POST['website'])) { flash('ok', 'Thank you.'); redirect(''); } // honeypot
        if (!rate_limit('apply', 5, 3600)) $errors[] = 'Too many applications from this device. Please call the school office.';
        if (empty($v['consent'])) $errors[] = 'Please confirm the declaration and consent.';
        $errors = array_merge($errors, Admissions::validate($v));
        if (!$errors) {
            try {
                $a = Admissions::create($v, 'Online');
                $_SESSION['applied'] = $a['ref'];
                redirect('apply/status?ref=' . urlencode($a['ref']) . '&t=' . $a['track_token']);
            } catch (DomainError $e) { $errors[] = $e->getMessage(); }
        }
    }
    render('public/apply', ['title' => 'Apply online', 'levels' => $levels, 'v' => $v, 'errors' => $errors]);
}

function pub_apply_status(): void
{
    $a = null; $hist = []; $err = '';
    $ref = strtoupper(trim((string) input('ref', '')));
    if ($ref !== '') {
        if (!rate_limit('track', 20, 600)) $err = 'Too many lookups. Try again in a few minutes.';
        else {
            $t = (string) input('t', ''); $ph = norm_phone((string) input('phone', ''));
            $a = row('SELECT a.*, l.name AS level_name FROM applications a JOIN levels l ON l.id=a.level_id WHERE a.ref=?', [$ref]);
            if ($a && !(($t !== '' && hash_equals($a['track_token'], $t)) || ($ph !== '' && $ph === $a['g_phone']))) $a = null;
            if (!$a) $err = 'No application matches that reference and phone number.';
            else $hist = rows('SELECT status, note, at FROM application_history WHERE application_id=? ORDER BY id', [$a['id']]);
        }
    }
    render('public/apply_status', ['title' => 'Application status', 'a' => $a, 'hist' => $hist, 'err' => $err, 'ref' => $ref]);
}

function pub_fees(): void
{
    $t = current_term();
    $levels = rows('SELECT * FROM levels ORDER BY ord');
    $table = [];
    if ($t) foreach ($levels as $l) {
        $items = Finance::structure((int) $t['id'], (int) $l['id']);
        $table[] = ['level' => $l, 'items' => $items,
            'core' => array_sum(array_map(fn($i) => $i['optional'] ? 0 : (int) $i['amount_p'], $items))];
    }
    render('public/fees', ['title' => 'School fees', 'term' => $t, 'table' => $table]);
}

function pub_news(): void
{
    $total = (int) val("SELECT COUNT(*) FROM posts WHERE status='Published'");
    $pg = paginate($total, 9);
    $posts = rows("SELECT * FROM posts WHERE status='Published' ORDER BY published_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    render('public/news', ['title' => 'News & notices', 'posts' => $posts, 'pg' => $pg]);
}

function pub_post(string $slug): void
{
    $p = row("SELECT * FROM posts WHERE slug=? AND status='Published'", [$slug]);
    if (!$p) not_found();
    render('public/post', ['title' => $p['title'], 'p' => $p, 'meta' => $p['summary']]);
}

function pub_calendar(): void
{
    $terms = rows("SELECT t.*, y.name AS year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.end_date >= CURDATE() - INTERVAL 30 DAY ORDER BY t.start_date LIMIT 4");
    $events = rows("SELECT * FROM events WHERE is_public=1 AND COALESCE(end_date,start_date) >= CURDATE() ORDER BY start_date LIMIT 40");
    $hol = rows('SELECT * FROM holidays WHERE hdate >= CURDATE() ORDER BY hdate LIMIT 12');
    render('public/calendar', ['title' => 'School calendar', 'terms' => $terms, 'events' => $events, 'hol' => $hol]);
}

function pub_contact(): void
{
    $errors = []; $v = $_POST;
    if (is_post()) {
        if (!empty($_POST['website'])) redirect('contact');
        if (!rate_limit('contact', 5, 3600)) $errors[] = 'Too many messages. Please call the office.';
        if (trim($v['name'] ?? '') === '' || trim($v['message'] ?? '') === '') $errors[] = 'Your name and message are required.';
        if (empty($v['phone']) && empty($v['email'])) $errors[] = 'Give a phone number or email so we can reply.';
        if (!empty($v['phone']) && !phone_ok($v['phone'])) $errors[] = 'Phone number is not a valid Ghana number.';
        if (!empty($v['email']) && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
        if (!$errors) {
            $id = insert('enquiries', ['name' => mb_substr($v['name'], 0, 120), 'phone' => !empty($v['phone']) ? norm_phone($v['phone']) : null, 'email' => $v['email'] ?: null, 'topic' => $v['topic'] ?? 'General', 'message' => mb_substr($v['message'], 0, 4000)]);
            Messaging::notifyRole('admin', 'New website enquiry from ' . $v['name'] . ' (' . ($v['topic'] ?? 'General') . ').', 'app/website?tab=enquiries');
            flash('ok', 'Thank you — your message has been received. The school office will reply within one working day.');
            redirect('contact');
        }
    }
    render('public/contact', ['title' => 'Contact us', 'v' => $v, 'errors' => $errors]);
}

function pub_verify(): void
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) input('code', '')));
    $card = null; $tried = $code !== '';
    if ($tried && rate_limit('verify', 30, 600)) {
        $card = row("SELECT r.*, p.first_name, p.last_name, p.pupil_no, c.name AS class_name FROM report_cards r JOIN pupils p ON p.id=r.pupil_id JOIN classes c ON c.id=r.class_id WHERE r.verify_code=? AND r.status='Published'", [$code]);
    }
    render('public/verify', ['title' => 'Verify a report card', 'code' => $code, 'card' => $card, 'tried' => $tried]);
}

function pub_privacy(): void { render('public/privacy', ['title' => 'Privacy notice']); }

// ---------------- Authentication ----------------
function auth_login(): void
{
    if (current_user()) redirect(is_staff_role(current_user()['role']) ? 'app' : 'portal');
    $err = '';
    if (is_post()) {
        $un = trim((string) input('username', ''));
        $username = preg_match('/^[\d\s+]+$/', $un) ? norm_phone($un) : strtolower($un);
        $pw = (string) ($_POST['password'] ?? '');
        if (login_throttled($username)) $err = 'Too many failed attempts. Please wait 15 minutes and try again.';
        else {
            $u = row('SELECT * FROM users WHERE username=?', [$username]);
            if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) $err = 'Account temporarily locked after repeated failed attempts. Try again later.';
            elseif (!$u || !password_verify($pw, $u['password_hash'])) {
                record_login_attempt($username, false);
                if ($u) {
                    $f = (int) $u['failed_logins'] + 1;
                    update('users', ['failed_logins' => $f >= 5 ? 0 : $f, 'locked_until' => $f >= 5 ? date('Y-m-d H:i:s', time() + 300) : null], 'id=?', [$u['id']]);
                }
                audit('login-failed', 'auth', $u['id'] ?? null, null, null, $u ? 'bad password' : 'unknown user');
                $err = 'Invalid username or password.';
            } elseif (!$u['active']) $err = 'This account is deactivated. Contact the school administrator.';
            else {
                record_login_attempt($username, true);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $u['id']; $_SESSION['seen'] = time();
                update('users', ['failed_logins' => 0, 'locked_until' => null, 'last_login' => date('Y-m-d H:i:s')], 'id=?', [$u['id']]);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], 'id=?', [$u['id']]);
                audit('login', 'auth', $u['id']);
                $dest = $_SESSION['after_login'] ?? null; unset($_SESSION['after_login']);
                if ($dest && str_starts_with($dest, cfg('base_path') . '/')) { header('Location: ' . $dest); exit; }
                redirect(is_staff_role($u['role']) ? 'app' : 'portal');
            }
        }
    }
    render('public/login', ['title' => 'Sign in', 'err' => $err], 'none');
}

function auth_logout(): void
{
    if (current_user()) audit('logout', 'auth', current_user()['id']);
    $_SESSION = []; session_regenerate_id(true);
    flash('ok', 'You have signed out.');
    redirect('login');
}

function auth_password(): void
{
    $u = current_user();
    if (!$u) redirect('login');
    $err = '';
    if (is_post()) {
        $cur = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['new'] ?? ''); $conf = (string) ($_POST['confirm'] ?? '');
        $hash = val('SELECT password_hash FROM users WHERE id=?', [$u['id']]);
        if (!password_verify($cur, $hash)) $err = 'Your current password is not correct.';
        elseif (strlen($new) < 8 || !preg_match('/\d/', $new) || !preg_match('/[A-Za-z]/', $new)) $err = 'Use at least 8 characters with letters and numbers.';
        elseif ($new !== $conf) $err = 'The two new passwords do not match.';
        elseif (password_verify($new, $hash)) $err = 'Choose a password different from the current one.';
        else {
            update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change' => 0], 'id=?', [$u['id']]);
            audit('password-change', 'users', $u['id']);
            session_regenerate_id(true);
            flash('ok', 'Password changed.');
            redirect(is_staff_role($u['role']) ? 'app' : 'portal');
        }
    }
    render('public/password', ['title' => 'Change password', 'err' => $err, 'must' => (bool) $u['must_change']], is_staff_role($u['role']) ? 'app' : 'portal');
}

function api_health(): void
{
    $ok = true; try { val('SELECT 1'); } catch (Throwable $e) { $ok = false; }
    json_out(['status' => $ok ? 'ok' : 'degraded', 'time' => date('c')], $ok ? 200 : 503);
}

function api_pupils(): void
{
    $u = current_user();
    if (!$u || !can('pup.view')) json_out([], 403);
    $q = '%' . trim((string) input('q', '')) . '%';
    $list = rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, c.name AS cls FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' AND " . scope_sql('p.class_id') . " AND (CONCAT(p.first_name,' ',p.last_name) LIKE ? OR p.pupil_no LIKE ?) ORDER BY p.first_name LIMIT 20", [$q, $q]);
    json_out(array_map(fn($p) => ['id' => $p['id'], 'label' => $p['first_name'] . ' ' . $p['last_name'] . ' — ' . $p['pupil_no'] . ' (' . $p['cls'] . ')'], $list));
}
