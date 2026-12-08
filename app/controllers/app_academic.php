<?php
/** Classes & subjects, timetable, lessons/homework, attendance, assessments, report cards, promotion. */

function periods(): array
{
    return array_map(fn($p) => ['code' => $p[0], 'label' => $p[1], 'start' => $p[2], 'end' => $p[3], 'type' => $p[4]], json_decode(school('periods', '[]'), true) ?: []);
}
const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri'];

function page_academics(?int $id): void
{
    need('aca.view');
    $scales = ['JHS' => ['JHS 9-point scale (school-configured)', 'JHS'], 'BASIC' => ['Primary & KG proficiency scale (school-configured)', 'KG, Primary']];
    if (is_post()) {
        need('aca.config');
        $do = (string) input('do');
        $tab = ['class' => 'classes', 'subject' => 'subjects', 'topic' => 'topics', 'comp' => 'grading', 'prom' => 'grading', 'scale' => 'grading'][$do] ?? 'classes';
        if ($do === 'class') {
            attempt(function () use ($id) {
                $set = ['name' => trim((string) input('name')), 'room' => input('room') ?: null, 'teacher_id' => input_int('teacher_id') ?: null, 'capacity' => max(1, min(80, input_int('capacity', 35)))];
                if ($set['name'] === '') throw new DomainError('Enter a display name.');
                if ($id) {
                    $old = row('SELECT * FROM classes WHERE id=?', [$id]);
                    if (!$old) throw new DomainError('Class not found.');
                    $set['active'] = !empty($_POST['active']) ? 1 : 0;
                    update('classes', $set, 'id=?', [$id]); audit('update', 'classes', $id, array_intersect_key($old, $set), $set);
                } else {
                    $set += ['level_id' => input_int('level_id'), 'stream' => strtoupper(trim((string) input('stream', 'A'))), 'active' => 1];
                    if (!row('SELECT id FROM levels WHERE id=?', [$set['level_id']])) throw new DomainError('Choose a level.');
                    if ($set['stream'] === '') throw new DomainError('Enter the stream.');
                    if (val('SELECT 1 FROM classes WHERE level_id=? AND stream=?', [$set['level_id'], $set['stream']])) throw new DomainError('That stream already exists.');
                    if (val('SELECT 1 FROM classes WHERE name=?', [$set['name']])) throw new DomainError('A class with that name already exists.');
                    $nid = insert('classes', $set); audit('create', 'classes', $nid, null, $set);
                }
            }, 'Saved.');
        } elseif ($do === 'subject') {
            attempt(function () {
                $sid = input_int('subject_id');
                $set = ['code' => strtoupper(trim((string) input('code'))), 'name' => trim((string) input('name')), 'is_core' => !empty($_POST['is_core']) ? 1 : 0, 'examinable' => !empty($_POST['examinable']) ? 1 : 0, 'active' => !empty($_POST['active']) ? 1 : 0];
                if ($set['code'] === '' || $set['name'] === '') throw new DomainError('Subject name and code are required.');
                if (val('SELECT 1 FROM subjects WHERE code=? AND id<>?', [$set['code'], $sid])) throw new DomainError('Code already used.');
                tx(function () use ($sid, $set) {
                    $old = $sid ? row('SELECT * FROM subjects WHERE id=?', [$sid]) : null;
                    if ($sid) update('subjects', $set, 'id=?', [$sid]); else $sid = insert('subjects', $set);
                    q('DELETE FROM subject_levels WHERE subject_id=?', [$sid]);
                    $lv = array_unique(array_map('intval', (array) ($_POST['levels'] ?? [])));
                    foreach ($lv as $l) if ($l) insert('subject_levels', ['subject_id' => $sid, 'level_id' => $l]);
                    audit($old ? 'update' : 'create', 'subjects', $sid, $old, $set + ['levels' => $lv]);
                });
            }, 'Subject saved. Historical results keep their original configuration.');
        } elseif ($do === 'topic') {
            $lv = input_int('level_id'); $sb = input_int('subject_id');
            attempt(function () use ($lv, $sb) {
                $set = ['level_id' => $lv, 'subject_id' => $sb, 'term' => (string) input('term'), 'strand' => trim((string) input('strand')), 'topic' => trim((string) input('topic')), 'indicator' => trim((string) input('indicator')) ?: null, 'outcome' => trim((string) input('outcome')) ?: null];
                if (!val('SELECT 1 FROM subject_levels WHERE subject_id=? AND level_id=?', [$sb, $lv])) throw new DomainError('That subject is not taught at that level.');
                if (!in_array($set['term'], ['Term 1', 'Term 2', 'Term 3'], true)) throw new DomainError('Choose a term.');
                if ($set['strand'] === '' || $set['topic'] === '') throw new DomainError('Strand and sub-strand / topic are required.');
                $nid = insert('curriculum_topics', $set); audit('create', 'topics', $nid, null, $set);
            }, 'Topic added.');
            redirect('app/academics?tab=topics&lv=' . $lv . '&sb=' . $sb);
        } elseif ($do === 'comp') {
            attempt(function () {
                $v = ['ca_max' => input_int('ca_max'), 'ca_weight' => input_int('ca_weight'), 'ex_max' => input_int('ex_max'), 'ex_weight' => input_int('ex_weight')];
                if ($v['ca_max'] < 1 || $v['ex_max'] < 1) throw new DomainError('Each component must be entered out of at least 1.');
                if ($v['ca_weight'] < 0 || $v['ex_weight'] < 0 || $v['ca_weight'] + $v['ex_weight'] !== 100) throw new DomainError('Weights must add up to 100%.');
                $before = []; foreach ($v as $k => $x) { $before[$k] = setting($k); set_setting($k, (string) $x); }
                audit('update', 'settings', 'assessment', $before, $v, 'Assessment weighting changed');
            }, 'Assessment components saved.');
        } elseif ($do === 'prom') {
            attempt(function () {
                $v = ['promo_min_average' => input_int('min_average'), 'promo_min_attendance' => input_int('min_attendance'), 'promo_conditional_band' => input_int('band'), 'show_position' => !empty($_POST['show_position']) ? 1 : 0];
                if ($v['promo_min_average'] < 0 || $v['promo_min_average'] > 100 || $v['promo_min_attendance'] < 0 || $v['promo_min_attendance'] > 100) throw new DomainError('Percentages must be 0–100.');
                if ($v['promo_conditional_band'] < 0 || $v['promo_conditional_band'] > 30) throw new DomainError('The conditional band must be 0–30 points.');
                $before = []; foreach ($v as $k => $x) { $before[$k] = setting($k); set_setting($k, (string) $x); }
                audit('update', 'settings', 'promotion', $before, $v);
            }, 'Promotion policy saved.');
        } elseif ($do === 'scale') {
            $sc = (string) input('scale');
            attempt(function () use ($sc, $scales) {
                if (!isset($scales[$sc])) throw new DomainError('Unknown grade scale.');
                $bands = [];
                foreach (preg_split('/\R/', trim((string) input('bands'))) as $ln) {
                    if (trim($ln) === '') continue;
                    $p = array_map('trim', explode(',', $ln, 4));
                    if (count($p) < 3 || !is_numeric($p[0]) || !is_numeric($p[1]) || $p[2] === '' || $p[0] > $p[1] || $p[0] < 0 || $p[1] > 100) throw new DomainError('Invalid line: ' . $ln);
                    $bands[] = ['scale' => $sc, 'min_score' => (float) $p[0], 'max_score' => min(100, (float) $p[1] + ((float) $p[1] < 100 ? .99 : 0)), 'grade' => mb_substr($p[2], 0, 4), 'remark' => mb_substr($p[3] ?? '', 0, 40)];
                }
                if (!$bands) throw new DomainError('Enter at least one band.');
                usort($bands, fn($a, $b) => $b['min_score'] <=> $a['min_score']);
                tx(function () use ($sc, $bands) {
                    $before = rows('SELECT min_score, max_score, grade, remark FROM grade_bands WHERE scale=? ORDER BY min_score DESC', [$sc]);
                    q('DELETE FROM grade_bands WHERE scale=?', [$sc]);
                    foreach ($bands as $b) insert('grade_bands', $b);
                    $ver = number_format((float) setting('gs_ver_' . $sc, '2026.1') + .1, 1, '.', '');
                    set_setting('gs_ver_' . $sc, $ver);
                    audit('update', 'grade_bands', $sc, ['bands' => $before], ['bands' => $bands, 'version' => $ver], 'Grade scale edited');
                });
            }, 'New scale version saved.');
        }
        redirect('app/academics?tab=' . $tab);
    }
    $tab = (string) input('tab', 'classes');
    if (!in_array($tab, ['classes', 'subjects', 'topics', 'grading', 'workload'], true)) $tab = 'classes';
    $levels = rows('SELECT * FROM levels ORDER BY ord');
    $d = ['title' => 'Academic structure & curriculum', 'tab' => $tab, 'levels' => $levels, 'edit' => $id];
    if ($tab === 'classes') {
        $d['classes'] = rows("SELECT c.*, l.name AS level_name, l.code AS level_code, l.stage, s.title, s.first_name, s.last_name, s.sex, s.job_title,
            (SELECT COUNT(*) FROM pupils p WHERE p.class_id=c.id AND p.status='Active') size, (SELECT COUNT(*) FROM pupils p WHERE p.class_id=c.id AND p.status='Active' AND p.sex='F') girls,
            (SELECT COUNT(*) FROM subject_levels sl JOIN subjects sb ON sb.id=sl.subject_id WHERE sl.level_id=c.level_id AND sb.active=1) subs
            FROM classes c JOIN levels l ON l.id=c.level_id LEFT JOIN staff s ON s.id=c.teacher_id ORDER BY l.ord, c.stream");
        $d['teachers'] = rows("SELECT id, CONCAT(title,' ',first_name,' ',last_name) AS name FROM staff WHERE status<>'Left' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%' OR job_title LIKE '%Head%') ORDER BY first_name");
    } elseif ($tab === 'subjects') {
        $d['subjects'] = rows('SELECT s.*, GROUP_CONCAT(sl.level_id) lvids FROM subjects s LEFT JOIN subject_levels sl ON sl.subject_id=s.id GROUP BY s.id ORDER BY s.is_core DESC, s.name');
        $d['ecd'] = [json_decode((string) setting('ecd_domains', '[]'), true) ?: [], json_decode((string) setting('ecd_ratings', '[]'), true) ?: []];
    } elseif ($tab === 'topics') {
        $lvs = array_values(array_filter($levels, fn($l) => !in_array($l['stage'], ['Creche', 'Nursery'], true)));
        $lv = input_int('lv') ?: (int) ($lvs[0]['id'] ?? 0);
        if (!in_array($lv, array_map('intval', array_column($lvs, 'id')), true)) $lv = (int) ($lvs[0]['id'] ?? 0);
        $subs = subjects_for_level($lv);
        $sb = input_int('sb');
        if (!in_array($sb, array_map('intval', array_column($subs, 'id')), true)) $sb = (int) ($subs[0]['id'] ?? 0);
        $rows = rows("SELECT t.*, (SELECT COUNT(*) FROM homework h JOIN classes c ON c.id=h.class_id WHERE h.kind='Lesson note' AND h.subject_id=t.subject_id AND c.level_id=t.level_id AND h.title LIKE CONCAT('%', t.topic, '%')) plans
            FROM curriculum_topics t WHERE t.level_id=? AND t.subject_id=? ORDER BY t.term, t.id", [$lv, $sb]);
        $d += ['tlevels' => $lvs, 'lv' => $lv, 'subs' => $subs, 'sb' => $sb, 'list' => $rows];
    } elseif ($tab === 'grading') {
        $d['scales'] = [];
        foreach ($scales as $k => [$name, $applies]) $d['scales'][$k] = ['name' => $name, 'applies' => $applies, 'ver' => (string) setting('gs_ver_' . $k, '2026.1'), 'bands' => rows('SELECT * FROM grade_bands WHERE scale=? ORDER BY min_score DESC', [$k])];
    } else {
        $d['list'] = rows("SELECT s.id, s.title, s.first_name, s.last_name, s.sex, s.job_title, COUNT(t.id) periods, COUNT(DISTINCT t.class_id) classes, COUNT(DISTINCT t.subject_id) subjects
            FROM staff s LEFT JOIN timetable t ON t.teacher_id=s.id WHERE s.status='Active' AND (s.job_title LIKE '%Teacher%' OR s.job_title LIKE '%Caregiver%') GROUP BY s.id ORDER BY periods DESC, s.last_name");
    }
    render('app/academics', $d, 'app');
}

function page_timetable(?int $id): void
{
    need('tt.view');
    $u = current_user();
    $classes = array_values(array_filter(all_classes(), fn($c) => !is_ecd($c['stage'])));
    if (is_post()) {
        need('tt.edit');
        $do = (string) input('do');
        if ($do === 'cell') {
            $cid = input_int('class_id'); $day = input_int('day'); $per = (string) input('period');
            attempt(function () use ($cid, $day, $per) {
                $cls = class_row($cid);
                if (!$cls || !isset(DAYS[$day]) || !in_array($per, array_column(array_filter(periods(), fn($p) => $p['type'] === 'lesson'), 'code'), true)) throw new DomainError('Unknown class, day or period.');
                $cur = row('SELECT * FROM timetable WHERE class_id=? AND day=? AND period=?', [$cid, $day, $per]);
                $sub = input_int('subject_id'); $tea = input_int('teacher_id'); $room = trim((string) input('room')) ?: null;
                if (!$sub) {
                    if ($cur) { q('DELETE FROM timetable WHERE id=?', [$cur['id']]); audit('delete', 'timetable', $cur['id'], $cur, null, 'Cleared period'); }
                    return;
                }
                if (!val('SELECT 1 FROM subject_levels WHERE subject_id=? AND level_id=?', [$sub, $cls['level_id']])) throw new DomainError('That subject is not taught at this level.');
                if (!$tea) throw new DomainError('Choose a teacher.');
                $other = val('SELECT c.name FROM timetable t JOIN classes c ON c.id=t.class_id WHERE t.teacher_id=? AND t.day=? AND t.period=? AND t.class_id<>?', [$tea, $day, $per, $cid]);
                if ($other) throw new DomainError('Conflict: ' . staff_name(staff_by_id($tea)) . ' already teaches ' . $other . ' at this time.');
                if ($room && $room !== $cls['room'] && val('SELECT 1 FROM timetable WHERE room=? AND day=? AND period=? AND class_id<>?', [$room, $day, $per, $cid])) throw new DomainError('Room ' . $room . ' is already booked at this time.');
                $set = ['subject_id' => $sub, 'teacher_id' => $tea, 'room' => $room];
                if ($cur) { update('timetable', $set, 'id=?', [$cur['id']]); audit('update', 'timetable', $cur['id'], array_intersect_key($cur, $set), $set); }
                else { $nid = insert('timetable', $set + ['class_id' => $cid, 'day' => $day, 'period' => $per]); audit('create', 'timetable', $nid, null, $set); }
            }, 'Saved.');
            redirect('app/timetable?tab=class&class=' . $cid);
        }
        if ($do === 'sub') {
            $tid = input_int('absent'); $date = (string) input('date');
            attempt(function () use ($tid, $date) {
                $tt = row('SELECT t.*, c.name class_name FROM timetable t JOIN classes c ON c.id=t.class_id WHERE t.id=?', [input_int('tt_id')]);
                $cover = input_int('cover');
                if (!$tt || (int) $tt['teacher_id'] !== $tid) throw new DomainError('That lesson is not this teacher’s.');
                if (!rng_date_ok($date) || $date < today()) throw new DomainError('Choose today or a later date.');
                if ((int) date('N', strtotime($date)) !== (int) $tt['day']) throw new DomainError('That lesson is not on ' . fdate($date, 'l') . '.');
                if (!$cover || $cover === $tid) throw new DomainError('Choose a cover teacher.');
                if (val('SELECT 1 FROM timetable WHERE teacher_id=? AND day=? AND period=?', [$cover, $tt['day'], $tt['period']])) throw new DomainError('The cover teacher is teaching at that time.');
                if (val('SELECT 1 FROM substitutions s JOIN timetable t ON t.id=s.tt_id WHERE s.sdate=? AND s.cover_id=? AND t.period=?', [$date, $cover, $tt['period']])) throw new DomainError('The cover teacher already covers another lesson at that time.');
                if (val('SELECT 1 FROM substitutions WHERE tt_id=? AND sdate=?', [$tt['id'], $date])) throw new DomainError('Cover is already assigned for this lesson.');
                $sid = insert('substitutions', ['tt_id' => $tt['id'], 'sdate' => $date, 'absent_id' => $tid, 'cover_id' => $cover, 'created_by' => current_user()['id']]);
                $uid = val('SELECT id FROM users WHERE staff_id=? AND active=1', [$cover]);
                if ($uid) Messaging::notifyUser((int) $uid, 'Cover lesson on ' . fdate($date) . ': ' . $tt['class_name'] . ' ' . $tt['period'], 'app/timetable?tab=teacher');
                audit('create', 'substitutions', $sid, null, ['lesson' => $tt['id'], 'date' => $date, 'cover' => $cover]);
            }, 'Substitution assigned and teacher notified.');
            redirect('app/timetable?tab=subs&absent=' . $tid . '&date=' . $date);
        }
        back('app/timetable');
    }
    $tabs = ['class' => 'Class timetable', 'teacher' => 'Teacher timetable'] + (can('tt.edit') ? ['subs' => 'Substitutions'] : []) + ['periods' => 'Period configuration'];
    $tab = (string) input('tab', input('view') === 'teacher' ? 'teacher' : ($u['staff_id'] && !can('tt.edit') && !can('pup.all') ? 'teacher' : 'class'));
    if (!isset($tabs[$tab])) $tab = 'class';
    $all = rows('SELECT t.*, s.code, s.name AS subject, c.name AS class_name, st.last_name AS t_last, CONCAT(st.title," ",st.first_name," ",st.last_name) AS teacher FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN classes c ON c.id=t.class_id LEFT JOIN staff st ON st.id=t.teacher_id');
    $busy = []; $clsSlot = [];
    foreach ($all as $r) { if ($r['teacher_id']) $busy[$r['teacher_id']][$r['day'] . '|' . $r['period']][] = $r['id']; $clsSlot[$r['class_id'] . '|' . $r['day'] . '|' . $r['period']][] = $r['id']; }
    $conf = 0; foreach ($busy as $b) foreach ($b as $ids) if (count($ids) > 1) $conf += count($ids) - 1;
    $subsAhead = []; foreach (rows('SELECT tt_id FROM substitutions WHERE sdate >= CURDATE()') as $r) $subsAhead[(int) $r['tt_id']] = true;
    $d = ['title' => 'Timetable', 'tab' => $tab, 'tabs' => $tabs, 'conflicts' => $conf, 'busy' => $busy, 'subsAhead' => $subsAhead, 'classes' => $classes];
    if ($tab === 'class') {
        $cid = input_int('class', (int) ($classes[8]['id'] ?? ($classes[0]['id'] ?? 0)));
        $cls = $cid ? class_row($cid) : null;
        $d += ['cid' => $cid, 'cls' => $cls, 'entries' => array_values(array_filter($all, fn($r) => (int) $r['class_id'] === $cid)),
            'subjects' => $cls ? subjects_for_level((int) $cls['level_id']) : [],
            'teachers' => rows("SELECT id, title, first_name, last_name, CONCAT(title,' ',first_name,' ',last_name) AS name FROM staff WHERE status='Active' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%' OR job_title LIKE '%Head%') ORDER BY first_name")];
    } elseif ($tab === 'teacher') {
        $ids = array_unique(array_map('intval', array_filter(array_column($all, 'teacher_id'))));
        $tchs = $ids ? rows('SELECT id, title, first_name, last_name FROM staff WHERE id IN (' . implode(',', $ids) . ') ORDER BY first_name') : [];
        if (!can('tt.edit') && !can('pup.all')) $tchs = array_values(array_filter($tchs, fn($s) => (int) $s['id'] === (int) $u['staff_id']));
        $sid = input_int('staff', (int) ($u['staff_id'] ?: ($tchs[0]['id'] ?? 0)));
        if (!in_array($sid, array_map('intval', array_column($tchs, 'id')), true)) $sid = (int) ($tchs[0]['id'] ?? 0);
        $d += ['tchs' => $tchs, 'sid' => $sid, 'entries' => array_values(array_filter($all, fn($r) => (int) $r['teacher_id'] === $sid))];
    } elseif ($tab === 'subs') {
        $ids = array_unique(array_map('intval', array_filter(array_column($all, 'teacher_id'))));
        $tchs = $ids ? rows('SELECT id, title, first_name, last_name FROM staff WHERE id IN (' . implode(',', $ids) . ') ORDER BY first_name') : [];
        $tid = input_int('absent', (int) ($tchs[0]['id'] ?? 0));
        $date = (string) input('date', today()); if (!rng_date_ok($date)) $date = today();
        $dn = (int) date('N', strtotime($date));
        $lessons = array_values(array_filter($all, fn($r) => (int) $r['teacher_id'] === $tid && (int) $r['day'] === $dn));
        usort($lessons, fn($a, $b) => strcmp($a['period'], $b['period']));
        $assigned = []; foreach (rows('SELECT s.*, CONCAT(st.title," ",st.first_name," ",st.last_name) cover FROM substitutions s JOIN staff st ON st.id=s.cover_id WHERE s.sdate=?', [$date]) as $r) $assigned[(int) $r['tt_id']] = $r;
        $covering = []; foreach (rows('SELECT s.cover_id, t.period FROM substitutions s JOIN timetable t ON t.id=s.tt_id WHERE s.sdate=?', [$date]) as $r) $covering[$r['cover_id'] . '|' . $r['period']] = true;
        $pool = rows("SELECT id, title, first_name, last_name FROM staff WHERE status='Active' AND job_title LIKE '%Teacher%' ORDER BY first_name");
        $free = [];
        foreach ($lessons as $l) $free[$l['id']] = array_values(array_filter($pool, fn($s) => (int) $s['id'] !== $tid && empty($busy[$s['id']][$dn . '|' . $l['period']]) && empty($covering[$s['id'] . '|' . $l['period']])));
        $d += ['tchs' => $tchs, 'tid' => $tid, 'date' => $date, 'dn' => $dn, 'lessons' => $lessons, 'assigned' => $assigned, 'free' => $free,
            'upcoming' => rows('SELECT s.*, t.period, c.name class_name, sb.name subject, a.title a_title, a.first_name a_first, a.last_name a_last, a.sex a_sex, v.title v_title, v.first_name v_first, v.last_name v_last, v.sex v_sex
                FROM substitutions s JOIN timetable t ON t.id=s.tt_id JOIN classes c ON c.id=t.class_id JOIN subjects sb ON sb.id=t.subject_id JOIN staff a ON a.id=s.absent_id JOIN staff v ON v.id=s.cover_id WHERE s.sdate >= CURDATE() ORDER BY s.sdate, t.period')];
    }
    render('app/timetable', $d, 'app');
}

function page_lessons(?int $id): void
{
    $u = need('les.edit');
    if (is_post()) {
        if (input('do') === 'delete') { q('DELETE FROM homework WHERE id=? AND (staff_id=? OR ?)', [$id, $u['staff_id'], can('aca.config') ? 1 : 0]); flash('ok', 'Removed.'); redirect('app/lessons'); }
        $cid = input_int('class_id');
        if (!can_see_class($cid)) { flash('error', 'You do not teach this class.'); back(); }
        if (trim((string) input('title')) === '') { flash('error', 'Give a title.'); back(); }
        $hid = insert('homework', ['class_id' => $cid, 'subject_id' => input_int('subject_id'), 'staff_id' => $u['staff_id'], 'kind' => input('kind', 'Homework'), 'title' => input('title'), 'details' => input('details') ?: null, 'set_on' => today(), 'due_on' => input('due_on') ?: null]);
        audit('create', 'homework', $hid);
        flash('ok', 'Published to the parent and pupil portals.');
        redirect('app/lessons');
    }
    $sc = class_scope();
    $classes = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    $list = rows('SELECT h.*, c.name AS class_name, s.name AS subject, CONCAT(st.title," ",st.last_name) AS teacher FROM homework h JOIN classes c ON c.id=h.class_id JOIN subjects s ON s.id=h.subject_id LEFT JOIN staff st ON st.id=h.staff_id WHERE ' . scope_sql('h.class_id') . ' AND ' . rng_sql('h.set_on') . ' ORDER BY h.set_on DESC, h.id DESC LIMIT 100');
    render('app/lessons', ['title' => 'Lessons & homework', 'classes' => $classes, 'list' => $list, 'subjects' => rows('SELECT * FROM subjects WHERE active=1 ORDER BY name')], 'app');
}

function page_attendance(?int $id): void
{
    $u = need('att.view');
    if (is_post()) {
        $do = input('do');
        if ($do === 'submit') {
            $cid = input_int('class_id'); $date = (string) input('date', today());
            attempt(function () use ($cid, $date) {
                $n = Attendance::submit($cid, $date, (array) ($_POST['m'] ?? []), (array) ($_POST['r'] ?? []));
                $a = count(array_filter((array) ($_POST['m'] ?? []), fn($x) => $x === 'A'));
                flash('ok', 'Register submitted.' . ($a && school('notify_absent', '1') === '1' ? ' ' . $a . ' absence alert(s) sent to parents.' : ''));
                return $n;
            });
            redirect('app/attendance?tab=take&class=' . $cid . '&date=' . $date);
        }
        if ($do === 'correct') attempt(fn() => Attendance::requestCorrection(input_int('register_id'), input_int('pupil_id'), (string) input('to'), (string) input('reason')), 'Correction request submitted for approval.');
        if ($do === 'decide') attempt(fn() => Attendance::decide($id, input('ok') === '1'), 'Decision recorded.');
        if ($do === 'absence') { attempt(fn() => Attendance::decideAbsence($id, input('ok') === '1'), 'Updated. Approved days will pre-fill as Excused on the register.'); redirect('app/attendance?tab=requests'); }
        if ($do === 'staff') { attempt(fn() => Attendance::saveStaff(today(), (array) ($_POST['m'] ?? [])), 'Saved.'); redirect('app/attendance?tab=staff'); }
        back('app/attendance');
    }
    $tabs = ['take' => ['Take register', 'att.take'], 'daily' => ['Daily overview', null], 'summary' => ['Class summary & register print', null], 'corrections' => ['Corrections', null],
             'requests' => ['Parent absence requests', 'att.take'], 'late' => ['Late arrivals', null], 'staff' => ['Staff attendance', 'att.staff']];
    $tabs = array_filter($tabs, fn($t) => $t[1] === null || can($t[1]));
    $tab = (string) input('tab', '');
    $tab = ['register' => 'take', 'attendance' => 'summary'][$tab] ?? $tab;
    if (!isset($tabs[$tab])) $tab = array_key_first($tabs);
    $sc = class_scope();
    $classes = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    $t = current_term();
    $data = ['title' => 'Attendance & punctuality', 'tab' => $tab, 'tabs' => $tabs, 'classes' => $classes];
    $scopeIn = fn(string $col) => $sc === null ? '1=1' : ($sc ? $col . ' IN (' . implode(',', array_map('intval', $sc)) . ')' : '0=1');
    if ($tab === 'take') {
        $mine = $u['staff_id'] ? val('SELECT id FROM classes WHERE teacher_id=? AND active=1 LIMIT 1', [$u['staff_id']]) : null;
        $cid = input_int('class', (int) ($mine ?: ($classes[0]['id'] ?? 0)));
        if ($cid && !can_see_class($cid)) $cid = (int) ($classes[0]['id'] ?? 0);
        $date = (string) input('date', today());
        if (!rng_date_ok($date) || $date > today()) $date = today();
        $reg = $cid ? Attendance::register($cid, $date) : null;
        $data += ['cid' => $cid, 'date' => $date, 'reg' => $reg, 'schoolDay' => is_school_day($date),
            'pupils' => $cid ? rows("SELECT p.*, h.allergies FROM pupils p LEFT JOIN health_profiles h ON h.pupil_id=p.id WHERE p.class_id=? AND p.status='Active' ORDER BY p.last_name, p.first_name", [$cid]) : [],
            'marks' => $reg ? Attendance::marks((int) $reg['id']) : [], 'prefill' => $cid && !$reg ? Attendance::approvedAbsences($cid, $date) : [],
            'by' => $reg ? val('SELECT name FROM users WHERE id=?', [$reg['submitted_by']]) : null,
            'pending' => $reg ? array_column(rows("SELECT pupil_id FROM att_corrections WHERE register_id=? AND status='Pending'", [$reg['id']]), 'pupil_id', 'pupil_id') : []];
    } elseif ($tab === 'daily') {
        $day = (string) input('date', last_school_day());
        if (!rng_date_ok($day)) $day = last_school_day();
        $data += ['day' => $day, 'ds' => Attendance::dayStats($day, $sc === null ? '1=1' : $scopeIn('class_id')),
            'list' => rows("SELECT c.id, c.name, c.teacher_id, s.title, s.first_name, s.last_name, s.sex, r.id reg, r.submitted_at,
                SUM(m.mark='P') p, SUM(m.mark='A') a, SUM(m.mark='L') l, SUM(m.mark='E') e, COUNT(m.pupil_id) tot,
                (SELECT COUNT(*) FROM pupils x WHERE x.class_id=c.id AND x.status='Active') size
                FROM classes c LEFT JOIN staff s ON s.id=c.teacher_id LEFT JOIN registers r ON r.class_id=c.id AND r.rdate=? LEFT JOIN register_marks m ON m.register_id=r.id
                WHERE c.active=1 AND " . $scopeIn('c.id') . " GROUP BY c.id ORDER BY c.id", [$day])];
        $data['missing'] = count(array_filter($data['list'], fn($c) => $c['size'] && !$c['reg']));
    } elseif ($tab === 'summary') {
        $cid = input_int('class', (int) ($classes[0]['id'] ?? 0));
        if ($cid && !can_see_class($cid)) $cid = (int) ($classes[0]['id'] ?? 0);
        $terms = all_terms(); $tid = input_int('term', (int) ($t['id'] ?? ($terms[0]['id'] ?? 0)));
        $month = (string) input('month', substr(today(), 0, 7));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = substr(today(), 0, 7);
        $pupils = $cid ? rows("SELECT DISTINCT p.* FROM pupils p WHERE p.class_id=? AND p.status='Active'
            UNION SELECT DISTINCT p.* FROM pupils p JOIN register_marks m ON m.pupil_id=p.id JOIN registers r ON r.id=m.register_id WHERE r.class_id=? AND r.term_id=? ORDER BY last_name, first_name", [$cid, $cid, $tid]) : [];
        $grid = []; $days = [];
        foreach ($cid ? rows("SELECT r.rdate, m.pupil_id, m.mark FROM registers r JOIN register_marks m ON m.register_id=r.id WHERE r.class_id=? AND DATE_FORMAT(r.rdate,'%Y-%m')=? ORDER BY r.rdate", [$cid, $month]) : [] as $r) { $grid[(int) $r['pupil_id']][$r['rdate']] = $r['mark']; $days[$r['rdate']] = true; }
        $data += ['cid' => $cid, 'terms' => $terms, 'tid' => $tid, 'month' => $month, 'days' => array_keys($days), 'grid' => $grid,
            'rows' => array_map(fn($p) => ['p' => $p, 's' => Attendance::pupilStats((int) $p['id'], $tid)], $pupils), 'threshold' => (float) school('chronic_threshold_pct', 85)];
    } elseif ($tab === 'corrections') {
        $data['list'] = rows('SELECT ac.*, p.first_name, p.last_name, r.rdate, c.name AS class_name, u.name AS requester FROM att_corrections ac JOIN pupils p ON p.id=ac.pupil_id JOIN registers r ON r.id=ac.register_id JOIN classes c ON c.id=r.class_id JOIN users u ON u.id=ac.requested_by
            WHERE ' . (can('att.correct') ? '1=1' : '(ac.requested_by=' . (int) $u['id'] . ' OR ' . $scopeIn('r.class_id') . ')') . ' ORDER BY ac.created_at DESC');
    } elseif ($tab === 'requests') {
        $data['list'] = rows('SELECT a.*, p.first_name, p.last_name, p.sex, p.pupil_no, c.name AS class_name FROM absence_requests a JOIN pupils p ON p.id=a.pupil_id LEFT JOIN classes c ON c.id=a.class_id WHERE ' . $scopeIn('a.class_id') . ' ORDER BY a.created_at DESC');
    } elseif ($tab === 'late') {
        $data['lateAfter'] = school('late_after', '07:45');
        $data['list'] = rows("SELECT p.id, p.first_name, p.last_name, p.sex, p.pupil_no, c.name AS class_name, rt.name AS route, COUNT(*) n, MAX(r.rdate) last
            FROM register_marks m JOIN registers r ON r.id=m.register_id JOIN pupils p ON p.id=m.pupil_id LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN routes rt ON rt.id=p.route_id
            WHERE m.mark='L' AND r.term_id=? AND " . $scopeIn('r.class_id') . " GROUP BY p.id ORDER BY n DESC, last DESC", [(int) ($t['id'] ?? 0)]);
    } else {
        $date = today();
        $marks = [];
        foreach (rows('SELECT staff_id, mark FROM staff_attendance WHERE sdate=?', [$date]) as $r) $marks[(int) $r['staff_id']] = $r['mark'];
        $leave = array_map('intval', array_column(rows("SELECT staff_id FROM staff_leave WHERE status='Approved' AND ? BETWEEN from_date AND to_date", [$date]), 'staff_id'));
        $from = $t['start_date'] ?? $date; $to = $t['end_date'] ?? $date;
        $days = (int) val('SELECT COUNT(DISTINCT sdate) FROM staff_attendance WHERE sdate BETWEEN ? AND ?', [$from, $to]);
        $data += ['date' => $date, 'saved' => (bool) $marks, 'marks' => $marks, 'leave' => $leave, 'days' => $days,
            'staff' => rows("SELECT s.*, SUM(a.mark='A') ab, SUM(a.mark='L') lt, SUM(a.mark IN ('P','L')) att FROM staff s LEFT JOIN staff_attendance a ON a.staff_id=s.id AND a.sdate BETWEEN ? AND ? WHERE s.status='Active' GROUP BY s.id ORDER BY s.staff_no", [$from, $to])];
    }
    render('app/attendance', $data, 'app');
}

function page_assessments(?int $id): void
{
    need('ass.view');
    $t = current_term();
    if ($id) {
        $s = row('SELECT ms.*, s.name AS subject, c.name AS class_name, c.level_id, l.stage FROM mark_sheets ms JOIN subjects s ON s.id=ms.subject_id JOIN classes c ON c.id=ms.class_id JOIN levels l ON l.id=c.level_id WHERE ms.id=?', [$id]);
        if (!$s || !can_see_class((int) $s['class_id'])) not_found();
        if (is_post()) {
            $do = input('do');
            if ($do === 'save' || $do === 'submit') {
                $ca = (array) ($_POST['ca'] ?? []); $ex = (array) ($_POST['ex'] ?? []);
                try { $n = Results::saveMarks($id, $ca, $ex); }
                catch (DomainError $e) {
                    // nothing was saved: keep what the teacher typed so one slip doesn't cost the whole class's entries
                    $_SESSION['ms_draft'][$id] = ['ca' => array_map('strval', $ca), 'ex' => array_map('strval', $ex)];
                    flash('error', $e->getMessage() . ' Nothing was saved — your entries are still on the sheet; correct the score and save again.');
                    redirect('app/assessments/' . $id);
                }
                if ($do === 'submit') attempt(fn() => Results::advance($id, 'Teacher Submitted', (string) input('note', '')), 'Saved and submitted for review.');
                else flash('ok', "Saved marks for $n pupil(s). The sheet stays in Draft until you submit.");
            }
            if ($do === 'advance') attempt(fn() => Results::advance($id, (string) input('to'), (string) input('note', '')), 'Sheet moved to ' . input('to') . '.');
            if ($do === 'amend') attempt(fn() => Results::amend($id, input_int('pupil_id'), (string) input('comp'), input('value'), (string) input('reason')), 'Amendment recorded with reason in the audit trail.');
            redirect('app/assessments/' . $id);
        }
        $roster = Results::roster((int) $s['term_id'], (int) $s['class_id']);
        $draft = $_SESSION['ms_draft'][$id] ?? null; unset($_SESSION['ms_draft'][$id]);
        render('app/marksheet', ['title' => $s['class_name'] . ' — ' . $s['subject'], 's' => $s, 'roster' => $roster, 'marks' => Results::marks($id), 'canEnter' => Results::canEnter($s), 'draft' => $draft,
            'hist' => rows('SELECT * FROM sheet_history WHERE sheet_id=? ORDER BY id', [$id]), 'amends' => rows('SELECT a.*, p.first_name, p.last_name FROM mark_amendments a JOIN pupils p ON p.id=a.pupil_id WHERE a.sheet_id=? ORDER BY a.id DESC', [$id])], 'app');
        return;
    }
    $tid = input_int('term', (int) $t['id']);
    $sc = class_scope();
    $visible = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    $classes = array_values(array_filter($visible, fn($c) => !is_ecd($c['stage'])));
    if (input('open')) { // open (create) a sheet for a subject
        $cid = input_int('class'); $sid = input_int('subject');
        if (!can_see_class($cid) || (!can_enter_subject($cid, $sid) && !can('ass.review'))) { flash('error', 'You do not teach this subject in this class.'); redirect('app/assessments'); }
        $sh = Results::sheet($tid, $cid, $sid, true);
        audit('create', 'mark_sheets', $sh['id'], null, ['class' => $cid, 'subject' => $sid]);
        redirect('app/assessments/' . $sh['id']);
    }
    if (is_post() && input('do') === 'ecd') {
        $cid = input_int('class');
        attempt(function () use ($tid, $cid) {
            if ($tid !== (int) current_term()['id']) throw new DomainError('Only the current term can be edited.');
            $doms = json_decode((string) setting('ecd_domains', '[]'), true) ?: []; $rts = json_decode((string) setting('ecd_ratings', '[]'), true) ?: [];
            $data = [];
            foreach ((array) ($_POST['ecd'] ?? []) as $pid => $r) {
                $d = ['teacher_comment' => (string) ($_POST['obs'][$pid] ?? ''), 'ecd' => []];
                foreach ((array) $r as $dom => $v) if (in_array($dom, $doms, true) && ($v === '' || in_array($v, $rts, true))) $d['ecd'][$dom] = $v;
                $data[(int) $pid] = $d;
            }
            Results::saveRemarks($tid, $cid, $data);
        }, 'Early years records saved.');
        redirect('app/assessments?tab=ecd&term=' . $tid . '&class=' . $cid);
    }
    $tabs = ['sheets' => 'Mark sheets', 'broadsheet' => 'Class broadsheet'] + (can('ass.review') ? ['analysis' => 'Result analysis'] : []) + ['ecd' => 'Early years records'] + (can('ass.review') ? ['exams' => 'Seating & invigilation'] : []);
    $tab = (string) input('tab', 'sheets'); if (!isset($tabs[$tab])) $tab = 'sheets';
    $d = ['title' => 'Assessment & examinations', 'tab' => $tab, 'tabs' => $tabs, 'terms' => all_terms(), 'tid' => $tid, 'classes' => $classes, 'curTerm' => (int) $t['id']];
    if ($tab === 'sheets') {
        $cid = input_int('class');
        $u = current_user(); $rowsOut = [];
        foreach ($classes as $c) {
            if ($cid && (int) $c['id'] !== $cid) continue;
            $size = count(Results::roster($tid, (int) $c['id']));
            foreach (subjects_for_level((int) $c['level_id'], true) as $s) {
                $mine = can_enter_subject((int) $c['id'], (int) $s['id']);
                if (!can('ass.review') && !can('pup.all') && !$mine) continue;
                $sh = Results::sheet($tid, (int) $c['id'], (int) $s['id']);
                $filled = $sh ? (int) val('SELECT COUNT(*) FROM marks WHERE sheet_id=? AND ca IS NOT NULL AND ex IS NOT NULL', [$sh['id']]) : 0;
                $tr = row('SELECT st.id, st.title, st.first_name, st.last_name, st.sex FROM timetable t JOIN staff st ON st.id=t.teacher_id WHERE t.class_id=? AND t.subject_id=? LIMIT 1', [$c['id'], $s['id']]) ?: staff_by_id((int) $c['teacher_id']);
                $rowsOut[] = ['c' => $c, 's' => $s, 'sh' => $sh, 'pct' => $size ? (int) round($filled / $size * 100) : 0, 't' => $tr, 'mine' => $mine];
            }
        }
        $d += ['cid' => $cid, 'list' => $rowsOut];
    } elseif ($tab === 'broadsheet') {
        $cid = input_int('class', (int) ($classes[0]['id'] ?? 0));
        if (!in_array($cid, array_map('intval', array_column($classes, 'id')), true)) $cid = (int) ($classes[0]['id'] ?? 0);
        $R = $cid ? Results::classResults($tid, $cid) : null;
        if ($R) usort($R['rows'], fn($a, $b) => ($a['position'] ?? 9999) <=> ($b['position'] ?? 9999));
        $d += ['cid' => $cid, 'R' => $R];
    } elseif ($tab === 'analysis') {
        $sheets = rows('SELECT ms.*, s.code, c.level_id, c.stream, l.code lcode, l.stage FROM mark_sheets ms JOIN subjects s ON s.id=ms.subject_id JOIN classes c ON c.id=ms.class_id JOIN levels l ON l.id=c.level_id WHERE ms.term_id=?', [$tid]);
        $bySub = []; $byCls = []; $grades = []; $sex = ['F' => [], 'M' => []];
        foreach ($sheets as $sh) {
            foreach (rows('SELECT m.*, p.sex FROM marks m JOIN pupils p ON p.id=m.pupil_id WHERE m.sheet_id=?', [$sh['id']]) as $m) {
                $tot = Results::total($sh, $m); if ($tot === null) continue;
                $bySub[$sh['code']][] = $tot; $byCls[$sh['lcode'] . $sh['stream']][$m['pupil_id']][] = $tot; $sex[$m['sex']][] = $tot;
                if ($sh['stage'] === 'JHS') { $g = grade_for($tot, 'JHS')['grade']; $grades[$g] = ($grades[$g] ?? 0) + 1; }
            }
        }
        $avg = fn($a) => $a ? round(array_sum($a) / count($a), 1) : 0;
        $sub = []; foreach ($bySub as $k => $v) $sub[] = ['label' => $k, 'value' => $avg($v), 'pass' => (int) round(count(array_filter($v, fn($x) => $x >= 50)) / count($v) * 100)];
        usort($sub, fn($a, $b) => $b['value'] <=> $a['value']);
        $cls = []; foreach ($byCls as $k => $p) { $means = array_map($avg, $p); if ($means) $cls[] = ['label' => $k, 'value' => $avg($means)]; }
        ksort($grades, SORT_NATURAL);
        $d += ['nSheets' => count($sheets), 'sub' => $sub, 'cls' => $cls, 'grades' => $grades, 'sex' => [['label' => 'Girls', 'value' => $avg($sex['F'])], ['label' => 'Boys', 'value' => $avg($sex['M'])]]];
    } elseif ($tab === 'ecd') {
        $ecdCls = array_values(array_filter($visible, fn($c) => is_ecd($c['stage'])));
        $cid = input_int('class', (int) ($ecdCls[0]['id'] ?? 0));
        if (!in_array($cid, array_map('intval', array_column($ecdCls, 'id')), true)) $cid = (int) ($ecdCls[0]['id'] ?? 0);
        $pupils = $cid ? Results::roster($tid, $cid) : [];
        $ratings = []; $cards = [];
        if ($pupils) {
            $ids = implode(',', array_map('intval', array_column($pupils, 'id')));
            foreach (rows("SELECT * FROM ecd_ratings WHERE term_id=? AND pupil_id IN ($ids)", [$tid]) as $r) $ratings[$r['pupil_id']][$r['domain']] = $r['rating'];
            foreach (rows("SELECT * FROM report_cards WHERE term_id=? AND pupil_id IN ($ids)", [$tid]) as $r) $cards[$r['pupil_id']] = $r;
        }
        $d += ['ecdCls' => $ecdCls, 'cid' => $cid, 'pupils' => $pupils, 'ratings' => $ratings, 'cards' => $cards,
            'doms' => json_decode((string) setting('ecd_domains', '[]'), true) ?: [], 'rts' => json_decode((string) setting('ecd_ratings', '[]'), true) ?: [],
            'canEdit' => can('ass.enter') && $tid === (int) $t['id'] && $cid && can_see_class($cid)];
    } else {
        $pc = array_values(array_filter($classes, fn($c) => in_array($c['stage'], ['Primary', 'JHS'], true)));
        $rooms = array_values(array_unique(array_filter(array_merge(array_column(rows('SELECT room FROM classes WHERE active=1 ORDER BY id'), 'room'), ['Assembly Hall']))));
        $sel = array_map('intval', (array) ($_GET['c'] ?? array_column(array_filter($pc, fn($c) => $c['stage'] === 'JHS'), 'id')));
        $selRooms = array_values(array_intersect((array) ($_GET['r'] ?? array_values(array_filter($rooms, fn($r) => preg_match('/J-|Hall/', $r)))), $rooms));
        $cap = max(1, min(200, input_int('cap', 30))); $paper = (string) input('paper', 'End-of-Term — Mathematics'); $date = (string) input('date', today());
        $plan = null; $err = null;
        if (input('go')) {
            $queues = []; foreach ($pc as $c) if (in_array((int) $c['id'], $sel, true)) $queues[] = rows("SELECT p.*, ? cname FROM pupils p WHERE p.class_id=? AND p.status='Active' ORDER BY p.last_name, p.first_name", [$c['name'], $c['id']]);
            $seq = []; while (array_filter($queues)) foreach ($queues as &$q) if ($q) $seq[] = array_shift($q); unset($q);
            if (!$queues || !$selRooms) $err = 'Choose classes and rooms.';
            elseif (count($seq) > count($selRooms) * $cap) $err = 'Not enough seats: ' . count($seq) . ' candidates, ' . count($selRooms) * $cap . ' seats.';
            else {
                $tchs = rows("SELECT id, title, first_name, last_name FROM staff WHERE status='Active' AND job_title LIKE '%Teacher%' ORDER BY staff_no");
                $ctIds = array_map('intval', array_column(array_filter($pc, fn($c) => in_array((int) $c['id'], $sel, true)), 'teacher_id'));
                $plan = [];
                foreach ($selRooms as $i => $r) {
                    $part = array_slice($seq, $i * $cap, $cap); if (!$part) continue;
                    $inv = array_slice(array_values(array_filter($tchs, fn($t, $k) => $k % count($selRooms) === $i && !in_array((int) $t['id'], $ctIds, true), ARRAY_FILTER_USE_BOTH)), 0, 2);
                    $plan[] = ['room' => $r, 'pupils' => $part, 'inv' => $inv];
                }
                audit('generate', 'exam_plan', null, null, ['classes' => count($sel), 'candidates' => count($seq)]);
            }
        }
        $d += ['pc' => $pc, 'rooms' => $rooms, 'sel' => $sel, 'selRooms' => $selRooms, 'cap' => $cap, 'paper' => $paper, 'date' => $date, 'plan' => $plan, 'err' => $err];
    }
    render('app/assessments', $d, 'app');
}

function page_reportcards(?int $id): void
{
    need('rc.view');
    $t = current_term();
    $tid = input_int('term', (int) $t['id']);
    $sc = class_scope();
    $classes = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    $cid = input_int('class', (int) ($classes[0]['id'] ?? 0));
    if (is_post()) {
        $do = input('do');
        if ($do === 'remarks') attempt(fn() => Results::saveRemarks($tid, $cid, (array) ($_POST['rc'] ?? [])), 'Remarks saved.');
        if ($do === 'publish') { $n = attempt(fn() => Results::publishClass($tid, $cid)); flash('ok', "$n report card(s) published. Parents were notified by SMS and can view them on the portal."); }
        redirect('app/reportcards?class=' . $cid . '&term=' . $tid);
    }
    $cls = class_row($cid);
    $res = $cls && !is_ecd($cls['stage']) ? Results::classResults($tid, $cid) : null;
    $roster = $cls ? Results::roster($tid, $cid) : [];
    $cards = [];
    foreach ($roster as $p) $cards[$p['id']] = row('SELECT * FROM report_cards WHERE term_id=? AND pupil_id=?', [$tid, $p['id']]);
    $ecd = [];
    if ($cls && is_ecd($cls['stage'])) foreach (rows('SELECT * FROM ecd_ratings WHERE term_id=?', [$tid]) as $r) $ecd[$r['pupil_id']][$r['domain']] = $r['rating'];
    render('app/reportcards', ['title' => 'Report cards', 'classes' => $classes, 'cid' => $cid, 'tid' => $tid, 'terms' => all_terms(), 'cls' => $cls, 'res' => $res, 'roster' => $roster, 'cards' => $cards, 'ecd' => $ecd, 'ready' => $cls && (is_ecd($cls['stage']) || Results::sheetsReady($tid, $cid))], 'app');
}

function page_promotion(?int $id): void
{
    need('pro.view');
    $yid = input_int('year', current_year_id());
    $sc = class_scope();
    $classes = array_values(array_filter(all_classes(), fn($c) => $sc === null || in_array((int) $c['id'], $sc, true)));
    $cid = input_int('class', (int) ($classes[0]['id'] ?? 0));
    if (is_post()) {
        $do = input('do');
        if ($do === 'calculate') { $n = attempt(fn() => Results::calculate($yid, $cid)); flash('ok', "$n recommendation(s) calculated from term averages and attendance."); }
        if ($do === 'step') attempt(fn() => Results::promoStep($id, (string) input('to'), (string) input('value', ''), (string) input('note', '')), 'Updated.');
        if ($do === 'bulk') {
            $to = (string) input('to'); $n = 0;
            foreach (rows('SELECT id, status FROM promotions WHERE year_id=? AND class_id=?', [$yid, $cid]) as $r) {
                $i = array_search($r['status'], Results::PROMO_STEPS, true);
                if ((Results::PROMO_STEPS[$i + 1] ?? null) === $to) { try { Results::promoStep((int) $r['id'], $to); $n++; } catch (DomainError $e) { flash('error', $e->getMessage()); break; } }
            }
            flash('ok', "$n pupil(s) moved to $to.");
        }
        redirect('app/promotion?class=' . $cid . '&year=' . $yid);
    }
    $list = rows('SELECT pr.*, p.first_name, p.last_name, p.pupil_no FROM promotions pr JOIN pupils p ON p.id=pr.pupil_id WHERE pr.year_id=? AND pr.class_id=? ORDER BY p.last_name', [$yid, $cid]);
    $cls = class_row($cid);
    render('app/promotion', ['title' => 'Promotion', 'classes' => $classes, 'cid' => $cid, 'yid' => $yid, 'years' => rows('SELECT * FROM academic_years ORDER BY start_date DESC'), 'list' => $list, 'cls' => $cls, 'next' => $cls ? Results::nextClass($cls) : null,
        'nextYear' => row('SELECT * FROM academic_years WHERE start_date > (SELECT start_date FROM academic_years WHERE id=?) ORDER BY start_date LIMIT 1', [$yid])], 'app');
}
