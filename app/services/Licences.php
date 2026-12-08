<?php
/**
 * NTC licence renewal reminders (the specification's Lic).
 * A teacher may not be in front of a class on an expired NTC licence. From the lead time (60 days by
 * default) the holder is messaged on SMS / WhatsApp and reminded every repeat interval (7 days) until a
 * new expiry date is recorded; the head and the school administrator are told inside the app.
 */
final class Licences
{
    public static function cfg(): array
    {
        $ch = array_values(array_filter(explode(',', (string) setting('lic_channels', 'SMS,WhatsApp'))));
        return [
            'enabled' => setting('lic_enabled', '1') === '1',
            'leadDays' => max(7, (int) setting('lic_lead', 60)),
            'repeatDays' => max(1, (int) setting('lic_repeat', 7)),
            'channels' => $ch ?: ['SMS'],
            'tellHead' => setting('lic_tell_head', '1') === '1',
            'tellHR' => setting('lic_tell_admin', '1') === '1',
        ];
    }

    /** Roles that must hold a licence. */
    public static function needs(array $s): bool { return (bool) preg_match('/Teacher|Caregiver|Head|Coordinator/i', (string) $s['job_title']); }

    public static function daysLeft(array $s): ?int
    {
        return $s['licence_expiry'] ? (int) (new DateTimeImmutable(today()))->diff(new DateTimeImmutable($s['licence_expiry']))->format('%r%a') : null;
    }

    /** Active staff whose licence expires within $lead days (or has expired), soonest first, with their reminder history. */
    public static function due(?int $lead = null): array
    {
        $n = $lead ?? self::cfg()['leadDays'];
        $sent = [];
        foreach (rows('SELECT staff_id, COUNT(*) n, MAX(sent_at) last FROM lic_reminders GROUP BY staff_id') as $r) $sent[(int) $r['staff_id']] = $r;
        $out = [];
        foreach (rows("SELECT * FROM staff WHERE status='Active' AND ntc_licence IS NOT NULL AND ntc_licence<>'' AND licence_expiry IS NOT NULL") as $s) {
            $d = self::daysLeft($s);
            if ($d === null || $d > $n) continue;
            $h = $sent[(int) $s['id']] ?? null;
            $out[] = ['s' => $s, 'days' => $d, 'expired' => $d < 0, 'sent' => $h ? (int) $h['n'] : 0, 'last' => $h['last'] ?? null];
        }
        usort($out, fn($a, $b) => $a['days'] <=> $b['days']);
        return $out;
    }

    /** Teaching staff with no licence on file at all — a separate compliance problem. */
    public static function missing(): array
    {
        return array_values(array_filter(rows("SELECT * FROM staff WHERE status='Active' AND (ntc_licence IS NULL OR ntc_licence='') ORDER BY last_name"), [self::class, 'needs']));
    }

    /** Reminded within the repeat interval already. */
    public static function fresh(array $r): bool
    {
        return $r['last'] && (time() - strtotime($r['last'])) < self::cfg()['repeatDays'] * 86400;
    }

    public static function text(array $r): string
    {
        $d = $r['days'];
        return Messaging::tpl($r['expired'] ? 'ntcx' : 'ntc', ['name' => staff_name($r['s']), 'no' => $r['s']['ntc_licence'] ?: '—',
            'date' => fdate($r['s']['licence_expiry'], 'd M Y'), 'days' => abs($d), 'when' => $d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : 'in ' . $d . ' days')]);
    }

    public static function remind(array $r, string $why): string
    {
        $c = self::cfg(); $s = $r['s'];
        $body = self::text($r);
        $out = [];
        foreach ($c['channels'] as $ch) {
            $ok = $s['phone'] && phone_ok($s['phone']);
            if ($ok) Messaging::queue($ch, $s['phone'], staff_name($s), $body, null, 'ntc:' . $s['id'] . ':' . date('Y-m-d-His') . ':' . $ch);
            $out[] = $ch . ':' . ($ok ? 1 : 0);
        }
        $note = 'NTC licence ' . ($r['expired'] ? 'EXPIRED' : 'expires ' . fdate($s['licence_expiry'], 'd M Y')) . ': ' . staff_name($s) . ' (' . $s['staff_no'] . ')';
        if ($c['tellHead']) Messaging::notifyRole('head', $note, 'app/staff?tab=lic');
        if ($c['tellHR']) Messaging::notifyRole('admin', $note, 'app/staff?tab=lic');
        $uid = val('SELECT id FROM users WHERE staff_id=? AND active=1', [$s['id']]);
        if ($uid) Messaging::notifyUser((int) $uid, ($r['expired'] ? 'NTC licence expired' : 'NTC licence renewal') . ' — please renew on the NTC portal and give the office a copy.', 'app/staff?tab=lic');
        $res = implode(' · ', $out);
        insert('lic_reminders', ['staff_id' => $s['id'], 'days' => $r['days'], 'channels' => implode(' + ', $c['channels']), 'why' => $why, 'result' => $res]);
        audit('create', 'staff', (int) $s['id'], null, ['licReminder' => staff_name($s), 'days' => $r['days'], 'channels' => implode('+', $c['channels'])]);
        return $res;
    }

    /** Remind everyone due who has not been reminded within the repeat interval (or everyone, when forced). */
    public static function run(bool $force = false, string $why = ''): int
    {
        $c = self::cfg();
        if (!$c['enabled'] && !$force) return 0;
        $sent = 0;
        foreach (self::due() as $r) if ($force || !self::fresh($r)) { self::remind($r, $why ?: ($r['sent'] ? 'weekly' : 'first notice')); $sent++; }
        set_setting('lic_last_run', today());
        if ($sent) Messaging::notifyRole('admin', $sent . ' NTC licence reminder' . ($sent === 1 ? '' : 's') . ' sent to staff.', 'app/staff?tab=lic');
        return $sent;
    }

    /** Once a day on staff page loads (no cron needed). */
    public static function autoRun(): void
    {
        if (!self::cfg()['enabled'] || setting('lic_last_run') === today()) return;
        self::run(false, '');
    }

    public static function renew(int $staffId, string $no, string $expiry): void
    {
        $s = row('SELECT * FROM staff WHERE id=?', [$staffId]);
        if (!$s) throw new DomainError('Staff member not found.');
        if (!rng_date_ok($expiry) || $expiry <= today()) throw new DomainError('The new expiry date must be in the future.');
        if (trim($no) === '') throw new DomainError('Enter the licence number.');
        $before = ['ntc_licence' => $s['ntc_licence'], 'licence_expiry' => $s['licence_expiry']];
        $after = ['ntc_licence' => trim($no), 'licence_expiry' => $expiry];
        update('staff', $after, 'id=?', [$staffId]);
        q('DELETE FROM lic_reminders WHERE staff_id=?', [$staffId]);
        audit('update', 'staff', $staffId, $before, $after, 'NTC licence renewed');
    }
}
