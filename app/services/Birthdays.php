<?php
/**
 * Birthday greetings (the specification's Bday module): pupils (sent to their guardians), parents and
 * staff are greeted by SMS / WhatsApp on the day — at most once per person per year (bday_wishes is unique
 * on kind + person + year). Rules live in settings (bday_*).
 */
final class Birthdays
{
    public static function cfg(): array
    {
        $ch = array_values(array_filter(explode(',', (string) setting('bday_channels', 'SMS'))));
        return [
            'enabled' => (bool) setting('bday_enabled', '1'), 'hour' => (int) setting('bday_hour', '7'), 'ahead' => max(1, (int) setting('bday_ahead', '14')),
            'pupils' => (bool) setting('bday_pupils', '1'), 'guardians' => (bool) setting('bday_guardians', '1'), 'staff' => (bool) setting('bday_staff', '1'),
            'channels' => $ch ?: ['SMS'], 'tellTeacher' => (bool) setting('bday_tell_teacher', '1'), 'tellHead' => (bool) setting('bday_tell_head', '0'),
        ];
    }

    /** Everyone who can have a birthday: active pupils, guardians of active pupils, active staff. */
    public static function people(): array
    {
        $scope = scope_sql('p.class_id');
        $out = [];
        foreach (rows("SELECT p.id, p.first_name, p.last_name, p.sex, p.dob, c.name AS cls, p.class_id FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' AND $scope") as $r)
            $out[] = ['kind' => 'Pupil', 'id' => (int) $r['id'], 'name' => $r['first_name'] . ' ' . $r['last_name'], 'sex' => $r['sex'], 'where' => $r['cls'], 'dob' => $r['dob'], 'class_id' => (int) $r['class_id']];
        if (class_scope() === null) {
            foreach (rows("SELECT DISTINCT g.id, g.title, g.first_name, g.last_name, g.sex, g.dob, g.phone FROM guardians g JOIN pupil_guardians pg ON pg.guardian_id=g.id JOIN pupils p ON p.id=pg.pupil_id AND p.status='Active'") as $r)
                $out[] = ['kind' => 'Guardian', 'id' => (int) $r['id'], 'name' => trim($r['title'] . ' ' . $r['first_name'] . ' ' . $r['last_name']), 'sex' => $r['sex'], 'where' => 'Parent / guardian', 'dob' => $r['dob'], 'phone' => $r['phone']];
            foreach (rows("SELECT id, title, first_name, last_name, sex, dob, phone, job_title FROM staff WHERE status='Active'") as $r)
                $out[] = ['kind' => 'Staff', 'id' => (int) $r['id'], 'name' => trim($r['title'] . ' ' . $r['first_name'] . ' ' . $r['last_name']), 'sex' => $r['sex'], 'where' => $r['job_title'], 'dob' => $r['dob'], 'phone' => $r['phone']];
        }
        return $out;
    }

    /** Birthdays falling between two dates (inclusive), soonest first; each row says how far from today and whether it was greeted. */
    public static function range(string $from, string $to): array
    {
        $today = new DateTimeImmutable(today());
        $sent = [];
        foreach (rows('SELECT kind, person_id, yr FROM bday_wishes WHERE yr BETWEEN ? AND ?', [(int) substr($from, 0, 4), (int) substr($to, 0, 4)]) as $w) $sent[$w['kind'] . $w['person_id'] . '-' . $w['yr']] = true;
        $out = [];
        foreach (self::people() as $p) {
            if (!$p['dob'] || str_starts_with($p['dob'], '0000')) continue;
            [$by, $bm, $bd] = array_map('intval', explode('-', $p['dob']));
            for ($y = (int) substr($from, 0, 4); $y <= (int) substr($to, 0, 4); $y++) {
                $d = ($bm === 2 && $bd === 29 && !checkdate(2, 29, $y)) ? sprintf('%d-02-28', $y) : sprintf('%d-%02d-%02d', $y, $bm, $bd);
                if ($d < $from || $d > $to || $y < $by) continue;
                $days = (int) $today->diff(new DateTimeImmutable($d))->format('%r%a');
                $out[] = $p + ['on' => $d, 'days' => $days, 'turns' => $y - $by, 'greeted' => isset($sent[$p['kind'] . $p['id'] . '-' . $y])];
            }
        }
        usort($out, fn($a, $b) => [$a['on'], $a['name']] <=> [$b['on'], $b['name']]);
        return $out;
    }

    public static function today(): array { return self::range(today(), today()); }

    /** Records with no date of birth (cannot be greeted). */
    public static function missing(): array
    {
        return array_values(array_filter(self::people(), fn($p) => !$p['dob'] || str_starts_with($p['dob'], '0000')));
    }

    /** Greet one person now; false when already greeted this year or there is no one to send to. */
    public static function wish(array $r, string $why): bool
    {
        $c = self::cfg(); $yr = (int) substr($r['on'] ?? today(), 0, 4);
        if (val('SELECT 1 FROM bday_wishes WHERE kind=? AND person_id=? AND yr=?', [$r['kind'], $r['id'], $yr])) return false;
        $first = explode(' ', $r['name']);
        if ($r['kind'] === 'Pupil') {
            $g = primary_guardian($r['id']);
            if (!$g || !phone_ok($g['phone'])) return false;
            $to = $g['phone']; $toName = $g['title'] . ' ' . $g['last_name'];
            $body = Messaging::tpl('birthday', ['name' => $first[0], 'age' => $r['turns']]);
        } else {
            if (empty($r['phone']) || !phone_ok($r['phone'])) return false;
            $to = $r['phone']; $toName = $r['name'];
            $body = Messaging::tpl('birthday_adult', ['name' => $r['name']]);
        }
        try {
            insert('bday_wishes', ['kind' => $r['kind'], 'person_id' => $r['id'], 'yr' => $yr, 'age' => $r['turns'], 'channels' => implode(' + ', $c['channels']), 'why' => $why, 'sent_by' => current_user()['id'] ?? null]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return false; throw $e;
        }
        foreach ($c['channels'] as $ch) Messaging::queue($ch, $to, $toName, $body, null, 'bday:' . $r['kind'] . ':' . $r['id'] . ':' . $yr . ':' . $ch);
        if ($r['kind'] === 'Pupil' && $c['tellTeacher']) {
            $tu = val('SELECT u.id FROM users u JOIN classes c ON c.teacher_id=u.staff_id WHERE c.id=? AND u.active=1 LIMIT 1', [$r['class_id'] ?? 0]);
            if ($tu) Messaging::notifyUser((int) $tu, '🎂 ' . $r['name'] . ' turns ' . $r['turns'] . ' today.', 'app/pupils/' . $r['id']);
        }
        if ($c['tellHead']) Messaging::notifyRole('head', '🎂 ' . $r['name'] . ' (' . strtolower($r['kind'] === 'Guardian' ? 'parent' : $r['kind']) . ') has a birthday today.', 'app/birthdays');
        return true;
    }

    /** Today's greetings still to go out, honouring the group switches. */
    public static function pending(): array
    {
        $c = self::cfg();
        return array_values(array_filter(self::today(), fn($r) => !$r['greeted']
            && ($r['kind'] === 'Pupil' ? $c['pupils'] : ($r['kind'] === 'Guardian' ? $c['guardians'] : $c['staff']))));
    }

    public static function run(string $why = 'sent by hand'): int
    {
        $n = 0;
        foreach (self::pending() as $r) if (self::wish($r, $why)) $n++;
        if ($n) audit('send', 'birthdays', null, null, ['greetings' => $n, 'why' => $why]);
        return $n;
    }

    /** Called on staff page loads: once a day, after the configured hour, greets everyone due (no cron needed). */
    public static function autoRun(): void
    {
        $c = self::cfg();
        if (!$c['enabled'] || (int) date('G') < $c['hour'] || setting('bday_last_run') === today()) return;
        q('REPLACE INTO settings (k, v) VALUES (?, ?)', ['bday_last_run', today()]);
        // whole school, whatever the signed-in user's scope
        $u = $_SESSION['uid'] ?? null;
        $sys = val("SELECT id FROM users WHERE role='super' AND active=1 ORDER BY id LIMIT 1");
        if (!$sys) return;
        $_SESSION['uid'] = (int) $sys;
        try { self::run('automatic'); } finally { if ($u === null) unset($_SESSION['uid']); else $_SESSION['uid'] = $u; }
    }
}
