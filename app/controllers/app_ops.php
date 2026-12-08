<?php
/** Community, health & welfare, operations and administration modules. */

function page_communication(?int $id): void
{
    need('com.view');
    if (is_post()) {
        $do = input('do');
        if ($do === 'send') {
            $aud = (string) input('audience', 'all');
            $ref = ['class' => input('class_id'), 'level' => input('level_id'), 'pupil' => input('pupil_id')][$aud] ?? null;
            $mid = attempt(fn() => Messaging::send(['channel' => input('channel', 'SMS'), 'audience' => $aud, 'audience_ref' => $ref, 'subject' => input('subject'), 'body' => (string) input('body', ''), 'category' => input('category', 'General')]), '', 'app/communication?tab=compose');
            $st = val('SELECT status FROM messages WHERE id=?', [$mid]);
            flash('ok', $st === 'Sent' ? 'Message sent to ' . val('SELECT recipients FROM messages WHERE id=?', [$mid]) . ' recipient(s).' : 'Message is waiting for the headteacher’s approval (large audience).');
            redirect('app/communication?tab=history');
        }
        if ($do === 'approve') attempt(fn() => Messaging::approve((int) $id, input('ok') === '1'), 'Decision recorded.');
        if ($do === 'template') {
            must('com.approve');
            attempt(function () {
                $k = (string) input('tkey'); $b = trim((string) input('body'));
                if (!val('SELECT 1 FROM templates WHERE tkey=?', [$k]) || $b === '') throw new DomainError('Template not found or empty.');
                $old = val('SELECT body FROM templates WHERE tkey=?', [$k]);
                update('templates', ['body' => $b], 'tkey=?', [$k]);
                audit('update', 'templates', $k, ['body' => $old], ['body' => $b]);
            }, 'Template saved.');
        }
        back('app/communication');
    }
    $tab = (string) input('tab', 'compose');
    $d = ['title' => 'Messages & SMS', 'tab' => $tab];
    if ($tab === 'compose') {
        $d += ['classes' => all_classes(), 'levels' => rows('SELECT * FROM levels ORDER BY ord'), 'templates' => rows('SELECT * FROM templates ORDER BY name'), 'tplKey' => (string) input('tpl', ''),
               'pupil' => input_int('pupil')];
        $d['tplBody'] = $d['tplKey'] ? (string) val('SELECT body FROM templates WHERE tkey=?', [$d['tplKey']]) : '';
    } elseif ($tab === 'history') {
        $d['list'] = rows('SELECT m.*, u.name author, a.name approver FROM messages m LEFT JOIN users u ON u.id=m.created_by LEFT JOIN users a ON a.id=m.approved_by WHERE ' . rng_sql('m.created_at') . ' ORDER BY m.id DESC LIMIT 200');
    } elseif ($tab === 'outbox') {
        $total = (int) val('SELECT COUNT(*) FROM outbox WHERE ' . rng_sql('created_at'));
        $pg = paginate($total, 500);
        $d += ['pg' => $pg, 'list' => rows("SELECT * FROM outbox WHERE " . rng_sql('created_at') . " ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"), 'driver' => cfg('sms.driver', 'log'),
               'stats' => array_column(rows('SELECT status, COUNT(*) n FROM outbox GROUP BY status'), 'n', 'status')];
    } else {
        $d['templates'] = rows('SELECT * FROM templates ORDER BY name');
    }
    render('app/communication', $d, 'app');
}

function page_events(?int $id): void
{
    need('evt.view');
    if (is_post()) {
        must('evt.edit');
        $do = input('do');
        if ($do === 'save') {
            attempt(function () use ($id) {
                $v = $_POST;
                if (trim($v['title'] ?? '') === '' || empty($v['start_date'])) throw new DomainError('Title and date are required.');
                if (!empty($v['end_date']) && $v['end_date'] < $v['start_date']) throw new DomainError('End date is before start date.');
                $row = ['title' => $v['title'], 'kind' => $v['kind'] ?? 'Event', 'start_date' => $v['start_date'], 'end_date' => ($v['end_date'] ?? '') ?: null, 'start_time' => ($v['start_time'] ?? '') ?: null, 'venue' => ($v['venue'] ?? '') ?: null,
                        'audience' => $v['audience'] ?? 'Whole school', 'description' => ($v['description'] ?? '') ?: null, 'is_public' => !empty($v['is_public']) ? 1 : 0, 'needs_consent' => !empty($v['needs_consent']) ? 1 : 0, 'cost_p' => to_p($v['cost'] ?? 0) ?? 0];
                if ($id) { update('events', $row, 'id=?', [$id]); audit('update', 'events', $id, null, $row); }
                else { $nid = insert('events', $row + ['created_by' => current_user()['id']]); audit('create', 'events', $nid, null, ['title' => $row['title']]); }
            }, 'Event saved.');
            redirect('app/events');
        }
        if ($do === 'delete') {
            q('DELETE FROM event_consents WHERE event_id=?', [$id]); q('DELETE FROM events WHERE id=?', [$id]); audit('delete', 'events', $id);
            flash('ok', 'Event deleted.'); redirect('app/events');
        }
        if ($do === 'points') {   // award (or deduct) house points — kept as a ledger with the reason
            attempt(function () {
                $hid = input_int('house'); $pts = (int) input('points'); $why = trim((string) input('reason', ''));
                $h = $hid ? row('SELECT * FROM houses WHERE id=?', [$hid]) : null;
                if (!$h) throw new DomainError('Choose a house.');
                if (!preg_match('/^-?\d+$/', trim((string) input('points'))) || $pts === 0 || abs($pts) > 100) throw new DomainError('Points must be a whole number from −100 to 100 (not zero). Use a negative number to deduct.');
                if ($why === '') throw new DomainError('Give the reason for the points — it shows in the house record.');
                $nid = insert('house_points', ['house_id' => $hid, 'points' => $pts, 'reason' => mb_substr($why, 0, 200), 'awarded_by' => current_user()['id']]);
                audit('create', 'house_points', $nid, null, ['house' => $h['name'], 'points' => $pts], $why);
            }, ($pts = (int) input('points')) < 0 ? abs($pts) . ' point(s) deducted.' : $pts . ' point(s) awarded.', 'app/events?tab=houses');
            redirect('app/events?tab=houses');
        }
        back('app/events');
    }
    $ev = $id ? row('SELECT * FROM events WHERE id=?', [$id]) : null;
    $consents = $ev && $ev['needs_consent'] ? rows('SELECT ec.*, p.first_name, p.last_name, c.name class_name FROM event_consents ec JOIN pupils p ON p.id=ec.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE ec.event_id=? ORDER BY c.name, p.last_name', [$id]) : [];
    /* the month calendar (the specification's Calendar tab): events, public holidays and term
       starts / ends on a Monday-first grid; weekends, holidays and vacation days are shaded */
    $tab = $ev ? 'all' : (in_array(input('tab'), ['all', 'houses', 'clubs'], true) ? (string) input('tab') : 'calendar');
    /* houses: standings from the points ledger, members by house; clubs: patron, meeting slot, members */
    $houses = rows("SELECT h.*, COALESCE((SELECT SUM(points) FROM house_points x WHERE x.house_id=h.id),0) points,
        (SELECT COUNT(*) FROM pupils p WHERE p.house_id=h.id AND p.status='Active') members,
        (SELECT COUNT(*) FROM pupils p WHERE p.house_id=h.id AND p.status='Active' AND p.sex='F') girls FROM houses h ORDER BY h.id");
    $clubs = rows("SELECT k.*, s.title, s.first_name, s.last_name, s.sex,
        (SELECT COUNT(*) FROM club_members m JOIN pupils p ON p.id=m.pupil_id AND p.status='Active' WHERE m.club_id=k.id) members
        FROM clubs k LEFT JOIN staff s ON s.id=k.patron_id WHERE k.active=1 ORDER BY k.name");
    if (input('export') === 'clubs' && can('rep.export')) {
        audit('export', 'clubs', null, null, ['rows' => count($clubs)]);
        csv_download('Clubs.csv', ['Club', 'Patron', 'Meets', 'Members'], array_map(fn($c) => [$c['name'],
            $c['first_name'] ? trim(($c['title'] ? $c['title'] . ' ' : '') . $c['first_name'] . ' ' . $c['last_name']) : '', $c['meets'] ?? '', (int) $c['members']], $clubs));
    }
    $house = input_int('house') ? row('SELECT * FROM houses WHERE id=?', [input_int('house')]) : null;
    $club = input_int('club') ? row('SELECT k.*, s.title, s.first_name, s.last_name, s.sex FROM clubs k LEFT JOIN staff s ON s.id=k.patron_id WHERE k.id=?', [input_int('club')]) : null;
    $roll = $house ? rows("SELECT p.id, p.first_name, p.last_name, p.sex, p.pupil_no, c.name class_name FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.house_id=? AND p.status='Active' ORDER BY l.ord, c.name, p.last_name, p.first_name", [$house['id']])
        : ($club ? rows("SELECT p.id, p.first_name, p.last_name, p.sex, p.pupil_no, c.name class_name FROM club_members m JOIN pupils p ON p.id=m.pupil_id AND p.status='Active' JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE m.club_id=? ORDER BY l.ord, p.last_name, p.first_name", [$club['id']]) : []);
    $housePts = $house ? rows('SELECT x.*, u.name by_name FROM house_points x LEFT JOIN users u ON u.id=x.awarded_by WHERE x.house_id=? ORDER BY x.id DESC LIMIT 8', [$house['id']]) : [];
    $m = (string) input('m', substr(today(), 0, 7));
    if (!preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $m)) $m = substr(today(), 0, 7);
    $mFirst = $m . '-01'; $mLast = date('Y-m-t', strtotime($mFirst));
    $cal = ['month' => $m, 'first' => $mFirst, 'last' => $mLast,
        'events' => rows('SELECT * FROM events WHERE start_date <= ? AND COALESCE(end_date,start_date) >= ? ORDER BY start_date, start_time', [$mLast, $mFirst]),
        'holidays' => array_column(rows('SELECT hdate, name FROM holidays WHERE hdate BETWEEN ? AND ?', [$mFirst, $mLast]), 'name', 'hdate'),
        'terms' => rows('SELECT t.*, y.name year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.start_date <= ? AND t.end_date >= ? ORDER BY t.start_date', [$mLast, $mFirst])];
    render('app/events', ['title' => 'Events & calendar', 'ev' => $ev, 'consents' => $consents, 'edit' => $ev || input('new') !== null, 'tab' => $tab, 'cal' => $cal,
        'houses' => $houses, 'clubs' => $clubs, 'house' => $house, 'club' => $club, 'roll' => $roll, 'housePts' => $housePts,
        'upcoming' => rows('SELECT e.*, (SELECT COUNT(*) FROM event_consents x WHERE x.event_id=e.id AND x.decision=\'Yes\') yes, (SELECT COUNT(*) FROM event_consents x WHERE x.event_id=e.id AND x.decision=\'No\') no FROM events e WHERE ' . (rng_on() ? rng_overlap('e.start_date', 'e.end_date') : 'COALESCE(e.end_date,e.start_date) >= CURDATE()') . ' ORDER BY e.start_date'),
        'past' => rows('SELECT * FROM events WHERE COALESCE(end_date,start_date) < CURDATE() ORDER BY start_date DESC LIMIT 30'),
        'terms' => rows('SELECT t.*, y.name year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.end_date >= CURDATE() - INTERVAL 30 DAY ORDER BY t.start_date'),
        'holidays' => rows('SELECT * FROM holidays WHERE hdate >= CURDATE() ORDER BY hdate LIMIT 12')], 'app');
}

function page_website(?int $id): void
{
    need('web.edit');
    if (is_post()) {
        $do = input('do');
        if ($do === 'post') {
            attempt(function () use ($id) {
                $t = trim((string) input('title')); $b = trim((string) input('body'));
                if ($t === '' || $b === '') throw new DomainError('Title and body are required.');
                $status = input('status') === 'Published' ? 'Published' : 'Draft';
                $row = ['title' => $t, 'summary' => input('summary') ?: null, 'body' => $b, 'category' => input('category', 'News'), 'status' => $status];
                $cur = $id ? row('SELECT * FROM posts WHERE id=?', [$id]) : null;
                if ($status === 'Published' && (!$cur || !$cur['published_at'])) $row['published_at'] = date('Y-m-d H:i:s');
                if ($cur) { update('posts', $row, 'id=?', [$id]); audit('update', 'posts', $id, ['status' => $cur['status']], ['status' => $status]); }
                else {
                    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-') ?: 'post';
                    if (val('SELECT 1 FROM posts WHERE slug=?', [$slug])) $slug .= '-' . date('ymdHis');
                    $nid = insert('posts', $row + ['slug' => $slug, 'created_by' => current_user()['id']]); audit('create', 'posts', $nid, null, ['title' => $t]);
                }
            }, 'Post saved.');
            redirect('app/website');
        }
        if ($do === 'delete_post') { q('DELETE FROM posts WHERE id=?', [$id]); audit('delete', 'posts', $id); flash('ok', 'Post deleted.'); redirect('app/website'); }
        if ($do === 'enquiry') {
            $st = in_array(input('status'), ['New', 'Answered', 'Closed'], true) ? input('status') : 'Answered';
            update('enquiries', ['status' => $st], 'id=?', [$id]); audit('update', 'enquiries', $id, null, ['status' => $st]);
            flash('ok', 'Enquiry updated.');
        }
        back('app/website');
    }
    $tab = (string) input('tab', 'posts');
    render('app/website', ['title' => 'Website & enquiries', 'tab' => $tab, 'post' => $id ? row('SELECT * FROM posts WHERE id=?', [$id]) : null, 'edit' => $id || input('new') !== null,
        'posts' => rows('SELECT * FROM posts ORDER BY COALESCE(published_at, NOW()) DESC'), 'enquiries' => rows('SELECT * FROM enquiries ORDER BY status=\'New\' DESC, id DESC LIMIT 200'),
        'apps' => (int) val("SELECT COUNT(*) FROM applications WHERE source='Online' AND status='Submitted'")], 'app');
}

function page_health(?int $id): void
{
    need('hlt.view');
    $may = can_any(['hlt.edit', 'com.send']);
    if (is_post()) {
        $do = (string) input('do');
        $tab = ['visit' => 'visits', 'imm_run' => 'due', 'imm_remind' => 'due', 'imm_given' => 'due', 'imm_cfg' => 'due', 'imm_record' => 'imm', 'nhis_run' => 'nhis', 'nhis_remind' => 'nhis', 'nhis_renew' => 'nhis', 'nhis_cfg' => 'nhis', 'med_plan' => 'meds', 'med_dose' => 'meds'][$do] ?? 'visits';
        if ($do === 'visit') attempt(function () {
            $pid = input_int('pupil_id');
            $med = trim((string) input('medicine'));
            // the primary guardian withheld consent for medication: first aid only, call the parent first
            if (($med !== '' || preg_match('/paracetamol|medicine|syrup|tablet/i', (string) input('action_taken'))) && val('SELECT 1 FROM pupil_guardians WHERE pupil_id=? AND is_primary=1 AND consent_medical=0', [$pid]))
                throw new DomainError('No medical consent on file for this pupil. Contact the parent before giving medication.');
            $vid = Health::visit($_POST);
            if ($iid = input_int('item_id')) {
                $q = (int) val("SELECT COALESCE(SUM(CASE WHEN direction='IN' THEN qty ELSE -qty END),0) FROM stock_moves WHERE item_id=?", [$iid]);
                if ($q >= 1) insert('stock_moves', ['item_id' => $iid, 'direction' => 'OUT', 'qty' => 1, 'mdate' => today(), 'note' => 'Clinic visit #' . $vid, 'by_name' => current_user()['name']]);
            }
        }, 'Visit recorded.' . (input('notify') ? ' Parent notified (no clinical details sent by SMS).' : ''));
        if (in_array($do, ['imm_run', 'imm_remind', 'nhis_run', 'nhis_remind'], true) && !$may) need('hlt.edit');
        if ($do === 'imm_run') { $n = attempt(fn() => Imm::run(true)); flash('ok', (int) $n . ' reminder(s) sent.'); }
        if ($do === 'imm_remind') attempt(function () {
            $r = null; foreach (Imm::due(400) as $x) if ((int) $x['p']['id'] === input_int('pupil')) $r = $x;
            if (!$r) throw new DomainError('No dose is due for this child.');
            $s = Imm::step($r); Imm::remind($r, $s ?? ($r['overdue'] ? -1 : max(0, $r['days'])), 'manual');
        }, 'Reminder sent to the guardians.');
        if ($do === 'imm_given' || $do === 'imm_record') attempt(fn() => Imm::record(input_int('pupil'), (string) input('vaccine'), (string) input('date'), (string) input('by')), 'Dose recorded — reminders stopped.');
        if ($do === 'nhis_run') { $n = attempt(fn() => Nhis::run(input('force') === '1')); flash('ok', (int) $n . ' reminder round(s) sent.'); }
        if ($do === 'nhis_remind') attempt(function () {
            $r = null; foreach (Nhis::due(9999) as $x) if ((int) $x['p']['id'] === input_int('pupil')) $r = $x;
            if (!$r) throw new DomainError('No NHIS card on file for this pupil.');
            Nhis::remind($r, 'manual');
        }, 'Reminder sent to the guardians.');
        if ($do === 'nhis_renew') attempt(fn() => Nhis::renew(input_int('pupil'), (string) input('nhis_no'), (string) input('nhis_expiry')), 'NHIS renewal recorded — reminders stopped.');
        if ($do === 'imm_cfg' || $do === 'nhis_cfg') {
            need('set.edit');
            attempt(function () use ($do) {
                $ch = implode(',', array_filter([input('sms') ? 'SMS' : null, input('wa') ? 'WhatsApp' : null])) ?: 'SMS';
                if ($do === 'imm_cfg') {
                    $st = array_values(array_unique(array_filter(array_map('intval', preg_split('/[,\s]+/', (string) input('steps'))), fn($x) => $x > 0 && $x < 366)));
                    $h = input_int('hour'); $g = input_int('grace');
                    if (!$st) throw new DomainError('Enter at least one reminder day, for example 14, 7, 3, 1.');
                    if ($h < 0 || $h > 23 || $g < 0 || $g > 180) throw new DomainError('Hour must be 0–23 and the grace period 0–180 days.');
                    rsort($st);
                    $v = ['imm_enabled' => input('enabled') ? '1' : '0', 'imm_steps' => implode(',', $st), 'imm_hour' => (string) $h, 'imm_grace' => (string) $g, 'imm_channels' => $ch, 'imm_tell_teacher' => input('tell_teacher') ? '1' : '0', 'imm_tell_pupil' => input('tell_pupil') ? '1' : '0'];
                } else {
                    $l = input_int('lead'); $r = input_int('repeat');
                    if ($l < 7 || $l > 180 || $r < 1 || $r > 30) throw new DomainError('First notice must be 7–180 days ahead and the repeat 1–30 days.');
                    $v = ['nhis_enabled' => input('enabled') ? '1' : '0', 'nhis_lead' => (string) $l, 'nhis_repeat' => (string) $r, 'nhis_channels' => $ch, 'nhis_tell_teacher' => input('tell_teacher') ? '1' : '0', 'nhis_tell_pupil' => input('tell_pupil') ? '1' : '0'];
                }
                foreach ($v as $k => $x) set_setting($k, $x);
                audit('update', 'settings', $do === 'imm_cfg' ? 'imm' : 'nhis', null, $v);
            }, 'Reminder rules saved.');
        }
        if ($do === 'med_plan') attempt(function () {
            must('hlt.edit');
            $v = ['pupil_id' => input_int('pupil_id'), 'medicine' => trim((string) input('medicine')), 'dose' => trim((string) input('dose')), 'schedule' => trim((string) input('schedule')), 'authorised_by' => trim((string) input('authorised_by')), 'from_date' => (string) input('from_date'), 'to_date' => (string) input('to_date'), 'created_by' => current_user()['id']];
            if (!val("SELECT 1 FROM pupils WHERE id=? AND status='Active'", [$v['pupil_id']])) throw new DomainError('Choose a pupil.');
            foreach (['medicine', 'dose', 'schedule', 'authorised_by'] as $k) if ($v[$k] === '') throw new DomainError('All fields are required, including the written authorisation.');
            if (!rng_date_ok($v['from_date']) || !rng_date_ok($v['to_date']) || $v['to_date'] < $v['from_date']) throw new DomainError('Check the dates — the end is before the start.');
            $mid = insert('med_plans', $v); audit('create', 'med_plans', $mid, null, $v);
        }, 'Medication plan saved.');
        if ($do === 'med_dose') attempt(function () {
            must('hlt.edit');
            $m = row('SELECT * FROM med_plans WHERE id=?', [input_int('plan')]);
            if (!$m) throw new DomainError('Plan not found.');
            if (today() < $m['from_date'] || today() > $m['to_date']) throw new DomainError('This plan is not active today (' . fdate($m['from_date']) . ' – ' . fdate($m['to_date']) . ').');
            $did = insert('med_doses', ['plan_id' => $m['id'], 'given_by' => current_user()['id']]);
            audit('medication', 'med_plans', $m['id'], null, ['given' => date('Y-m-d H:i:s')]);
        }, 'Dose recorded.');
        redirect('app/health?tab=' . $tab);
    }
    Imm::sweep(); Nhis::sweep();
    $immDue = Imm::due(); $nhisDue = Nhis::due();
    $tabs = ['due' => 'Immunisation due' . ($immDue ? ' (' . count($immDue) . ')' : ''), 'nhis' => 'NHIS renewals' . ($nhisDue ? ' (' . count($nhisDue) . ')' : ''), 'visits' => 'Clinic register', 'imm' => 'Immunisation (under 5)',
             'meds' => 'Medication administration', 'alerts' => 'Allergies & conditions', 'stats' => 'Monthly statistics', 'supplies' => 'Clinic supplies'];
    $tab = (string) input('tab', 'due');
    $tab = ['clinic' => 'visits', 'conditions' => 'alerts', 'immunisations' => 'imm'][$tab] ?? $tab;
    if (!isset($tabs[$tab])) $tab = 'due';
    audit('access', 'health', null, null, ['tab' => $tab]);
    $d = ['title' => 'School clinic, first aid & health records', 'tab' => $tab, 'tabs' => $tabs, 'may' => $may,
          'pupils' => can('hlt.edit') ? rows("SELECT p.id, p.first_name, p.last_name, c.name class_name, h.allergies, h.conditions FROM pupils p LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN health_profiles h ON h.pupil_id=p.id WHERE p.status='Active' ORDER BY p.last_name, p.first_name") : [],
          'supplies' => rows("SELECT i.*, COALESCE((SELECT SUM(CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) FROM stock_moves m WHERE m.item_id=i.id),0) qty FROM stock_items i WHERE i.category='Clinic supplies' ORDER BY i.name")];
    if ($tab === 'due') {
        $d += ['list' => $immDue, 'cfg' => Imm::cfg()];
    } elseif ($tab === 'nhis') {
        $d += ['list' => $nhisDue, 'cfg' => Nhis::cfg()];
        if ($lg = input_int('log')) {
            $p = row('SELECT h.*, p.id, p.first_name, p.last_name FROM health_profiles h JOIN pupils p ON p.id=h.pupil_id WHERE p.id=?', [$lg]);
            if ($p) $d['log'] = ['p' => $p, 'rows' => rows('SELECT * FROM nhis_reminders WHERE pupil_id=? ORDER BY sent_at DESC', [$lg])];
        }
    } elseif ($tab === 'visits') {
        $d['list'] = rows('SELECT v.*, p.first_name, p.last_name, p.sex, c.name class_name FROM clinic_visits v JOIN pupils p ON p.id=v.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE ' . rng_sql('v.vdate') . ' ORDER BY v.vdate DESC');
    } elseif ($tab === 'imm') {
        $kids = Imm::children(); $had = [];
        if ($kids) foreach (rows('SELECT pupil_id, vaccine FROM immunisations WHERE given_on IS NOT NULL AND pupil_id IN (' . implode(',', array_keys($kids)) . ')') as $r) $had[$r['pupil_id']][$r['vaccine']] = true;
        $d += ['kids' => $kids, 'had' => $had];
    } elseif ($tab === 'meds') {
        $d['list'] = rows('SELECT m.*, p.first_name, p.last_name, (SELECT MAX(given_at) FROM med_doses x WHERE x.plan_id=m.id) last FROM med_plans m JOIN pupils p ON p.id=m.pupil_id ORDER BY m.to_date >= CURDATE() DESC, m.from_date DESC');
    } elseif ($tab === 'alerts') {
        $d['list'] = rows("SELECT h.*, p.id, p.first_name, p.last_name, p.sex, c.name class_name FROM health_profiles h JOIN pupils p ON p.id=h.pupil_id AND p.status='Active' LEFT JOIN classes c ON c.id=p.class_id WHERE COALESCE(h.allergies,'')<>'' OR COALESCE(h.conditions,'')<>'' ORDER BY p.last_name");
    } elseif ($tab === 'stats') {
        $d['months'] = rows("SELECT DATE_FORMAT(vdate,'%Y-%m') m, COUNT(*) n FROM clinic_visits GROUP BY m ORDER BY m");
        $d['complaints'] = rows('SELECT complaint, COUNT(*) n FROM clinic_visits GROUP BY complaint ORDER BY n DESC');
    }
    if (isset($_GET['log']) && $tab === 'due') {
        $p = row('SELECT p.*, c.name class_name, c.teacher_id FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.id=?', [input_int('log')]);
        if ($p) { $r = Imm::next($p); $d['ilog'] = ['p' => $p, 'r' => $r, 'sent' => $r ? rows('SELECT * FROM imm_reminders WHERE pupil_id=? AND vaccine=? AND due_on=? ORDER BY sent_at DESC', [$p['id'], $r['vaccine'], $r['due']]) : [], 'had' => Imm::had((int) $p['id'])]; }
    }
    render('app/health', $d, 'app');
}

function page_welfare(?int $id): void
{
    $u = require_staff();
    if (!can_any(['wel.view', 'saf.manage', 'att.take', 'hlt.edit'])) need('wel.view');
    if (is_post()) {
        if (input('do') === 'report') {
            $cid = attempt(fn() => Welfare::report($_POST), 'Concern recorded and the welfare lead notified.', 'app/welfare?new=1');
            redirect(can_any(['wel.view', 'saf.manage']) ? 'app/welfare/' . $cid : 'app/welfare');
        }
        if (input('do') === 'act') attempt(fn() => Welfare::act((int) $id, $_POST), 'Action recorded.');
        back('app/welfare');
    }
    [$vw, $vp] = Welfare::visibleSql($u);
    if ($id) {
        $c = row("SELECT w.*, p.first_name, p.last_name, p.pupil_no, p.id pid, c.name class_name, r.name reporter, a.name assignee FROM welfare_cases w JOIN pupils p ON p.id=w.pupil_id LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN users r ON r.id=w.reported_by LEFT JOIN users a ON a.id=w.assigned_to WHERE w.id=? AND $vw", array_merge([$id], $vp));
        if (!$c) not_found();
        audit('view', 'welfare_cases', $id);
        render('app/welfare_case', ['title' => $c['ref'], 'c' => $c, 'actions' => rows('SELECT * FROM case_actions WHERE case_id=? ORDER BY id', [$id]),
            'staffUsers' => rows("SELECT id, name FROM users WHERE active=1 AND role IN ('head','welfare','teacher','nurse','coord') ORDER BY name")], 'app');
        return;
    }
    $st = (string) input('status', 'open');
    $w = $vw . ($st === 'open' ? " AND w.status<>'Closed'" : ($st === 'all' ? '' : ' AND w.status=' . db()->quote($st)));
    render('app/welfare', ['title' => 'Welfare & safeguarding', 'st' => $st, 'showNew' => input('new') !== null || input('pupil') !== null, 'pid' => input_int('pupil'), 'category' => (string) input('category', ''),
        'list' => rows("SELECT w.*, p.first_name, p.last_name, c.name class_name FROM welfare_cases w JOIN pupils p ON p.id=w.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE $w AND " . rng_sql('w.occurred_on') . " ORDER BY FIELD(w.risk,'High','Medium','Low'), w.id DESC", $vp)], 'app');
}

function page_staff(?int $id): void
{
    need('staff.view');
    if (is_post()) {
        $do = input('do');
        if ($do === 'save') {
            must('staff.edit');
            $sid = attempt(function () use ($id) {
                $v = $_POST;
                foreach (['first_name', 'last_name', 'sex', 'job_title'] as $k) if (trim($v[$k] ?? '') === '') throw new DomainError('Name, sex and job title are required.');
                if (!empty($v['phone']) && !phone_ok($v['phone'])) throw new DomainError('Phone is not a valid Ghana number.');
                $row = ['title' => $v['title'] ?? 'Mr.', 'first_name' => ucwords(trim($v['first_name'])), 'last_name' => ucwords(trim($v['last_name'])), 'sex' => $v['sex'] === 'F' ? 'F' : 'M', 'dob' => $v['dob'] ?: null,
                        'phone' => !empty($v['phone']) ? norm_phone($v['phone']) : null, 'email' => $v['email'] ?: null, 'job_title' => $v['job_title'], 'dept' => $v['dept'] ?: null, 'qualification' => $v['qualification'] ?: null,
                        'employment' => $v['employment'] ?? 'Permanent', 'ntc_licence' => $v['ntc_licence'] ?: null, 'licence_expiry' => $v['licence_expiry'] ?: null, 'ssnit_no' => $v['ssnit_no'] ?: null,
                        'hired_on' => $v['hired_on'] ?: null, 'status' => $v['status'] ?? 'Active', 'address' => $v['address'] ?: null];
                if (can('fin.approve') || current_user()['role'] === 'super') $row['salary_p'] = to_p($v['salary'] ?? 0) ?? 0;
                if ($id) { $old = row('SELECT * FROM staff WHERE id=?', [$id]); update('staff', $row, 'id=?', [$id]); audit('update', 'staff', $id, array_intersect_key($old, $row), $row); return $id; }
                $row['staff_no'] = next_no('staff', 'STF/', 4);
                $nid = insert('staff', $row); audit('create', 'staff', $nid, null, ['staff_no' => $row['staff_no']]);
                return $nid;
            }, 'Staff record saved.');
            redirect('app/staff/' . $sid);
        }
        if ($do === 'leave') {
            attempt(function () use ($id) {
                $sid = $id ?: (int) (current_user()['staff_id'] ?? 0);
                if (!$sid) throw new DomainError('No staff record linked to your account.');
                if ($sid !== (int) (current_user()['staff_id'] ?? 0)) must('staff.edit');
                if (!input('from_date') || !input('to_date') || input('to_date') < input('from_date')) throw new DomainError('Check the leave dates.');
                $lid = insert('staff_leave', ['staff_id' => $sid, 'type' => input('type', 'Annual'), 'from_date' => input('from_date'), 'to_date' => input('to_date'), 'reason' => input('reason') ?: null]);
                Messaging::notifyRole('head', 'Leave request from ' . staff_name(staff_by_id($sid)) . '.', 'app/staff?tab=leave');
                audit('create', 'staff_leave', $lid);
            }, 'Leave request submitted.');
        }
        if ($do === 'decide_leave') {
            must('staff.edit');
            attempt(function () use ($id) {
                $l = row('SELECT * FROM staff_leave WHERE id=?', [$id]);
                if ($l['status'] !== 'Pending') throw new DomainError('Already decided.');
                if ((int) $l['staff_id'] === (int) (current_user()['staff_id'] ?? 0)) throw new DomainError('You cannot approve your own leave.');
                $ok = input('ok') === '1';
                update('staff_leave', ['status' => $ok ? 'Approved' : 'Rejected', 'decided_by' => current_user()['id']], 'id=?', [$id]);
                audit($ok ? 'approve' : 'reject', 'staff_leave', $id);
            }, 'Leave decided.');
        }
        /* NTC licence renewals: send now, remind one, record a renewal, change the rules */
        if ($do === 'lic_run') {
            if (!can_any(['staff.edit', 'com.send'])) must('staff.edit');
            attempt(function () {
                $due = Licences::due();
                if (!$due) throw new DomainError('Nothing is due — no reminders to send.');
                $stale = count(array_filter($due, fn($r) => !Licences::fresh($r)));
                $n = Licences::run($stale === 0, 'sent by hand');
                flash('ok', $n . ' reminder(s) sent.');
            });
            back('app/staff?tab=lic');
        }
        if ($do === 'lic_remind') {
            if (!can_any(['staff.edit', 'com.send'])) must('staff.edit');
            attempt(function () {
                $sid = input_int('staff');
                $r = current(array_filter(Licences::due(9999), fn($x) => (int) $x['s']['id'] === $sid));
                if (!$r) throw new DomainError('That licence is not due.');
                Licences::remind($r, 'manual');
                flash('ok', 'Reminder sent to ' . staff_name($r['s']) . '.');
            });
            back('app/staff?tab=lic');
        }
        if ($do === 'lic_renew') {
            if (!can_any(['staff.edit', 'com.send'])) must('staff.edit');
            attempt(fn() => Licences::renew(input_int('staff'), (string) input('ntc_licence', ''), (string) input('licence_expiry', '')), 'Licence renewed — reminders stopped.', 'app/staff?tab=lic');
            back('app/staff?tab=lic');
        }
        if ($do === 'lic_cfg') {
            must('set.edit');
            attempt(function () {
                $lead = input_int('lead'); $rep = input_int('repeat');
                if ($lead < 7 || $lead > 365 || $rep < 1 || $rep > 30) throw new DomainError('First notice must be 7–365 days ahead and the repeat 1–30 days.');
                $ch = array_values(array_filter([input('sms') ? 'SMS' : null, input('wa') ? 'WhatsApp' : null]));
                $v = ['lic_enabled' => input('enabled') ? '1' : '0', 'lic_lead' => (string) $lead, 'lic_repeat' => (string) $rep, 'lic_channels' => implode(',', $ch ?: ['SMS']),
                      'lic_tell_head' => input('tell_head') ? '1' : '0', 'lic_tell_admin' => input('tell_admin') ? '1' : '0'];
                foreach ($v as $k => $x) set_setting($k, $x);
                audit('update', 'settings', 'lic', null, $v);
            }, 'Reminder rules saved.');
            back('app/staff?tab=lic');
        }
        back('app/staff');
    }
    $tab = (string) input('tab', 'dir');
    $tab = ['list' => 'dir', 'licences' => 'lic'][$tab] ?? $tab;
    if (!in_array($tab, ['dir', 'lic', 'leave'], true)) $tab = 'dir';
    if ($id || input('new') !== null) {
        $s = $id ? row('SELECT * FROM staff WHERE id=?', [$id]) : null;
        if ($id && !$s) not_found();
        render('app/staff_profile', ['title' => $s ? staff_name($s) : 'New staff', 's' => $s,
            'classes' => $s ? rows('SELECT name FROM classes WHERE teacher_id=?', [$id]) : [], 'subjects' => $s ? rows('SELECT DISTINCT sb.name, c.name class_name FROM timetable t JOIN subjects sb ON sb.id=t.subject_id JOIN classes c ON c.id=t.class_id WHERE t.teacher_id=? ORDER BY c.name', [$id]) : [],
            'leave' => $s ? rows('SELECT * FROM staff_leave WHERE staff_id=? ORDER BY from_date DESC', [$id]) : [], 'user' => $s ? row('SELECT username, role, active, last_login FROM users WHERE staff_id=?', [$id]) : null], 'app');
        return;
    }
    Licences::autoRun();
    $due = Licences::due();
    $d = ['title' => 'Staff directory & HR', 'tab' => $tab, 'licDue' => count($due)];
    if ($tab === 'lic') {
        $d['list'] = $due; $d['cfg'] = Licences::cfg();
        // the reminder history of one holder, opened from a row
        if ($lg = input_int('log')) {
            $s = row('SELECT * FROM staff WHERE id=?', [$lg]);
            if ($s) $d['log'] = ['s' => $s, 'days' => Licences::daysLeft($s), 'rows' => rows('SELECT * FROM lic_reminders WHERE staff_id=? ORDER BY sent_at DESC', [$lg])];
        }
    } elseif ($tab === 'leave') {
        $mine = !can('staff.edit');
        $d['list'] = rows('SELECT l.*, s.title, s.first_name, s.last_name, s.sex, s.staff_no, s.job_title FROM staff_leave l JOIN staff s ON s.id=l.staff_id WHERE ' . rng_overlap('l.from_date', 'l.to_date')
            . ($mine ? ' AND l.staff_id=' . (int) (current_user()['staff_id'] ?? 0) : '') . ' ORDER BY l.from_date DESC');
    } else {
        $d['list'] = rows("SELECT s.*, EXISTS (SELECT 1 FROM staff_leave l WHERE l.staff_id=s.id AND l.status='Approved' AND CURDATE() BETWEEN l.from_date AND l.to_date) on_leave FROM staff s ORDER BY s.staff_no");
    }
    render('app/staff', $d, 'app');
}

function page_transport(?int $id): void
{
    need('trn.view');
    if (is_post()) {
        must('trn.edit');
        $do = input('do');
        if ($do === 'assign') {
            attempt(function () {
                $pid = input_int('pupil_id'); $rid = input_int('route_id') ?: null;
                if (!$pid) throw new DomainError('Choose a pupil.');
                if ($rid) {
                    $r = row('SELECT r.*, v.seats FROM routes r LEFT JOIN vehicles v ON v.id=r.vehicle_id WHERE r.id=?', [$rid]);
                    $n = (int) val("SELECT COUNT(*) FROM pupils WHERE route_id=? AND status='Active'", [$rid]);
                    if ($r['seats'] && $n >= (int) $r['seats']) throw new DomainError('Route is full (' . $r['seats'] . ' seats).');
                }
                $old = val('SELECT route_id FROM pupils WHERE id=?', [$pid]);
                update('pupils', ['route_id' => $rid], 'id=?', [$pid]);
                audit('update', 'pupils', $pid, ['route_id' => $old], ['route_id' => $rid]);
            }, 'Transport updated. Transport fees apply from the next invoice.');
        }
        if ($do === 'route') {
            attempt(function () use ($id) {
                if (trim((string) input('name')) === '') throw new DomainError('Route name is required.');
                $row = ['name' => input('name'), 'vehicle_id' => input_int('vehicle_id') ?: null, 'fee_p' => to_p(input('fee')) ?? 0, 'stops' => input('stops') ?: null, 'am_time' => input('am_time') ?: null, 'pm_time' => input('pm_time') ?: null];
                if ($id) { update('routes', $row, 'id=?', [$id]); audit('update', 'routes', $id, null, $row); } else { $nid = insert('routes', $row); audit('create', 'routes', $nid, null, $row); }
            }, 'Route saved.');
        }
        if ($do === 'vehicle') {
            attempt(function () use ($id) {
                if (trim((string) input('reg_no')) === '' || input_int('seats') < 1) throw new DomainError('Registration and seats are required.');
                $row = ['reg_no' => strtoupper(trim((string) input('reg_no'))), 'make' => input('make', ''), 'seats' => input_int('seats'), 'driver_id' => input_int('driver_id') ?: null, 'insurance_expiry' => input('insurance_expiry') ?: null, 'roadworthy_expiry' => input('roadworthy_expiry') ?: null, 'next_service' => input('next_service') ?: null, 'status' => input('status', 'Active')];
                if ($id) { update('vehicles', $row, 'id=?', [$id]); audit('update', 'vehicles', $id, null, $row); } else { $nid = insert('vehicles', $row); audit('create', 'vehicles', $nid, null, $row); }
            }, 'Vehicle saved.');
        }
        back('app/transport');
    }
    $rid = input_int('route');
    render('app/transport', ['title' => 'Transport', 'rid' => $rid,
        'routes' => rows("SELECT r.*, v.reg_no, v.seats, (SELECT COUNT(*) FROM pupils p WHERE p.route_id=r.id AND p.status='Active') riders FROM routes r LEFT JOIN vehicles v ON v.id=r.vehicle_id ORDER BY r.name"),
        'vehicles' => rows("SELECT v.*, CONCAT(s.first_name,' ',s.last_name) driver FROM vehicles v LEFT JOIN staff s ON s.id=v.driver_id ORDER BY v.reg_no"),
        'drivers' => rows("SELECT id, CONCAT(title,' ',first_name,' ',last_name) name FROM staff WHERE status<>'Left' ORDER BY last_name"),
        'riders' => $rid ? rows("SELECT p.id, p.first_name, p.last_name, c.name class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.route_id=? AND p.status='Active' ORDER BY c.name, p.last_name", [$rid]) : []], 'app');
}

function page_library(?int $id): void
{
    need('lib.view');
    if (is_post()) {
        $do = input('do');
        if ($do === 'lend') attempt(fn() => Library::lend(input_int('book_id'), input('borrower_type') === 'staff' ? 'staff' : 'pupil', input('borrower_type') === 'staff' ? input_int('staff_id') : input_int('pupil_id')), 'Book issued.');
        if ($do === 'return') attempt(fn() => Library::giveBack((int) $id, (string) input('condition', 'Good')), 'Return recorded.');
        if ($do === 'book') {
            must('lib.edit');
            attempt(function () {
                if (trim((string) input('title')) === '' || input_int('copies') < 1) throw new DomainError('Title and copies are required.');
                $bid = insert('books', ['isbn' => input('isbn') ?: null, 'title' => input('title'), 'author' => input('author') ?: null, 'category' => input('category') ?: null, 'shelf' => input('shelf') ?: null, 'copies' => input_int('copies')]);
                audit('create', 'books', $bid);
            }, 'Book added to the catalogue.');
        }
        if ($do === 'remind') {
            must('lib.edit');
            $n = 0;
            foreach (rows("SELECT l.*, b.title, p.first_name FROM loans l JOIN books b ON b.id=l.book_id JOIN pupils p ON p.id=l.borrower_id WHERE l.borrower_type='pupil' AND l.returned_on IS NULL AND l.due_on < CURDATE()") as $l) {
                Messaging::toGuardian((int) $l['borrower_id'], 'libover', ['title' => $l['title'], 'name' => $l['first_name'], 'date' => fdate($l['due_on'])], 'lib:' . $l['id'] . ':' . today()); $n++;
            }
            flash('ok', "$n overdue reminder(s) queued.");
        }
        back('app/library');
    }
    $tab = (string) input('tab', 'loans'); $q = trim((string) input('q', ''));
    $d = ['title' => 'Library', 'tab' => $tab, 'q' => $q];
    if ($tab === 'catalogue') {
        $d['books'] = rows('SELECT b.*, (SELECT COUNT(*) FROM loans l WHERE l.book_id=b.id AND l.returned_on IS NULL) out_n FROM books b' . ($q !== '' ? ' WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?' : '') . ' ORDER BY b.title', $q !== '' ? ["%$q%", "%$q%", "%$q%"] : []);
    } else {
        $d['loans'] = rows("SELECT l.*, b.title, IF(l.borrower_type='pupil', CONCAT(p.first_name,' ',p.last_name,' (',c.name,')'), CONCAT(s.title,' ',s.first_name,' ',s.last_name)) borrower FROM loans l JOIN books b ON b.id=l.book_id LEFT JOIN pupils p ON l.borrower_type='pupil' AND p.id=l.borrower_id LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN staff s ON l.borrower_type='staff' AND s.id=l.borrower_id WHERE " . ($tab === 'history' ? 'l.returned_on IS NOT NULL' : 'l.returned_on IS NULL') . ' AND ' . rng_sql('l.out_on') . ' ORDER BY l.due_on LIMIT 200');
        $d['books'] = rows('SELECT id, title FROM books ORDER BY title');
        $d['staff'] = rows("SELECT id, CONCAT(title,' ',first_name,' ',last_name) name FROM staff WHERE status<>'Left' ORDER BY last_name");
    }
    render('app/library', $d, 'app');
}

function page_inventory(?int $id): void
{
    need('inv.view');
    if (is_post()) {
        if (input('do') === 'move') attempt(fn() => Inventory::move((int) $id, (string) input('dir', 'IN'), input_int('qty'), (string) input('note', '')), 'Stock updated.');
        if (input('do') === 'item') {
            must('inv.edit');
            attempt(function () {
                if (trim((string) input('name')) === '') throw new DomainError('Item name is required.');
                $iid = insert('stock_items', ['name' => input('name'), 'category' => input('category', 'General'), 'unit' => input('unit', 'pcs'), 'min_qty' => input_int('min_qty'), 'location' => input('location') ?: null]);
                if (input_int('opening') > 0) insert('stock_moves', ['item_id' => $iid, 'direction' => 'IN', 'qty' => input_int('opening'), 'mdate' => today(), 'note' => 'Opening stock', 'by_name' => current_user()['name']]);
                audit('create', 'stock_items', $iid);
            }, 'Item added.');
        }
        back('app/inventory');
    }
    $items = rows('SELECT i.*, COALESCE((SELECT SUM(IF(direction=\'IN\',qty,-qty)) FROM stock_moves m WHERE m.item_id=i.id),0) qty FROM stock_items i ORDER BY i.category, i.name');
    render('app/inventory', ['title' => 'Inventory & stores', 'items' => $items, 'item' => $id ? row('SELECT * FROM stock_items WHERE id=?', [$id]) : null,
        'moves' => $id ? rows('SELECT * FROM stock_moves WHERE item_id=? ORDER BY id DESC LIMIT 100', [$id]) : rows('SELECT m.*, i.name, i.unit FROM stock_moves m JOIN stock_items i ON i.id=m.item_id WHERE ' . rng_sql('m.mdate') . ' ORDER BY m.id DESC LIMIT 30')], 'app');
}

function page_reports(?int $id): void
{
    need('rep.view');
    $tid = (int) (current_term()['id'] ?? 0);
    $r = (string) input('export', '');
    if ($r !== '') {
        need('rep.export');
        $sc = scope_sql('p.class_id');
        switch ($r) {
            case 'enrolment':
                $data = rows("SELECT l.stage, c.name, SUM(p.sex='M') boys, SUM(p.sex='F') girls, COUNT(*) total FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND $sc GROUP BY c.id ORDER BY l.ord, c.stream");
                $head = ['Stage', 'Class', 'Boys', 'Girls', 'Total']; break;
            case 'attendance':
                $data = rows("SELECT c.name, p.pupil_no, CONCAT(p.first_name,' ',p.last_name), SUM(m.mark IN ('P','L')) present, SUM(m.mark='A') absent, SUM(m.mark='L') late, COUNT(m.mark) days FROM pupils p JOIN classes c ON c.id=p.class_id JOIN register_marks m ON m.pupil_id=p.id JOIN registers r ON r.id=m.register_id JOIN terms t ON t.id=? AND r.rdate BETWEEN t.start_date AND t.end_date WHERE p.status='Active' AND $sc GROUP BY p.id ORDER BY c.name, p.last_name", [$tid]);
                $head = ['Class', 'Pupil ID', 'Name', 'Present', 'Absent', 'Late', 'Days']; break;
            case 'results':
                $data = rows("SELECT c.name, p.pupil_no, CONCAT(p.first_name,' ',p.last_name), rc.average, rc.position, rc.class_size, rc.status FROM report_cards rc JOIN pupils p ON p.id=rc.pupil_id JOIN classes c ON c.id=rc.class_id WHERE rc.term_id=? AND $sc ORDER BY c.name, rc.position", [$tid]);
                $head = ['Class', 'Pupil ID', 'Name', 'Average', 'Position', 'Class size', 'Status']; break;
            case 'payments':
                need('fin.view');
                $data = rows("SELECT py.receipt_no, py.pay_date, p.pupil_no, CONCAT(p.first_name,' ',p.last_name), py.method, py.reference, ROUND(py.amount_p/100,2), py.status, py.kind FROM payments py JOIN pupils p ON p.id=py.pupil_id WHERE py.pay_date BETWEEN (SELECT start_date FROM terms WHERE id=?) AND (SELECT end_date FROM terms WHERE id=?) ORDER BY py.pay_date, py.id", [$tid, $tid]);
                $head = ['Receipt', 'Date', 'Pupil ID', 'Name', 'Method', 'Reference', 'Amount (GHS)', 'Status', 'Kind']; break;
            case 'staff':
                need('staff.view');
                $data = rows("SELECT staff_no, CONCAT(title,' ',first_name,' ',last_name), job_title, employment, phone, ntc_licence, licence_expiry, ssnit_no, status FROM staff ORDER BY last_name");
                $head = ['Staff no', 'Name', 'Job title', 'Employment', 'Phone', 'NTC licence', 'Licence expiry', 'SSNIT', 'Status']; break;
            case 'guardians':
                $data = rows("SELECT DISTINCT CONCAT(g.title,' ',g.first_name,' ',g.last_name), g.phone, g.email, g.occupation FROM guardians g JOIN pupil_guardians pg ON pg.guardian_id=g.id JOIN pupils p ON p.id=pg.pupil_id WHERE p.status='Active' AND $sc ORDER BY g.last_name");
                $head = ['Name', 'Phone', 'Email', 'Occupation']; break;
            default: not_found();
        }
        audit('export', 'reports', $r);
        csv_download($r . '-' . date('Ymd') . '.csv', $head, array_map('array_values', $data));
    }
    $sc = scope_sql('p.class_id');
    render('app/reports', ['title' => 'Reports & exports',
        'enrol' => rows("SELECT l.stage, SUM(p.sex='M') boys, SUM(p.sex='F') girls, COUNT(*) total FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND $sc GROUP BY l.stage ORDER BY MIN(l.ord)"),
        'avg' => rows("SELECT c.name, ROUND(AVG(rc.average),1) avg FROM report_cards rc JOIN classes c ON c.id=rc.class_id JOIN levels l ON l.id=c.level_id WHERE rc.term_id=? AND rc.average IS NOT NULL GROUP BY c.id ORDER BY l.ord, c.stream", [$tid]),
        'fin' => can('fin.view') ? Finance::termSummary($tid) : null], 'app');
}

function page_settings(?int $id): void
{
    need('set.view');
    if (is_post()) {
        must('set.edit');
        $do = input('do');
        if ($do === 'school_live') {
            // School details save one field at a time as soon as the user leaves it; the page answers in JSON
            $k = (string) input('field'); $v = trim((string) input('value', ''));
            $keys = ['school_name', 'school_short', 'motto', 'address', 'region', 'district', 'gps', 'phone', 'email', 'emis_code', 'head_name', 'proprietor_name', 'bank_details', 'momo_merchant'];
            header('Content-Type: application/json');
            if (!in_array($k, $keys, true)) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Unknown field.']); exit; }
            if ($k === 'gps' && $v !== '' && !gps_ok($v)) { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'GhanaPost GPS must look like XX-0000-0000.']); exit; }
            if (in_array($k, ['school_name', 'school_short'], true) && $v === '') { http_response_code(422); echo json_encode(['ok' => false, 'error' => 'This cannot be blank.']); exit; }
            if ($v !== (string) school($k)) { $old = school($k); set_setting($k, $v); audit('update', 'settings', 'school', [$k => $old], [$k => $v]); }
            echo json_encode(['ok' => true, 'field' => $k, 'value' => $v]); exit;
        }
        if ($do === 'school') {
            $keys = ['school_name', 'school_short', 'motto', 'address', 'region', 'district', 'gps', 'phone', 'email', 'emis_code', 'head_name', 'proprietor_name', 'bank_details', 'momo_merchant'];
            attempt(function () use ($keys) {
                if (input('gps') && !gps_ok((string) input('gps'))) throw new DomainError('GhanaPost GPS must look like XX-0000-0000.');
                $old = []; $new = [];
                foreach ($keys as $k) { $v = trim((string) input($k, '')); if ($v !== (string) school($k)) { $old[$k] = school($k); $new[$k] = $v; set_setting($k, $v); } }
                if ($new) audit('update', 'settings', 'school', $old, $new);
            }, 'School details saved.');
        }
        if ($do === 'rules') {
            $num = ['ca_max', 'ca_weight', 'ex_max', 'ex_weight', 'chronic_threshold_pct', 'promo_min_average', 'promo_min_attendance', 'promo_conditional_band', 'sibling_discount_pct', 'mass_approval_threshold', 'library_loan_days', 'library_max_loans'];
            $flags = ['notify_absent', 'notify_late', 'sms_receipts', 'momo_needs_verification'];
            attempt(function () use ($num, $flags) {
                if ((float) input('ca_weight') + (float) input('ex_weight') != 100) throw new DomainError('CA weight and exam weight must add up to 100.');
                $old = []; $new = [];
                foreach ($num as $k) { $v = (string) (float) input($k, 0); if ($v !== (string) (float) school($k)) { $old[$k] = school($k); $new[$k] = $v; set_setting($k, $v); } }
                foreach ($flags as $k) { $v = input($k) ? '1' : '0'; if ($v !== (string) school($k)) { $old[$k] = school($k); $new[$k] = $v; set_setting($k, $v); } }
                if ($new) audit('update', 'settings', 'rules', $old, $new);
            }, 'Rules saved. New mark sheets use the new CA/exam weights; existing ones keep theirs.');
        }
        if ($do === 'year') {
            attempt(function () {
                $n = trim((string) input('name'));
                if (!preg_match('/^\d{4}\/\d{4}$/', $n)) throw new DomainError('Year name must look like 2027/2028.');
                if (!input('start_date') || !input('end_date') || input('end_date') <= input('start_date')) throw new DomainError('Check the dates.');
                $yid = insert('academic_years', ['name' => $n, 'start_date' => input('start_date'), 'end_date' => input('end_date'), 'status' => 'Planned']);
                audit('create', 'academic_years', $yid, null, ['name' => $n]);
            }, 'Academic year created. Add its three terms next.');
        }
        if ($do === 'term') {
            attempt(function () {
                $y = row('SELECT * FROM academic_years WHERE id=?', [input_int('year_id')]);
                if (!$y || !input('start_date') || !input('end_date') || input('end_date') <= input('start_date')) throw new DomainError('Check the year and dates.');
                if (input('start_date') < $y['start_date'] || input('end_date') > $y['end_date']) throw new DomainError('Term must fall inside the academic year.');
                $tid = insert('terms', ['year_id' => $y['id'], 'name' => input('name', 'Term 1'), 'start_date' => input('start_date'), 'end_date' => input('end_date'), 'fee_due' => input('fee_due') ?: null, 'mid_break_from' => input('mid_break_from') ?: null, 'mid_break_to' => input('mid_break_to') ?: null]);
                audit('create', 'terms', $tid);
            }, 'Term added.');
        }
        if ($do === 'current_term') {
            attempt(function () {
                $t = row('SELECT * FROM terms WHERE id=?', [input_int('term_id')]);
                if (!$t) throw new DomainError('Choose a term.');
                if ((int) $t['year_id'] !== current_year_id()) throw new DomainError('That term belongs to another year — use “Activate year” for year changes.');
                $old = setting('current_term_id');
                q("UPDATE terms SET status='Closed' WHERE id=?", [$old]); q("UPDATE terms SET status='Active' WHERE id=?", [$t['id']]);
                set_setting('current_term_id', $t['id']);
                audit('update', 'settings', 'current_term_id', ['v' => $old], ['v' => $t['id']]);
            }, 'Current term changed.');
        }
        if ($do === 'activate_year') {
            $n = attempt(fn() => activate_year(input_int('year_id')));
            flash('ok', "Academic year activated. $n pupil(s) moved into their new classes.");
        }
        if ($do === 'holiday') {
            attempt(function () {
                if (!input('hdate') || trim((string) input('name')) === '') throw new DomainError('Date and name are required.');
                insert('holidays', ['hdate' => input('hdate'), 'name' => input('name')]); audit('create', 'holidays', input('hdate'));
            }, 'Holiday added. Registers will not be expected that day.');
        }
        back('app/settings');
    }
    render('app/settings', ['title' => 'School settings', 'tab' => (string) input('tab', 'school'),
        'years' => rows('SELECT * FROM academic_years ORDER BY start_date DESC'), 'terms' => all_terms(), 'holidays' => rows('SELECT * FROM holidays WHERE hdate >= CURDATE() - INTERVAL 60 DAY ORDER BY hdate'),
        'bands' => rows('SELECT * FROM grade_bands ORDER BY scale, min_score DESC')], 'app');
}

function page_users(?int $id): void
{
    need('usr.manage');
    if (is_post()) {
        $do = input('do');
        if ($do === 'create') {
            attempt(function () {
                $un = strtolower(trim((string) input('username'))); $role = (string) input('role');
                if (!preg_match('/^[a-z0-9._-]{3,40}$/', $un)) throw new DomainError('Username: 3–40 letters, digits, dot, dash or underscore.');
                if (!isset(ROLES[$role]) || in_array($role, ['parent', 'pupil'], true)) throw new DomainError('Choose a staff role. Parent and pupil logins are created from their records.');
                if (val('SELECT 1 FROM users WHERE username=?', [$un])) throw new DomainError('Username already taken.');
                $pw = make_code(10);
                $uid = insert('users', ['username' => $un, 'name' => trim((string) input('name')) ?: $un, 'role' => $role, 'staff_id' => input_int('staff_id') ?: null, 'email' => input('email') ?: null, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change' => 1]);
                audit('create', 'users', $uid, null, ['username' => $un, 'role' => $role]);
                flash('ok', "User created. Temporary password: $pw — give it to the person privately; they must change it at first sign-in.");
            });
        }
        if ($do === 'role') {
            attempt(function () use ($id) {
                $role = (string) input('role'); $u = row('SELECT * FROM users WHERE id=?', [$id]);
                if (!isset(ROLES[$role]) || in_array($role, ['parent', 'pupil'], true) || in_array($u['role'], ['parent', 'pupil'], true)) throw new DomainError('Invalid role change.');
                if ((int) $id === (int) current_user()['id']) throw new DomainError('You cannot change your own role.');
                update('users', ['role' => $role], 'id=?', [$id]); audit('role', 'users', $id, ['role' => $u['role']], ['role' => $role]);
            }, 'Role changed.');
        }
        if ($do === 'reset') {
            attempt(function () use ($id) {
                $pw = make_code(10);
                update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change' => 1, 'failed_logins' => 0, 'locked_until' => null], 'id=?', [$id]);
                audit('reset-password', 'users', $id);
                flash('ok', "Password reset. Temporary password: $pw");
            });
        }
        if ($do === 'active') {
            attempt(function () use ($id) {
                if ((int) $id === (int) current_user()['id']) throw new DomainError('You cannot deactivate yourself.');
                $a = input('active') === '1' ? 1 : 0;
                update('users', ['active' => $a, 'failed_logins' => 0, 'locked_until' => null], 'id=?', [$id]); audit($a ? 'activate' : 'deactivate', 'users', $id);
            }, 'Account updated.');
        }
        back('app/users');
    }
    $role = (string) input('role', ''); $q = trim((string) input('q', ''));
    $w = '1=1'; $p = [];
    if ($role !== '') { $w .= ' AND u.role=?'; $p[] = $role; }
    if ($q !== '') { $w .= ' AND (u.username LIKE ? OR u.name LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
    $total = (int) val("SELECT COUNT(*) FROM users u WHERE $w", $p);
    $pg = paginate($total, 500);
    render('app/users', ['title' => 'Users & roles', 'role' => $role, 'q' => $q, 'pg' => $pg,
        'list' => rows("SELECT u.* FROM users u WHERE $w ORDER BY u.role IN ('parent','pupil'), u.role, u.username LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
        'counts' => array_column(rows('SELECT role, COUNT(*) n FROM users GROUP BY role'), 'n', 'role'),
        'staff' => rows("SELECT s.id, CONCAT(s.title,' ',s.first_name,' ',s.last_name) name FROM staff s WHERE s.status<>'Left' AND NOT EXISTS (SELECT 1 FROM users u WHERE u.staff_id=s.id) ORDER BY s.last_name")], 'app');
}

function page_audit(?int $id): void
{
    need('aud.view');
    $ent = (string) input('entity', ''); $act = (string) input('action', ''); $q = trim((string) input('q', ''));
    $w = rng_sql('occurred_at'); $p = [];
    if ($ent !== '') { $w .= ' AND entity=?'; $p[] = $ent; }
    if ($act !== '') { $w .= ' AND action=?'; $p[] = $act; }
    if ($q !== '') { $w .= ' AND (actor LIKE ? OR entity_id LIKE ? OR reason LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
    $total = (int) val("SELECT COUNT(*) FROM audit_events WHERE $w", $p);
    $pg = paginate($total, 500);
    $chain = input('verify') ? audit_verify_chain() : null;
    render('app/audit', ['title' => 'Audit trail', 'pg' => $pg, 'ent' => $ent, 'act' => $act, 'q' => $q, 'chain' => $chain, 'total' => $total,
        'list' => rows("SELECT * FROM audit_events WHERE $w ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
        'entities' => array_column(rows('SELECT DISTINCT entity FROM audit_events ORDER BY entity'), 'entity'),
        'actions' => array_column(rows('SELECT DISTINCT action FROM audit_events ORDER BY action'), 'action')], 'app');
}
