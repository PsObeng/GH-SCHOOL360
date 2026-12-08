<?php
/** Admissions, pupils, guardians, transfers & exits. */

function page_admissions(?int $id): void
{
    need('adm.view');
    if (is_post()) {
        $do = input('do');
        if ($do === 'create') {
            $a = attempt(fn() => Admissions::create($_POST, 'Office'), '', 'app/admissions?new=1');
            flash('ok', 'Application ' . $a['ref'] . ' created.');
            redirect('app/admissions/' . $a['id']);
        }
        if ($do === 'move') attempt(fn() => Admissions::move($id, (string) input('status'), (string) input('note', ''), ['interview_at' => input('interview_at')], !empty($_POST['override'])), 'Status updated.');
        if ($do === 'docs') attempt(fn() => Admissions::setDocs($id, (array) ($_POST['docs'] ?? [])), 'Documents updated.');
        if ($do === 'enrol') {
            $pid = attempt(fn() => Admissions::enrol($id, input_int('class_id')));
            flash('ok', 'Enrolled. Pupil record, parent portal account and first invoice were created; the parent received an SMS.');
            redirect('app/pupils/' . $pid);
        }
        back('app/admissions');
    }
    if ($id) {
        $a = row('SELECT a.*, l.name AS level_name, l.stage FROM applications a JOIN levels l ON l.id=a.level_id WHERE a.id=?', [$id]);
        if (!$a) not_found();
        $hint = Admissions::placementHint($a['dob']);
        $classes = rows("SELECT c.*, (SELECT COUNT(*) FROM pupils p WHERE p.class_id=c.id AND p.status='Active') size FROM classes c WHERE c.level_id=? AND c.active=1", [$a['level_id']]);
        render('app/admission', ['title' => $a['ref'], 'a' => $a, 'hint' => $hint, 'classes' => $classes, 'hist' => rows('SELECT * FROM application_history WHERE application_id=? ORDER BY id', [$id])], 'app');
        return;
    }
    $st = (string) input('status', 'open');
    $where = $st === 'open' ? "a.status NOT IN ('Enrolled','Rejected','Withdrawn')" : ($st === 'all' ? '1=1' : 'a.status=' . db()->quote($st));
    $list = rows("SELECT a.*, l.name AS level_name FROM applications a JOIN levels l ON l.id=a.level_id WHERE $where AND " . rng_sql('a.created_at') . " ORDER BY a.id DESC LIMIT 300");
    $counts = array_column(rows('SELECT status, COUNT(*) n FROM applications GROUP BY status'), 'n', 'status');
    render('app/admissions', ['title' => 'Admissions', 'list' => $list, 'counts' => $counts, 'st' => $st, 'levels' => rows('SELECT * FROM levels ORDER BY ord'), 'showNew' => input('new') !== null], 'app');
}

function page_pupils(?int $id): void
{
    need('pup.view');
    if ($id) { pupil_profile($id); return; }
    if (is_post() && input('do') === 'quickadd') {
        need('pup.edit');
        $v = $_POST;
        $err = [];
        foreach (['first_name', 'last_name', 'dob', 'sex', 'class_id', 'g_first_name', 'g_last_name', 'g_phone'] as $k) if (trim((string) ($v[$k] ?? '')) === '') $err[] = $k;
        if ($err) { flash('error', 'Fill in all required fields.'); back(); }
        if (!phone_ok($v['g_phone'])) { flash('error', 'Guardian phone is not a valid Ghana number.'); back(); }
        $pid = tx(function () use ($v) {
            $ph = norm_phone($v['g_phone']);
            $g = row('SELECT id FROM guardians WHERE phone=?', [$ph]);
            $gid = $g ? (int) $g['id'] : insert('guardians', ['title' => $v['g_title'] ?? 'Mr.', 'first_name' => ucwords($v['g_first_name']), 'last_name' => ucwords($v['g_last_name']), 'sex' => in_array($v['g_title'] ?? '', ['Mrs.', 'Ms.', 'Madam', 'Hajia'], true) ? 'F' : 'M', 'phone' => $ph]);
            $no = next_no('pupil', school('pupil_prefix', 'PUP/'), 5);
            $pid = insert('pupils', ['pupil_no' => $no, 'first_name' => ucwords($v['first_name']), 'other_names' => $v['other_names'] ?: null, 'last_name' => ucwords($v['last_name']), 'sex' => $v['sex'], 'dob' => $v['dob'], 'class_id' => (int) $v['class_id'], 'admitted_on' => $v['admitted_on'] ?: today(), 'status' => 'Active']);
            insert('pupil_guardians', ['pupil_id' => $pid, 'guardian_id' => $gid, 'relation' => $v['g_relation'] ?? 'Parent', 'is_primary' => 1]);
            insert('enrolments', ['pupil_id' => $pid, 'year_id' => current_year_id(), 'class_id' => (int) $v['class_id']]);
            insert('health_profiles', ['pupil_id' => $pid]);
            audit('create', 'pupils', $pid, null, ['pupil_no' => $no, 'source' => 'direct entry']);
            return $pid;
        });
        flash('ok', 'Pupil added. Generate the term invoice from the Fees tab if needed.');
        redirect('app/pupils/' . $pid);
    }
    $q = trim((string) input('q', '')); $cls = input_int('class'); $st = (string) input('status', 'Active');
    $w = ['p.status=?']; $p = [$st];
    if ($cls) { $w[] = 'p.class_id=?'; $p[] = $cls; }
    if ($q !== '') { $w[] = "(CONCAT(p.first_name,' ',COALESCE(p.other_names,''),' ',p.last_name) LIKE ? OR p.pupil_no LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; }
    $w[] = scope_sql('p.class_id');
    $where = implode(' AND ', $w);
    $sql = "SELECT p.*, c.name AS class_name, h.name AS house FROM pupils p LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN houses h ON h.id=p.house_id LEFT JOIN levels l ON l.id=c.level_id WHERE $where";
    if (input('export') && can('rep.export')) {
        audit('export', 'pupils', null, null, ['rows' => 'pupil list']);
        $data = array_map(function ($r) { $g = primary_guardian((int) $r['id']); return [$r['pupil_no'], $r['first_name'], $r['other_names'], $r['last_name'], $r['sex'], $r['dob'], $r['class_name'], $r['house'], $r['status'], $g ? $g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'] : '', $g['phone'] ?? '']; }, rows($sql . ' ORDER BY l.ord, p.last_name', $p));
        csv_download('pupils-' . date('Ymd') . '.csv', ['Pupil ID', 'First name', 'Other names', 'Surname', 'Sex', 'Date of birth', 'Class', 'House', 'Status', 'Primary guardian', 'Phone'], $data);
    }
    $total = (int) val("SELECT COUNT(*) FROM pupils p WHERE $where", $p);
    $pg = paginate($total, 500);
    $list = rows($sql . " ORDER BY l.ord, c.stream, p.last_name, p.first_name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    $sc = class_scope();
    $classes = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    render('app/pupils', ['title' => 'Pupils', 'list' => $list, 'pg' => $pg, 'classes' => $classes, 'q' => $q, 'cls' => $cls, 'st' => $st, 'showNew' => input('new') !== null], 'app');
}

function pupil_profile(int $id): void
{
    if (!can_see_pupil($id)) { http_response_code(403); render('app/denied', ['title' => 'Not your pupil', 'perm' => 'class scope'], 'app'); return; }
    $p = row('SELECT p.*, c.name AS class_name, c.level_id, l.stage, h.name AS house, r.name AS route_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN levels l ON l.id=c.level_id LEFT JOIN houses h ON h.id=p.house_id LEFT JOIN routes r ON r.id=p.route_id WHERE p.id=?', [$id]);
    if (!$p) not_found();
    if (is_post()) {
        $do = input('do');
        if ($do === 'save') {
            need('pup.edit');
            $before = $p;
            $set = [];
            foreach (['first_name', 'other_names', 'last_name', 'sex', 'dob', 'nationality', 'hometown', 'religion', 'address', 'gps', 'prev_school'] as $k) $set[$k] = trim((string) input($k, '')) ?: null;
            if (!$set['first_name'] || !$set['last_name'] || !$set['dob']) { flash('error', 'Name and date of birth are required.'); back(); }
            if ($set['gps'] && !gps_ok($set['gps'])) { flash('error', 'GhanaPost GPS should look like BT-0045-1234.'); back(); }
            $set['house_id'] = input_int('house_id') ?: null;
            $set['route_id'] = input_int('route_id') ?: null;
            $set['feeding'] = !empty($_POST['feeding']) ? 1 : 0;
            $newClass = input_int('class_id');
            if ($newClass && $newClass !== (int) $p['class_id']) {
                $set['class_id'] = $newClass;
                q('UPDATE enrolments SET class_id=? WHERE pupil_id=? AND year_id=?', [$newClass, $id, current_year_id()]);
            }
            update('pupils', $set, 'id=?', [$id]);
            if (isset($_POST['clubs_sent'])) {   // clubs ticked in the edit form (as the specification's "Clubs" multi-select)
                $want = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['clubs'] ?? [])))));
                $valid = array_map('intval', array_column(rows('SELECT id FROM clubs WHERE active=1'), 'id'));
                $want = array_values(array_intersect($want, $valid));
                $had = array_map('intval', array_column(rows('SELECT club_id FROM club_members WHERE pupil_id=?', [$id]), 'club_id'));
                sort($want); sort($had);
                if ($want !== $had) {
                    q('DELETE FROM club_members WHERE pupil_id=?', [$id]);
                    foreach ($want as $cid) insert('club_members', ['club_id' => $cid, 'pupil_id' => $id]);
                    $set['clubs'] = implode(',', $want); $before['clubs'] = implode(',', $had);
                }
            }
            $changed = array_filter($set, fn($v, $k) => (string) ($before[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH);
            audit('update', 'pupils', $id, array_intersect_key($before, $changed), $changed);
            flash('ok', 'Pupil record saved.' . (isset($changed['route_id']) || isset($changed['feeding']) ? ' Transport/feeding changes apply from the next invoice; add a charge or credit note in Fees for this term if needed.' : ''));
        } elseif ($do === 'link') {
            need('grd.edit');
            $ph = norm_phone((string) input('phone'));
            if (!phone_ok($ph)) { flash('error', 'Enter a valid phone number.'); back(); }
            $g = row('SELECT * FROM guardians WHERE phone=?', [$ph]);
            $gid = $g ? (int) $g['id'] : insert('guardians', ['title' => input('title', 'Mr.'), 'first_name' => ucwords((string) input('first_name')), 'last_name' => ucwords((string) input('last_name')), 'sex' => in_array(input('title'), ['Mrs.', 'Ms.', 'Madam', 'Hajia'], true) ? 'F' : 'M', 'phone' => $ph, 'email' => input('email') ?: null, 'occupation' => input('occupation') ?: null]);
            if (!$g && (trim((string) input('first_name')) === '' || trim((string) input('last_name')) === '')) { flash('error', 'New guardian needs a name.'); back(); }
            q('INSERT IGNORE INTO pupil_guardians (pupil_id, guardian_id, relation, is_primary, emergency, can_pickup) VALUES (?,?,?,?,1,?)', [$id, $gid, input('relation', 'Guardian'), !primary_guardian($id) ? 1 : 0, !empty($_POST['can_pickup']) ? 1 : 0]);
            audit('link', 'pupil_guardians', $id, null, ['guardian' => $gid]);
            flash('ok', $g ? 'Existing guardian linked (matched by phone).' : 'Guardian added and linked.');
        } elseif ($do === 'unlink') {
            need('grd.edit');
            q('DELETE FROM pupil_guardians WHERE pupil_id=? AND guardian_id=? AND is_primary=0', [$id, input_int('gid')]);
            audit('unlink', 'pupil_guardians', $id, ['guardian' => input_int('gid')]);
            flash('ok', 'Guardian unlinked (primary guardian cannot be removed — make another one primary first).');
        } elseif ($do === 'primary') {
            need('grd.edit');
            q('UPDATE pupil_guardians SET is_primary=(guardian_id=?) WHERE pupil_id=?', [input_int('gid'), $id]);
            audit('primary', 'pupil_guardians', $id, null, ['guardian' => input_int('gid')]);
            flash('ok', 'Primary guardian changed. SMS alerts and receipts now go to this guardian.');
        } elseif ($do === 'restrict') {
            need('grd.edit');
            q('UPDATE pupil_guardians SET restricted=1-restricted, can_pickup=IF(restricted=1,0,can_pickup) WHERE pupil_id=? AND guardian_id=?', [$id, input_int('gid')]);
            audit('restrict-toggle', 'pupil_guardians', $id, null, ['guardian' => input_int('gid')], (string) input('reason', 'court order / safeguarding'));
            flash('ok', 'Access restriction updated.');
        } elseif ($do === 'health') {
            attempt(fn() => Health::saveProfile($id, $_POST), 'Health profile saved.');
        }
        redirect('app/pupils/' . $id . '?tab=' . urlencode((string) input('tab', 'profile')));
    }
    $tab = (string) input('tab', 'profile');
    $data = ['title' => pupil_name($p), 'p' => $p, 'tab' => $tab];
    $data['guardians'] = rows('SELECT g.*, pg.relation, pg.is_primary, pg.emergency, pg.can_pickup, pg.restricted FROM pupil_guardians pg JOIN guardians g ON g.id=pg.guardian_id WHERE pg.pupil_id=? ORDER BY pg.is_primary DESC', [$id]);
    $data['siblings'] = rows("SELECT DISTINCT p2.id, p2.first_name, p2.last_name, p2.sex, c.name AS class_name FROM pupil_guardians a JOIN pupil_guardians b ON b.guardian_id=a.guardian_id AND b.pupil_id<>a.pupil_id JOIN pupils p2 ON p2.id=b.pupil_id AND p2.status='Active' LEFT JOIN classes c ON c.id=p2.class_id WHERE a.pupil_id=?", [$id]);
    $t = current_term();
    $data['att'] = Attendance::pupilStats($id, (int) ($t['id'] ?? 0));
    $data['balance'] = can('fin.view') ? Finance::balance($id) : null;
    if ($tab === 'attendance') $data['absences'] = rows("SELECT r.rdate, m.mark, m.reason FROM register_marks m JOIN registers r ON r.id=m.register_id WHERE m.pupil_id=? AND m.mark<>'P' ORDER BY r.rdate DESC LIMIT 60", [$id]);
    if ($tab === 'results') {
        $data['cards'] = rows('SELECT rc.*, c.name AS class_name FROM report_cards rc JOIN classes c ON c.id=rc.class_id WHERE rc.pupil_id=? ORDER BY rc.term_id DESC', [$id]);
        $data['current'] = $t && $p['class_id'] ? array_values(array_filter(Results::classResults((int) $t['id'], (int) $p['class_id'])['rows'], fn($r) => (int) $r['pupil']['id'] === $id))[0] ?? null : null;
        $data['subs'] = $p['level_id'] ? subjects_for_level((int) $p['level_id'], true) : [];
    }
    if ($tab === 'fees' && can('fin.view')) {
        $data['invoices'] = rows('SELECT * FROM invoices WHERE pupil_id=? ORDER BY id DESC', [$id]);
        $data['payments'] = rows('SELECT * FROM payments WHERE pupil_id=? ORDER BY id DESC', [$id]);
        $data['scholarships'] = rows('SELECT * FROM scholarships WHERE pupil_id=? ORDER BY id DESC', [$id]);
    }
    if ($tab === 'health' && can('hlt.view')) {
        $data['hp'] = row('SELECT * FROM health_profiles WHERE pupil_id=?', [$id]) ?: [];
        $data['visits'] = rows('SELECT * FROM clinic_visits WHERE pupil_id=? ORDER BY vdate DESC', [$id]);
    } elseif ($tab === 'profile') {
        $data['hp'] = row('SELECT allergies, conditions FROM health_profiles WHERE pupil_id=?', [$id]) ?: [];
    }
    if ($tab === 'welfare' && can_any(['wel.view', 'saf.manage'])) {
        [$w, $wp] = Welfare::visibleSql(current_user());
        $data['cases'] = rows("SELECT w.* FROM welfare_cases w WHERE w.pupil_id=? AND $w ORDER BY w.id DESC", array_merge([$id], $wp));
    }
    $data['enrolments'] = rows('SELECT e.*, y.name AS year_name, c.name AS class_name FROM enrolments e JOIN academic_years y ON y.id=e.year_id JOIN classes c ON c.id=e.class_id WHERE e.pupil_id=? ORDER BY y.start_date DESC', [$id]);
    $data['classes'] = all_classes(); $data['houses'] = rows('SELECT * FROM houses'); $data['routes'] = rows('SELECT * FROM routes WHERE active=1');
    $data['clubs'] = rows('SELECT id, name, meets FROM clubs WHERE active=1 ORDER BY name');
    $data['myClubs'] = array_map('intval', array_column(rows('SELECT club_id FROM club_members WHERE pupil_id=?', [$id]), 'club_id'));
    render('app/pupil', $data, 'app');
}

function page_guardians(?int $id): void
{
    need('grd.view');
    if (is_post()) {
        need('grd.edit');
        $g = row('SELECT * FROM guardians WHERE id=?', [$id]);
        if (!$g) not_found();
        if (input('do') === 'save') {
            $ph = norm_phone((string) input('phone'));
            if (!phone_ok($ph)) { flash('error', 'Enter a valid phone number.'); back(); }
            if (val('SELECT 1 FROM guardians WHERE phone=? AND id<>?', [$ph, $id])) { flash('error', 'Another guardian already uses this phone number.'); back(); }
            $set = ['title' => input('title'), 'first_name' => input('first_name'), 'last_name' => input('last_name'), 'phone' => $ph, 'alt_phone' => input('alt_phone') ?: null, 'email' => input('email') ?: null, 'occupation' => input('occupation') ?: null, 'address' => input('address') ?: null, 'prefers' => input('prefers', 'SMS'),
                'dob' => preg_match('/^\d{4}-\d\d-\d\d$/', (string) input('dob')) && input('dob') < today() ? input('dob') : null];
            update('guardians', $set, 'id=?', [$id]);
            q("UPDATE users SET username=? WHERE guardian_id=? AND role='parent'", [$ph, $id]);
            audit('update', 'guardians', $id, ['phone' => $g['phone']], ['phone' => $ph]);
            flash('ok', 'Guardian saved. The portal username follows the phone number.');
        } elseif (input('do') === 'portal') {
            $temp = 'GH' . random_int(100000, 999999);
            $uid = val("SELECT id FROM users WHERE guardian_id=? AND role='parent'", [$id]);
            if ($uid) update('users', ['password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'must_change' => 1, 'active' => 1, 'failed_logins' => 0, 'locked_until' => null], 'id=?', [$uid]);
            else $uid = insert('users', ['username' => $g['phone'], 'name' => $g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'], 'role' => 'parent', 'guardian_id' => $id, 'password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'must_change' => 1]);
            Messaging::queue('SMS', $g['phone'], $g['first_name'], school('school_short') . ': Parent portal login — username ' . $g['phone'] . ', temporary password ' . $temp . '. You will be asked to change it.');
            audit('portal-reset', 'users', $uid);
            flash('ok', 'Portal access sent to ' . phone_fmt($g['phone']) . ' by SMS. The temporary password was not shown here for security.');
        }
        redirect('app/guardians/' . $id);
    }
    if ($id) {
        $g = row('SELECT * FROM guardians WHERE id=?', [$id]); if (!$g) not_found();
        $kids = rows('SELECT p.*, c.name AS class_name, pg.relation, pg.is_primary FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE pg.guardian_id=?', [$id]);
        $kids = array_values(array_filter($kids, fn($k) => can_see_class((int) $k['class_id'])));
        render('app/guardian', ['title' => $g['first_name'] . ' ' . $g['last_name'], 'g' => $g, 'kids' => $kids, 'portal' => row("SELECT * FROM users WHERE guardian_id=? AND role='parent'", [$id])], 'app');
        return;
    }
    $q = trim((string) input('q', ''));
    $w = "EXISTS (SELECT 1 FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id WHERE pg.guardian_id=g.id AND " . scope_sql('p.class_id') . ")";
    $p = [];
    if ($q !== '') { $w .= " AND (CONCAT(g.first_name,' ',g.last_name) LIKE ? OR g.phone LIKE ?)"; $p = ["%$q%", '%' . norm_phone($q) . '%']; }
    $total = (int) val("SELECT COUNT(*) FROM guardians g WHERE $w", $p);
    $pg = paginate($total, 500);
    $list = rows("SELECT g.*, (SELECT COUNT(*) FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id AND p.status='Active' WHERE pg.guardian_id=g.id) kids, (SELECT GROUP_CONCAT(p.first_name SEPARATOR ', ') FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id AND p.status='Active' WHERE pg.guardian_id=g.id) names, (SELECT 1 FROM users u WHERE u.guardian_id=g.id) has_portal FROM guardians g WHERE $w ORDER BY g.last_name, g.first_name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    render('app/guardians', ['title' => 'Parents & guardians', 'list' => $list, 'pg' => $pg, 'q' => $q], 'app');
}

function page_exits(?int $id): void
{
    need('exit.manage');
    if (is_post()) {
        $do = input('do');
        if ($do === 'create') attempt(fn() => Exits::create($_POST), 'Exit request opened. Complete the four clearances, then approve.');
        if ($do === 'clear') attempt(fn() => Exits::clear($id, (string) input('key'), !empty($_POST['waive'])), 'Clearance recorded.');
        if ($do === 'approve') attempt(fn() => Exits::approve($id), 'Exit approved. Pupil status updated, portal access closed and transfer certificate number issued.');
        if ($do === 'cancel') { update('exits', ['status' => 'Cancelled'], 'id=?', [$id]); audit('cancel', 'exits', $id); flash('ok', 'Exit request cancelled.'); }
        redirect('app/exits');
    }
    $list = rows('SELECT e.*, p.first_name, p.last_name, p.pupil_no, c.name AS class_name FROM exits e JOIN pupils p ON p.id=e.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE ' . rng_sql('e.created_at') . ' ORDER BY e.status="Clearance" DESC, e.id DESC');
    foreach ($list as &$e) $e['checks'] = $e['status'] === 'Clearance' ? Exits::checks($e) : null;
    unset($e);
    render('app/exits', ['title' => 'Transfers & exits', 'list' => $list, 'pupils' => rows("SELECT p.id, CONCAT(p.first_name,' ',p.last_name,' — ',p.pupil_no,' (',c.name,')') AS name FROM pupils p JOIN classes c ON c.id=p.class_id WHERE p.status='Active' ORDER BY p.first_name")], 'app');
}
