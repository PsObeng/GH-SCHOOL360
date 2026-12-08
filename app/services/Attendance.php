<?php
/** Daily registers (spec Module 7): one submission per class per day, corrections via approval only. */
final class Attendance
{
    const CODES = ['P' => 'Present', 'A' => 'Absent', 'L' => 'Late', 'E' => 'Excused'];

    public static function register(int $classId, string $date): ?array
    {
        return row('SELECT * FROM registers WHERE class_id=? AND rdate=?', [$classId, $date]);
    }

    public static function marks(int $registerId): array
    {
        $m = [];
        foreach (rows('SELECT * FROM register_marks WHERE register_id=?', [$registerId]) as $r) $m[(int) $r['pupil_id']] = $r;
        return $m;
    }

    public static function submit(int $classId, string $date, array $marks, array $reasons): int
    {
        must('att.take');
        if (!can_see_class($classId)) throw new DomainError('You are not assigned to this class.');
        if ($date > today()) throw new DomainError('Attendance cannot be recorded for a future date.');
        if (!is_school_day($date)) throw new DomainError(fdate($date) . ' is not a school day (weekend, holiday, break or outside term).');
        if (self::register($classId, $date)) throw new DomainError('This register was already submitted. Use an attendance correction request.');
        $pupils = rows("SELECT id, first_name FROM pupils WHERE class_id=? AND status='Active'", [$classId]);
        $missing = array_filter($pupils, fn($p) => !isset(self::CODES[$marks[$p['id']] ?? '']));
        if ($missing) throw new DomainError(count($missing) . ' pupil(s) not marked. Mark everyone before submitting.');
        return tx(function () use ($classId, $date, $marks, $reasons, $pupils) {
            $term = val('SELECT id FROM terms WHERE ? BETWEEN start_date AND end_date', [$date]);
            $rid = insert('registers', ['class_id' => $classId, 'rdate' => $date, 'term_id' => $term ?: null, 'submitted_by' => current_user()['id'], 'submitted_at' => date('Y-m-d H:i:s')]);
            $notifyAbsent = school('notify_absent', '1') === '1'; $notifyLate = school('notify_late', '0') === '1';
            foreach ($pupils as $p) {
                $m = $marks[$p['id']];
                insert('register_marks', ['register_id' => $rid, 'pupil_id' => $p['id'], 'mark' => $m, 'reason' => trim($reasons[$p['id']] ?? '') ?: null]);
                if (($m === 'A' && $notifyAbsent) || ($m === 'L' && $notifyLate))
                    Messaging::toGuardian((int) $p['id'], $m === 'A' ? 'absent' : 'late', ['name' => $p['first_name'], 'date' => fdate($date)], 'att:' . $p['id'] . ':' . $date);
            }
            audit('submit', 'registers', $rid, null, ['class' => class_name($classId), 'date' => $date, 'count' => count($pupils)]);
            return $rid;
        });
    }

    public static function requestCorrection(int $registerId, int $pupilId, string $to, string $reason): void
    {
        if (mb_strlen(trim($reason)) < 4) throw new DomainError('A reason is required.');
        if (!isset(self::CODES[$to])) throw new DomainError('Choose the corrected mark.');
        $m = row('SELECT * FROM register_marks WHERE register_id=? AND pupil_id=?', [$registerId, $pupilId]);
        if (!$m) throw new DomainError('Pupil not on this register.');
        if ($m['mark'] === $to) throw new DomainError('The mark is already ' . self::CODES[$to] . '.');
        if (val("SELECT 1 FROM att_corrections WHERE register_id=? AND pupil_id=? AND status='Pending'", [$registerId, $pupilId])) throw new DomainError('A correction for this pupil is already pending.');
        $id = insert('att_corrections', ['register_id' => $registerId, 'pupil_id' => $pupilId, 'from_mark' => $m['mark'], 'to_mark' => $to, 'reason' => $reason, 'requested_by' => current_user()['id']]);
        Messaging::notifyRole('head', 'Attendance correction requested (#' . $id . ').', 'app/attendance?tab=corrections');
        audit('request', 'att_corrections', $id, ['mark' => $m['mark']], ['mark' => $to], $reason);
    }

    public static function decide(int $id, bool $approve): void
    {
        must('att.correct');
        $c = row('SELECT * FROM att_corrections WHERE id=?', [$id]);
        if (!$c || $c['status'] !== 'Pending') throw new DomainError('Already decided.');
        $u = current_user();
        if ((int) $c['requested_by'] === (int) $u['id'] && $u['role'] !== 'super') throw new DomainError('You cannot approve your own correction request.');
        tx(function () use ($c, $approve, $u) {
            update('att_corrections', ['status' => $approve ? 'Approved' : 'Rejected', 'decided_by' => $u['id'], 'decided_at' => date('Y-m-d H:i:s')], 'id=?', [$c['id']]);
            if ($approve) q('UPDATE register_marks SET mark=? WHERE register_id=? AND pupil_id=?', [$c['to_mark'], $c['register_id'], $c['pupil_id']]);
            audit($approve ? 'approve' : 'reject', 'att_corrections', $c['id'], ['mark' => $c['from_mark']], ['mark' => $c['to_mark']]);
        });
    }

    /** Pupil statistics for a term (attended = present + late). */
    public static function pupilStats(int $pupilId, ?int $termId = null): array
    {
        $r = row('SELECT COUNT(*) days, SUM(m.mark="P") p, SUM(m.mark="A") a, SUM(m.mark="L") l, SUM(m.mark="E") e FROM register_marks m JOIN registers r ON r.id=m.register_id WHERE m.pupil_id=?' . ($termId ? ' AND r.term_id=' . (int) $termId : ''), [$pupilId]);
        $days = (int) $r['days']; $att = (int) $r['p'] + (int) $r['l'];
        return ['days' => $days, 'present' => (int) $r['p'], 'absent' => (int) $r['a'], 'late' => (int) $r['l'], 'excused' => (int) $r['e'], 'attended' => $att, 'pct' => $days ? round($att / $days * 100, 1) : null];
    }

    public static function dayStats(string $date, string $scopeSql = '1=1'): array
    {
        $r = row("SELECT COUNT(DISTINCT r.id) regs, COUNT(m.pupil_id) tot, SUM(m.mark='P') p, SUM(m.mark='A') a, SUM(m.mark='L') l, SUM(m.mark='E') e FROM registers r JOIN register_marks m ON m.register_id=r.id WHERE r.rdate=? AND " . str_replace('class_id', 'r.class_id', $scopeSql), [$date]);
        $tot = (int) $r['tot'];
        return ['registers' => (int) $r['regs'], 'total' => $tot, 'P' => (int) $r['p'], 'A' => (int) $r['a'], 'L' => (int) $r['l'], 'E' => (int) $r['e'], 'pct' => $tot ? round(((int) $r['p'] + (int) $r['l']) / $tot * 100, 1) : null];
    }

    /** Pupils below the chronic-absence threshold this term (min 5 days recorded). */
    public static function chronic(int $termId): array
    {
        $th = (float) school('chronic_threshold_pct', 85);
        return rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, c.name AS class_name, COUNT(*) days, SUM(m.mark IN ('P','L')) att, ROUND(SUM(m.mark IN ('P','L'))/COUNT(*)*100,1) pct
            FROM register_marks m JOIN registers r ON r.id=m.register_id JOIN pupils p ON p.id=m.pupil_id LEFT JOIN classes c ON c.id=p.class_id
            WHERE r.term_id=? AND p.status='Active' GROUP BY p.id HAVING days>=5 AND pct < ? ORDER BY pct", [$termId, $th]);
    }

    /** A parent tells the school a child will be (or was) away; the class teacher decides. */
    public static function requestAbsence(int $pupilId, string $from, string $to, string $reason): int
    {
        $p = row('SELECT p.*, c.teacher_id FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.id=?', [$pupilId]);
        if (!$p) throw new DomainError('Pupil not found.');
        if (!rng_date_ok($from) || !rng_date_ok($to)) throw new DomainError('Enter both dates.');
        if ($to < $from) throw new DomainError('End date is before start date.');
        if ($from < date('Y-m-d', strtotime('-14 days'))) throw new DomainError('Requests can only go back two weeks — contact the class teacher for older absences.');
        if ((strtotime($to) - strtotime($from)) / 86400 > 60) throw new DomainError('A single request can cover at most 60 days.');
        if (mb_strlen(trim($reason)) < 4) throw new DomainError('Give a short reason.');
        $id = insert('absence_requests', ['pupil_id' => $pupilId, 'class_id' => $p['class_id'], 'from_date' => $from, 'to_date' => $to, 'reason' => trim($reason), 'requested_by' => current_user()['id']]);
        $uid = $p['teacher_id'] ? val('SELECT id FROM users WHERE staff_id=? AND active=1', [$p['teacher_id']]) : null;
        $msg = 'Absence request for ' . $p['first_name'] . ' ' . $p['last_name'] . ': ' . fdate($from) . '–' . fdate($to);
        if ($uid) Messaging::notifyUser((int) $uid, $msg, 'app/attendance?tab=requests'); else Messaging::notifyRole('head', $msg, 'app/attendance?tab=requests');
        audit('create', 'absence_requests', $id, null, ['pupil' => $pupilId, 'from' => $from, 'to' => $to]);
        return $id;
    }

    public static function decideAbsence(int $id, bool $approve): void
    {
        must('att.take');
        $a = row('SELECT * FROM absence_requests WHERE id=?', [$id]);
        if (!$a || $a['status'] !== 'Pending') throw new DomainError('Already decided.');
        if ($a['class_id'] && !can_see_class((int) $a['class_id'])) throw new DomainError('You are not assigned to this class.');
        $u = current_user();
        update('absence_requests', ['status' => $approve ? 'Approved' : 'Rejected', 'decided_by' => $u['id'], 'decided_at' => date('Y-m-d H:i:s')], 'id=?', [$id]);
        $p = row('SELECT first_name FROM pupils WHERE id=?', [$a['pupil_id']]);
        Messaging::notifyUser((int) $a['requested_by'], 'Absence request for ' . ($p['first_name'] ?? '') . ' (' . fdate($a['from_date']) . '–' . fdate($a['to_date']) . ') was ' . ($approve ? 'approved' : 'declined') . '.', 'portal/child/' . $a['pupil_id'] . '?tab=attendance');
        audit($approve ? 'approve' : 'reject', 'absence_requests', $id, ['status' => 'Pending'], ['status' => $approve ? 'Approved' : 'Rejected']);
    }

    /** Approved parent requests covering a date: they pre-fill as Excused on an open register. */
    public static function approvedAbsences(int $classId, string $date): array
    {
        $o = [];
        foreach (rows("SELECT pupil_id, reason FROM absence_requests WHERE class_id=? AND status='Approved' AND ? BETWEEN from_date AND to_date", [$classId, $date]) as $r) $o[(int) $r['pupil_id']] = 'Parent request: ' . $r['reason'];
        return $o;
    }

    /** Staff attendance for one day; every active member of staff must be marked. */
    public static function saveStaff(string $date, array $marks): void
    {
        must('att.staff');
        if ($date > today()) throw new DomainError('Staff attendance cannot be recorded for a future date.');
        $staff = array_map('intval', array_column(rows("SELECT id FROM staff WHERE status='Active'"), 'id'));
        $missing = array_filter($staff, fn($s) => !isset(self::CODES[$marks[$s] ?? '']));
        if ($missing) throw new DomainError('Mark every staff member (' . count($missing) . ' not marked).');
        tx(function () use ($date, $marks, $staff) {
            $before = [];
            foreach (rows('SELECT staff_id, mark FROM staff_attendance WHERE sdate=?', [$date]) as $r) $before[$r['staff_id']] = $r['mark'];
            q('DELETE FROM staff_attendance WHERE sdate=?', [$date]);
            foreach ($staff as $s) insert('staff_attendance', ['sdate' => $date, 'staff_id' => $s, 'mark' => $marks[$s], 'recorded_by' => current_user()['id']]);
            audit($before ? 'update' : 'create', 'staff_attendance', $date, $before ?: null, ['count' => count($staff)]);
        });
    }

    /** Classes with no register for a school day. */
    public static function missingRegisters(string $date): array
    {
        if (!is_school_day($date)) return [];
        return rows("SELECT c.id, c.name, c.teacher_id FROM classes c WHERE c.active=1 AND NOT EXISTS (SELECT 1 FROM registers r WHERE r.class_id=c.id AND r.rdate=?) AND EXISTS (SELECT 1 FROM pupils p WHERE p.class_id=c.id AND p.status='Active') ORDER BY c.id", [$date]);
    }
}
