<?php
/**
 * Immunisation-due and NHIS-renewal reminders (the specification's Imm and NHIS).
 * Imm: for every under-five, the next GHS EPI dose not yet recorded; guardians are messaged at each
 * configured step before the appointment (14, 7, 3, 1 days) and on the morning itself, then once a
 * week for a missed dose while it is inside the grace window. NHIS: from the lead time before a card
 * expires, guardians are reminded every repeat interval until a new expiry date is recorded.
 * Both run at most once a day/hour when the health page is opened — no cron needed.
 */
final class Imm
{
    const EPI = [
        ['BCG', 0], ['OPV 0', 0], ['Hepatitis B (birth)', 0],
        ['Penta 1 / OPV 1 / PCV 1 / Rota 1', 1.5], ['Penta 2 / OPV 2 / PCV 2 / Rota 2', 2.5], ['Penta 3 / OPV 3 / PCV 3 / IPV', 3.5],
        ['Malaria vaccine dose 1', 6], ['Vitamin A (first dose)', 6], ['Malaria vaccine dose 2', 7],
        ['Measles-Rubella 1 + Yellow Fever', 9], ['Malaria vaccine dose 3', 9],
        ['Measles-Rubella 2 + Meningitis A', 18], ['Malaria vaccine dose 4', 24],
    ];

    public static function cfg(): array
    {
        $st = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) setting('imm_steps', '14,7,3,1'))), fn($x) => $x > 0 && $x < 366)));
        rsort($st);
        $ch = array_values(array_filter(explode(',', (string) setting('imm_channels', 'SMS,WhatsApp'))));
        return ['enabled' => setting('imm_enabled', '1') === '1', 'steps' => array_merge($st ?: [14, 7, 3, 1], [0]), 'dueHour' => max(0, min(23, (int) setting('imm_hour', 6))),
            'graceDays' => max(0, min(180, (int) setting('imm_grace', 30))), 'channels' => $ch ?: ['SMS'],
            'tellTeacher' => setting('imm_tell_teacher', '1') === '1', 'tellPupil' => setting('imm_tell_pupil', '1') === '1'];
    }

    public static function dueDate(string $dob, float $months): string { return date('Y-m-d', strtotime($dob . ' +' . (int) round($months * 30.44) . ' days')); }

    public static function ageMonths(string $dob): int { $a = new DateTimeImmutable($dob); $b = new DateTimeImmutable(today()); $d = $a->diff($b); return $d->y * 12 + $d->m; }

    /** Active under-fives with their class, guardian and recorded doses. */
    public static function children(): array
    {
        $out = [];
        foreach (rows("SELECT p.*, c.name class_name, c.teacher_id FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' AND p.dob > ? ORDER BY p.dob DESC", [date('Y-m-d', strtotime('-60 months'))]) as $p) $out[(int) $p['id']] = $p;
        return $out;
    }

    public static function had(int $pid): array
    {
        return rows('SELECT * FROM immunisations WHERE pupil_id=? AND given_on IS NOT NULL ORDER BY given_on DESC', [$pid]);
    }

    /** The next dose this child has not had. */
    public static function next(array $p): ?array
    {
        $had = array_column(self::had((int) $p['id']), 'vaccine', 'vaccine');
        foreach (self::EPI as [$v, $m]) {
            if (isset($had[$v])) continue;
            $due = self::dueDate($p['dob'], $m);
            $days = (int) (new DateTimeImmutable(today()))->diff(new DateTimeImmutable($due))->format('%r%a');
            return ['p' => $p, 'vaccine' => $v, 'months' => $m, 'due' => $due, 'days' => $days, 'overdue' => $days < 0];
        }
        return null;
    }

    /** Children with a dose coming up inside the window, or missed within the grace period. */
    public static function due(?int $window = null): array
    {
        $c = self::cfg(); $w = $window ?? max($c['steps']);
        $out = [];
        foreach (self::children() as $p) { $r = self::next($p); if ($r && $r['days'] <= $w && $r['days'] >= -$c['graceDays']) $out[] = $r + ['log' => self::log($r)]; }
        usort($out, fn($a, $b) => $a['days'] <=> $b['days']);
        return $out;
    }

    /** Steps already sent for this appointment: [step => sent_at] (-1 = missed-dose note, latest). */
    public static function log(array $r): array
    {
        $l = [];
        foreach (rows('SELECT step, MAX(sent_at) at FROM imm_reminders WHERE pupil_id=? AND vaccine=? AND due_on=? GROUP BY step', [$r['p']['id'], $r['vaccine'], $r['due']]) as $x) $l[(int) $x['step']] = $x['at'];
        return $l;
    }

    /** The reminder step owed now: the nearest one not yet sent (null = nothing owed). */
    public static function step(array $r): ?int
    {
        $c = self::cfg(); $sent = $r['log'] ?? self::log($r);
        if ($r['days'] < 0) return empty($sent[-1]) || (time() - strtotime($sent[-1])) > 7 * 86400 ? -1 : null;
        $steps = $c['steps']; sort($steps);
        foreach ($steps as $s) {
            if ($s === 0) { if ($r['days'] !== 0 || (int) date('G') < $c['dueHour']) continue; return isset($sent[0]) ? null : 0; }
            if ($r['days'] <= $s) return isset($sent[$s]) ? null : $s;
        }
        return null;
    }

    public static function remind(array $r, int $step, string $why): string
    {
        $c = self::cfg(); $p = $r['p'];
        $when = $r['days'] < 0 ? 'overdue' : ($r['days'] === 0 ? 'TODAY' : ($r['days'] === 1 ? 'TOMORROW' : 'in ' . $r['days'] . ' days'));
        $body = Messaging::tpl($r['overdue'] ? 'immx' : 'imm', ['name' => $p['first_name'] . ' ' . $p['last_name'], 'class' => (string) $p['class_name'], 'vaccine' => $r['vaccine'], 'date' => fdate($r['due']), 'when' => $when, 'days' => abs($r['days'])]);
        $g = primary_guardian((int) $p['id']);
        $out = [];
        foreach ($c['channels'] as $ch) {
            $ok = $g && phone_ok((string) $g['phone']);
            if ($ok) Messaging::queue($ch, $g['phone'], trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']), $body, null, 'imm:' . $p['id'] . ':' . $r['due'] . ':' . $step . ':' . date('YmdHis') . ':' . $ch);
            $out[] = $ch . ':' . ($ok ? 1 : 0);
        }
        $lbl = $step < 0 ? abs($r['days']) . ' days overdue' : ($step === 0 ? 'today' : 'in ' . $r['days'] . ' days');
        if ($c['tellTeacher'] && $p['teacher_id'] && ($uid = val('SELECT id FROM users WHERE staff_id=? AND active=1', [$p['teacher_id']]))) Messaging::notifyUser((int) $uid, 'Immunisation ' . $lbl . ': ' . $p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['class_name'] . ') — ' . $r['vaccine'], 'app/health?tab=due');
        if ($c['tellPupil'] && ($uid = val('SELECT id FROM users WHERE pupil_id=? AND active=1', [$p['id']]))) Messaging::notifyUser((int) $uid, 'Immunisation ' . $lbl . ' — ' . $r['vaccine'], 'portal');
        $res = implode(' · ', $out);
        insert('imm_reminders', ['pupil_id' => $p['id'], 'vaccine' => $r['vaccine'], 'due_on' => $r['due'], 'step' => $step, 'channels' => implode(' + ', $c['channels']), 'why' => $why, 'result' => $res]);
        audit('create', 'health_profiles', (int) $p['id'], null, ['immReminder' => $p['first_name'] . ' ' . $p['last_name'], 'vaccine' => $r['vaccine'], 'step' => $step]);
        return $res;
    }

    public static function run(bool $force = false): int
    {
        if (!self::cfg()['enabled'] && !$force) return 0;
        $sent = 0;
        foreach (self::due() as $r) { $s = self::step($r); if ($s === null) continue; self::remind($r, $s, $force ? 'manual' : 'schedule'); $sent++; }
        set_setting('imm_last_sweep', date('Y-m-d H:i:s'));
        if ($sent) Messaging::notifyRole('nurse', $sent . ' immunisation reminder' . ($sent === 1 ? '' : 's') . ' sent to guardians.', 'app/health?tab=due');
        return $sent;
    }

    /** At most once an hour, so the morning note goes out on the day itself. */
    public static function sweep(): void
    {
        if (!self::cfg()['enabled']) return;
        $last = (string) setting('imm_last_sweep', '');
        if ($last && time() - strtotime($last) < 55 * 60) return;
        self::run();
    }

    public static function record(int $pid, string $vaccine, string $date, string $by): void
    {
        must('hlt.edit');
        if (!in_array($vaccine, array_column(self::EPI, 0), true)) throw new DomainError('Unknown vaccine.');
        if (!rng_date_ok($date) || $date > today()) throw new DomainError('The date given cannot be in the future.');
        $p = row('SELECT dob FROM pupils WHERE id=?', [$pid]);
        if (!$p) throw new DomainError('Pupil not found.');
        if ($date < $p['dob']) throw new DomainError('The date given is before the child’s date of birth.');
        if (val('SELECT 1 FROM immunisations WHERE pupil_id=? AND vaccine=? AND given_on IS NOT NULL', [$pid, $vaccine])) throw new DomainError('This dose is already recorded.');
        $m = 0; foreach (self::EPI as [$v, $mm]) if ($v === $vaccine) $m = $mm;
        $id = insert('immunisations', ['pupil_id' => $pid, 'vaccine' => $vaccine, 'due_on' => self::dueDate($p['dob'], $m), 'given_on' => $date, 'source' => mb_substr(trim($by) ?: 'CWC / RCH clinic', 0, 80)]);
        audit('create', 'immunisations', $id, null, ['pupil' => $pid, 'vaccine' => $vaccine, 'date' => $date]);
    }
}

final class Nhis
{
    public static function cfg(): array
    {
        $ch = array_values(array_filter(explode(',', (string) setting('nhis_channels', 'SMS,WhatsApp'))));
        return ['enabled' => setting('nhis_enabled', '1') === '1', 'leadDays' => max(7, (int) setting('nhis_lead', 60)), 'repeatDays' => max(1, (int) setting('nhis_repeat', 7)),
            'channels' => $ch ?: ['SMS'], 'tellTeacher' => setting('nhis_tell_teacher', '1') === '1', 'tellPupil' => setting('nhis_tell_pupil', '1') === '1'];
    }

    public static function due(?int $lead = null): array
    {
        $n = $lead ?? self::cfg()['leadDays'];
        $sent = []; foreach (rows('SELECT pupil_id, COUNT(*) n, MAX(sent_at) last FROM nhis_reminders GROUP BY pupil_id') as $r) $sent[(int) $r['pupil_id']] = $r;
        $out = [];
        foreach (rows("SELECT h.*, p.id, p.first_name, p.last_name, p.sex, p.pupil_no, c.name class_name, c.teacher_id FROM health_profiles h JOIN pupils p ON p.id=h.pupil_id AND p.status='Active' LEFT JOIN classes c ON c.id=p.class_id WHERE h.nhis_expiry IS NOT NULL") as $p) {
            $d = (int) (new DateTimeImmutable(today()))->diff(new DateTimeImmutable($p['nhis_expiry']))->format('%r%a');
            if ($d > $n) continue;
            $h = $sent[(int) $p['id']] ?? null;
            $out[] = ['p' => $p, 'days' => $d, 'expired' => $d < 0, 'sent' => $h ? (int) $h['n'] : 0, 'last' => $h['last'] ?? null];
        }
        usort($out, fn($a, $b) => $a['days'] <=> $b['days']);
        return $out;
    }

    public static function fresh(array $r): bool { return $r['last'] && (time() - strtotime($r['last'])) < self::cfg()['repeatDays'] * 86400; }

    public static function remind(array $r, string $why): string
    {
        $c = self::cfg(); $p = $r['p'];
        $body = Messaging::tpl($r['expired'] ? 'nhisx' : 'nhis', ['name' => $p['first_name'] . ' ' . $p['last_name'], 'class' => (string) $p['class_name'], 'date' => fdate($p['nhis_expiry']), 'no' => $p['nhis_no'] ?: '—', 'days' => $r['days'] === 0 ? 'today' : ($r['days'] === 1 ? 'in 1 day' : 'in ' . $r['days'] . ' days')]);
        $g = primary_guardian((int) $p['id']);
        $out = [];
        foreach ($c['channels'] as $ch) {
            $ok = $g && phone_ok((string) $g['phone']);
            if ($ok) Messaging::queue($ch, $g['phone'], trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']), $body, null, 'nhis:' . $p['id'] . ':' . date('YmdHis') . ':' . $ch);
            $out[] = $ch . ':' . ($ok ? 1 : 0);
        }
        if ($c['tellTeacher'] && $p['teacher_id'] && ($uid = val('SELECT id FROM users WHERE staff_id=? AND active=1', [$p['teacher_id']]))) Messaging::notifyUser((int) $uid, 'NHIS ' . ($r['expired'] ? 'expired' : 'expiring') . ': ' . $p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['class_name'] . ') — ' . fdate($p['nhis_expiry']), 'app/health?tab=nhis');
        if ($c['tellPupil'] && ($uid = val('SELECT id FROM users WHERE pupil_id=? AND active=1', [$p['id']]))) Messaging::notifyUser((int) $uid, 'NHIS ' . ($r['expired'] ? 'expired' : 'renewal') . ' — please remind your parent or guardian to renew your NHIS card.', 'portal');
        $res = implode(' · ', $out);
        insert('nhis_reminders', ['pupil_id' => $p['id'], 'days' => $r['days'], 'channels' => implode(' + ', $c['channels']), 'why' => $why, 'result' => $res]);
        audit('create', 'health_profiles', (int) $p['id'], null, ['nhisReminder' => $p['first_name'] . ' ' . $p['last_name'], 'days' => $r['days']]);
        return $res;
    }

    public static function run(bool $force = false): int
    {
        if (!self::cfg()['enabled'] && !$force) return 0;
        $sent = 0;
        foreach (self::due() as $r) if ($force || !self::fresh($r)) { self::remind($r, $r['sent'] ? 'weekly' : 'first notice'); $sent++; }
        set_setting('nhis_last_sweep', today());
        if ($sent) Messaging::notifyRole('nurse', $sent . ' NHIS renewal reminder' . ($sent === 1 ? '' : 's') . ' sent to guardians.', 'app/health?tab=nhis');
        return $sent;
    }

    public static function sweep(): void { if (self::cfg()['enabled'] && setting('nhis_last_sweep') !== today()) self::run(); }

    public static function renew(int $pid, string $no, string $expiry): void
    {
        must('hlt.edit');
        if (!val('SELECT 1 FROM health_profiles WHERE pupil_id=?', [$pid])) throw new DomainError('No health profile for this pupil.');
        if (!rng_date_ok($expiry) || $expiry <= today()) throw new DomainError('The new expiry date must be in the future.');
        if (trim($no) === '') throw new DomainError('Enter the NHIS card number.');
        $before = row('SELECT nhis_no, nhis_expiry FROM health_profiles WHERE pupil_id=?', [$pid]);
        update('health_profiles', ['nhis_no' => trim($no), 'nhis_expiry' => $expiry], 'pupil_id=?', [$pid]);
        q('DELETE FROM nhis_reminders WHERE pupil_id=?', [$pid]);
        audit('update', 'health_profiles', $pid, $before, ['nhis_no' => trim($no), 'nhis_expiry' => $expiry], 'NHIS renewed');
    }
}
