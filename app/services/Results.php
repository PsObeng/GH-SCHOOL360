<?php
/**
 * Assessment, results, report cards and promotion (spec Modules 8–10).
 * Mark sheet workflow: Draft → Teacher Submitted → Reviewed → Approved → Published → Locked.
 * Published results change only through the amendment workflow (reason + audit).
 */
final class Results
{
    const STEPS = ['Draft', 'Teacher Submitted', 'Reviewed', 'Approved', 'Published', 'Locked'];
    const STEP_PERM = ['Teacher Submitted' => 'ass.enter', 'Reviewed' => 'ass.review', 'Approved' => 'ass.approve', 'Published' => 'ass.approve', 'Locked' => 'ass.approve'];

    public static function sheet(int $termId, int $classId, int $subjectId, bool $create = false): ?array
    {
        $s = row('SELECT * FROM mark_sheets WHERE term_id=? AND class_id=? AND subject_id=?', [$termId, $classId, $subjectId]);
        if (!$s && $create) {
            $id = insert('mark_sheets', ['term_id' => $termId, 'class_id' => $classId, 'subject_id' => $subjectId,
                'ca_max' => school('ca_max', 50), 'ca_weight' => school('ca_weight', 50), 'ex_max' => school('ex_max', 100), 'ex_weight' => school('ex_weight', 50)]);
            insert('sheet_history', ['sheet_id' => $id, 'status' => 'Draft', 'by_name' => current_user()['name'] ?? 'system']);
            $s = row('SELECT * FROM mark_sheets WHERE id=?', [$id]);
        }
        return $s;
    }

    public static function marks(int $sheetId): array
    {
        $m = [];
        foreach (rows('SELECT * FROM marks WHERE sheet_id=?', [$sheetId]) as $r) $m[(int) $r['pupil_id']] = $r;
        return $m;
    }

    /** Weighted total out of 100 (null when a component is missing). */
    public static function total(array $sheet, ?array $mark): ?float
    {
        if (!$mark || $mark['ca'] === null || $mark['ex'] === null) return null;
        return round(((float) $mark['ca'] / (float) $sheet['ca_max']) * (float) $sheet['ca_weight'] + ((float) $mark['ex'] / (float) $sheet['ex_max']) * (float) $sheet['ex_weight'], 1);
    }

    /** Pupils on the roll for a class in a term's academic year. */
    public static function roster(int $termId, int $classId): array
    {
        $year = (int) val('SELECT year_id FROM terms WHERE id=?', [$termId]);
        return rows("SELECT p.* FROM pupils p JOIN enrolments e ON e.pupil_id=p.id AND e.year_id=? AND e.class_id=? WHERE p.status IN ('Active','Completed') ORDER BY p.last_name, p.first_name", [$year, $classId]);
    }

    public static function canEnter(array $sheet): bool
    {
        return can('ass.enter') && $sheet['status'] === 'Draft' && can_enter_subject((int) $sheet['class_id'], (int) $sheet['subject_id']);
    }

    public static function saveMarks(int $sheetId, array $ca, array $ex): int
    {
        $s = row('SELECT * FROM mark_sheets WHERE id=?', [$sheetId]);
        if (!$s || !self::canEnter($s)) throw new DomainError('This mark sheet is not open for editing.');
        $n = 0;
        tx(function () use ($s, $ca, $ex, &$n) {
            foreach (self::roster((int) $s['term_id'], (int) $s['class_id']) as $p) {
                $pid = (int) $p['id'];
                $c = $ca[$pid] ?? ''; $x = $ex[$pid] ?? '';
                foreach ([['CA', $c, $s['ca_max']], ['Exam', $x, $s['ex_max']]] as [$nm, $v, $max])
                    if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > $max)) throw new DomainError("$nm score for {$p['first_name']} {$p['last_name']} must be between 0 and " . (float) $max . '.');
                q('INSERT INTO marks (sheet_id, pupil_id, ca, ex) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE ca=VALUES(ca), ex=VALUES(ex)', [$s['id'], $pid, $c === '' ? null : $c, $x === '' ? null : $x]);
                $n++;
            }
        });
        return $n;
    }

    public static function advance(int $sheetId, string $to, string $note = ''): void
    {
        $s = row('SELECT * FROM mark_sheets WHERE id=?', [$sheetId]);
        $i = array_search($s['status'], self::STEPS, true); $j = array_search($to, self::STEPS, true);
        if ($to === 'Draft') {
            if (!can_any(['ass.review', 'ass.approve'])) throw new DomainError('Only reviewers can return a sheet.');
            if (in_array($s['status'], ['Published', 'Locked'], true)) throw new DomainError('Published results cannot be returned. Use the amendment workflow.');
            if (mb_strlen($note) < 4) throw new DomainError('Say why the sheet is being returned.');
        } else {
            must(self::STEP_PERM[$to] ?? 'ass.approve');
            if ($j !== $i + 1) throw new DomainError("Cannot move from {$s['status']} to $to.");
        }
        if ($to === 'Teacher Submitted') {
            if (!can_enter_subject((int) $s['class_id'], (int) $s['subject_id'])) throw new DomainError('You do not teach this subject in this class.');
            $marks = self::marks($sheetId);
            $miss = array_filter(self::roster((int) $s['term_id'], (int) $s['class_id']), fn($p) => self::total($s, $marks[(int) $p['id']] ?? null) === null);
            if ($miss) throw new DomainError(count($miss) . ' pupil(s) have incomplete marks.');
        }
        update('mark_sheets', ['status' => $to], 'id=?', [$sheetId]);
        insert('sheet_history', ['sheet_id' => $sheetId, 'status' => $to, 'note' => $note ?: null, 'by_name' => current_user()['name']]);
        audit('status', 'mark_sheets', $sheetId, ['status' => $s['status']], ['status' => $to], $note ?: null);
    }

    public static function amend(int $sheetId, int $pupilId, string $comp, $val, string $reason): void
    {
        must('ass.amend');
        $s = row('SELECT * FROM mark_sheets WHERE id=?', [$sheetId]);
        if (!in_array($s['status'], ['Published', 'Locked'], true)) throw new DomainError('Amendments apply only to published/locked results. Edit drafts directly.');
        if (mb_strlen(trim($reason)) < 5) throw new DomainError('A reason is required for amending published results.');
        $col = $comp === 'EX' ? 'ex' : 'ca'; $max = (float) $s[$col . '_max'];
        if (!is_numeric($val) || $val < 0 || $val > $max) throw new DomainError("Mark must be between 0 and $max.");
        $before = val("SELECT $col FROM marks WHERE sheet_id=? AND pupil_id=?", [$sheetId, $pupilId]);
        tx(function () use ($sheetId, $pupilId, $col, $comp, $val, $reason, $before) {
            q("INSERT INTO marks (sheet_id, pupil_id, $col) VALUES (?,?,?) ON DUPLICATE KEY UPDATE $col=VALUES($col)", [$sheetId, $pupilId, $val]);
            insert('mark_amendments', ['sheet_id' => $sheetId, 'pupil_id' => $pupilId, 'comp' => $comp === 'EX' ? 'EX' : 'CA', 'from_val' => $before, 'to_val' => $val, 'reason' => $reason, 'by_name' => current_user()['name']]);
            audit('amend', 'mark_sheets', $sheetId, ['pupil' => $pupilId, $col => $before], [$col => $val], $reason);
        });
        // keep any published report card figures in step with the amended mark
        $t = (int) $s['term_id']; $c = (int) $s['class_id'];
        if (val("SELECT 1 FROM report_cards WHERE term_id=? AND class_id=? AND status='Published' LIMIT 1", [$t, $c])) self::refreshCardFigures($t, $c);
    }

    /** Whole-class results with positions (ties share a position). */
    public static function classResults(int $termId, int $classId): array
    {
        $cls = class_row($classId);
        $subs = subjects_for_level((int) $cls['level_id'], true);
        $pupils = self::roster($termId, $classId);
        $sheets = []; $marks = [];
        foreach ($subs as $s) { $sh = self::sheet($termId, $classId, (int) $s['id']); $sheets[$s['id']] = $sh; $marks[$s['id']] = $sh ? self::marks((int) $sh['id']) : []; }
        $rows = [];
        foreach ($pupils as $p) {
            $per = []; $tot = 0; $n = 0;
            foreach ($subs as $s) {
                $sh = $sheets[$s['id']]; $m = $marks[$s['id']][(int) $p['id']] ?? null;
                $t = $sh ? self::total($sh, $m) : null;
                $per[$s['id']] = ['total' => $t, 'ca' => $m['ca'] ?? null, 'ex' => $m['ex'] ?? null, 'status' => $sh['status'] ?? 'Not started', 'grade' => grade_for($t, $cls['stage'])];
                if ($t !== null) { $tot += $t; $n++; }
            }
            $rows[] = ['pupil' => $p, 'per' => $per, 'total' => round($tot, 1), 'count' => $n, 'avg' => $n ? round($tot / $n, 1) : null];
        }
        self::rank($rows, fn($r) => $r['avg'], 'position');
        foreach ($subs as $s) {
            $vals = array_map(fn($r) => $r['per'][$s['id']]['total'], $rows);
            $sorted = array_filter($vals, fn($v) => $v !== null); rsort($sorted);
            foreach ($rows as &$r) { $v = $r['per'][$s['id']]['total']; $r['per'][$s['id']]['pos'] = $v === null ? null : array_search($v, $sorted, true) + 1; }
            unset($r);
        }
        return ['cls' => $cls, 'subs' => $subs, 'sheets' => $sheets, 'rows' => $rows];
    }

    private static function rank(array &$rows, callable $f, string $key): void
    {
        $vals = array_filter(array_map($f, $rows), fn($v) => $v !== null); rsort($vals);
        foreach ($rows as &$r) { $v = $f($r); $r[$key] = $v === null ? null : array_search($v, $vals, true) + 1; }
    }

    public static function sheetsReady(int $termId, int $classId): bool
    {
        $cls = class_row($classId); $subs = subjects_for_level((int) $cls['level_id'], true);
        if (!$subs) return false;
        foreach ($subs as $s) { $sh = self::sheet($termId, $classId, (int) $s['id']); if (!$sh || !in_array($sh['status'], ['Published', 'Locked'], true)) return false; }
        return true;
    }

    // ---------------- Report cards ----------------
    public static function card(int $termId, int $pupilId, int $classId): array
    {
        $r = row('SELECT * FROM report_cards WHERE term_id=? AND pupil_id=?', [$termId, $pupilId]);
        if ($r) return $r;
        do { $code = make_code(10); } while (val('SELECT 1 FROM report_cards WHERE verify_code=?', [$code]));
        insert('report_cards', ['term_id' => $termId, 'pupil_id' => $pupilId, 'class_id' => $classId, 'verify_code' => $code, 'conduct' => 'Good', 'attitude' => 'Hardworking']);
        return row('SELECT * FROM report_cards WHERE term_id=? AND pupil_id=?', [$termId, $pupilId]);
    }

    public static function saveRemarks(int $termId, int $classId, array $data): void
    {
        if (!can_any(['ass.enter', 'ass.approve'])) throw new DomainError('You cannot edit report remarks.');
        if (!can_see_class($classId)) throw new DomainError('Not your class.');
        foreach (self::roster($termId, $classId) as $p) {
            $pid = (int) $p['id']; $d = $data[$pid] ?? null; if (!$d) continue;
            $c = self::card($termId, $pid, $classId);
            if ($c['status'] === 'Published' && !can('ass.approve')) continue;
            $set = ['teacher_comment' => mb_substr($d['teacher_comment'] ?? '', 0, 255), 'conduct' => $d['conduct'] ?? 'Good', 'attitude' => $d['attitude'] ?? '', 'interest' => mb_substr($d['interest'] ?? '', 0, 80)];
            if (can('ass.approve') && isset($d['head_comment'])) $set['head_comment'] = mb_substr($d['head_comment'], 0, 255);
            update('report_cards', $set, 'id=?', [$c['id']]);
            foreach ((array) ($d['ecd'] ?? []) as $dom => $rating)
                if ($rating !== '') q('INSERT INTO ecd_ratings (term_id,pupil_id,domain,rating) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating)', [$termId, $pid, $dom, $rating]);
        }
        audit('remarks', 'report_cards', $classId, null, ['term' => $termId]);
    }

    public static function publishClass(int $termId, int $classId): int
    {
        must('ass.approve');
        $cls = class_row($classId);
        if (!is_ecd($cls['stage']) && !self::sheetsReady($termId, $classId)) throw new DomainError('All subject mark sheets must be Published before report cards can be published.');
        $n = 0;
        tx(function () use ($termId, $classId, &$n) {
            foreach (self::roster($termId, $classId) as $p) {
                $c = self::card($termId, (int) $p['id'], $classId);
                if ($c['status'] !== 'Published') { update('report_cards', ['status' => 'Published', 'published_at' => date('Y-m-d H:i:s')], 'id=?', [$c['id']]); $n++; }
            }
            self::refreshCardFigures($termId, $classId);
            audit('publish', 'report_cards', $classId, null, ['term' => term_name($termId), 'count' => $n]);
        });
        if ($n) {
            // in-app notice only to the class's own parents (unrestricted links) and pupils
            $ids = array_map('intval', array_column(self::roster($termId, $classId), 'id'));
            if ($ids) {
                $in = implode(',', $ids);
                foreach (rows("SELECT DISTINCT u.id FROM users u JOIN pupil_guardians pg ON pg.guardian_id=u.guardian_id AND pg.restricted=0 WHERE u.role='parent' AND u.active=1 AND pg.pupil_id IN ($in)
                               UNION SELECT u.id FROM users u WHERE u.role='pupil' AND u.active=1 AND u.pupil_id IN ($in)") as $u)
                    Messaging::notifyUser((int) $u['id'], term_name($termId) . ' report cards for ' . $cls['name'] . ' are now available.', 'portal');
            }
            foreach (self::roster($termId, $classId) as $p)
                Messaging::toGuardian((int) $p['id'], 'results', ['term' => term_name($termId), 'class' => $cls['name']], 'rc:' . $termId . ':' . $p['id']);
        }
        return $n;
    }

    public static function refreshCardFigures(int $termId, int $classId): void
    {
        $res = self::classResults($termId, $classId);
        foreach ($res['rows'] as $r) {
            $a = Attendance::pupilStats((int) $r['pupil']['id'], $termId);
            q('UPDATE report_cards SET average=?, position=?, class_size=?, att_days=?, att_present=? WHERE term_id=? AND pupil_id=?', [$r['avg'], $r['position'], count($res['rows']), $a['days'], $a['attended'], $termId, $r['pupil']['id']]);
        }
    }

    // ---------------- Promotion (spec Module 10) ----------------
    const PROMO_STEPS = ['Calculated', 'Teacher Recommended', 'Reviewed', 'Approved', 'Applied'];
    const DECISIONS = ['Promote', 'Conditional Promote', 'Repeat', 'Complete'];

    public static function nextClass(array $cls): ?array
    {
        $nl = row('SELECT * FROM levels WHERE ord=?', [(int) $cls['ord'] + 1]);
        if (!$nl) return null;
        return row('SELECT * FROM classes WHERE level_id=? AND stream=? AND active=1', [$nl['id'], $cls['stream']]) ?: row('SELECT * FROM classes WHERE level_id=? AND active=1 ORDER BY stream', [$nl['id']]);
    }

    public static function calculate(int $yearId, int $classId): int
    {
        must('pro.recommend');
        if (!can_see_class($classId)) throw new DomainError('Not your class.');
        $cls = class_row($classId); $ecd = is_ecd($cls['stage']);
        $terms = rows('SELECT id FROM terms WHERE year_id=? ORDER BY start_date', [$yearId]);
        $minAvg = (float) school('promo_min_average', 40); $minAtt = (float) school('promo_min_attendance', 70); $band = (float) school('promo_conditional_band', 8);
        $results = [];
        if (!$ecd) foreach ($terms as $t) $results[$t['id']] = array_column(array_map(fn($r) => ['id' => $r['pupil']['id'], 'avg' => $r['avg']], self::classResults((int) $t['id'], $classId)['rows']), 'avg', 'id');
        $n = 0;
        foreach (rows("SELECT * FROM pupils WHERE class_id=? AND status='Active'", [$classId]) as $p) {
            if (val('SELECT 1 FROM promotions WHERE year_id=? AND pupil_id=?', [$yearId, $p['id']])) continue;
            $avgs = []; foreach ($results as $tr) if (isset($tr[$p['id']]) && $tr[$p['id']] !== null) $avgs[] = $tr[$p['id']];
            $avg = $avgs ? round(array_sum($avgs) / count($avgs), 1) : null;
            $att = row('SELECT COUNT(*) d, SUM(m.mark IN ("P","L")) a FROM register_marks m JOIN registers r ON r.id=m.register_id JOIN terms t ON t.id=r.term_id WHERE m.pupil_id=? AND t.year_id=?', [$p['id'], $yearId]);
            $ap = (int) $att['d'] ? round($att['a'] / $att['d'] * 100, 1) : null;
            if ($ecd) $rec = 'Promote';
            elseif ($avg === null) $rec = 'Conditional Promote';
            elseif ($avg >= $minAvg && ($ap === null || $ap >= $minAtt)) $rec = 'Promote';
            elseif ($avg >= $minAvg - $band) $rec = 'Conditional Promote';
            else $rec = 'Repeat';
            if ($cls['is_final'] && $rec !== 'Repeat') $rec = 'Complete';
            insert('promotions', ['year_id' => $yearId, 'pupil_id' => $p['id'], 'class_id' => $classId, 'average' => $avg, 'attendance' => $ap, 'system_rec' => $rec, 'notes' => json_encode([])]);
            $n++;
        }
        audit('calculate', 'promotions', $classId, null, ['year' => $yearId, 'n' => $n]);
        return $n;
    }

    public static function promoStep(int $id, string $to, string $value = '', string $note = ''): void
    {
        $r = row('SELECT * FROM promotions WHERE id=?', [$id]);
        $i = array_search($r['status'], self::PROMO_STEPS, true); $j = array_search($to, self::PROMO_STEPS, true);
        if ($j !== $i + 1) throw new DomainError("Cannot move from {$r['status']} to $to.");
        if ($value !== '' && !in_array($value, self::DECISIONS, true)) throw new DomainError('Invalid decision.');
        $set = ['status' => $to];
        if ($to === 'Teacher Recommended') { must('pro.recommend'); $set['teacher_rec'] = $value ?: $r['system_rec']; }
        if ($to === 'Reviewed') must('ass.review');
        if ($to === 'Approved') { must('pro.decide'); $set['decision'] = $value ?: ($r['teacher_rec'] ?: $r['system_rec']); }
        if ($to === 'Applied') { must('pro.decide'); self::applyPromotion($r); }
        $notes = json_decode($r['notes'] ?: '[]', true) ?: [];
        $notes[] = ['at' => date('Y-m-d H:i'), 'by' => current_user()['name'], 'step' => $to, 'value' => $value, 'note' => $note];
        $set['notes'] = json_encode($notes);
        update('promotions', $set, 'id=?', [$id]);
        audit('status', 'promotions', $id, ['status' => $r['status']], ['status' => $to, 'value' => $value], $note ?: null);
    }

    private static function applyPromotion(array $r): void
    {
        $p = row('SELECT * FROM pupils WHERE id=?', [$r['pupil_id']]);
        $cls = class_row((int) $r['class_id']);
        $y = row('SELECT * FROM academic_years WHERE id=?', [$r['year_id']]);
        $ny = row('SELECT * FROM academic_years WHERE start_date > ? ORDER BY start_date LIMIT 1', [$y['start_date']]);
        $d = $r['decision'];
        if ($d === 'Complete') {
            q("UPDATE enrolments SET status='Completed' WHERE pupil_id=? AND year_id=?", [$p['id'], $r['year_id']]);
            q("UPDATE pupils SET status='Completed', exit_date=? WHERE id=?", [today(), $p['id']]);
        } else {
            if (!$ny) throw new DomainError('Create the next academic year in Settings before applying promotions.');
            $target = $d === 'Repeat' ? $cls : self::nextClass($cls);
            if (!$target) throw new DomainError('No class exists for the next level.');
            q('UPDATE enrolments SET status=? WHERE pupil_id=? AND year_id=?', [$d === 'Repeat' ? 'Repeated' : 'Promoted', $p['id'], $r['year_id']]);
            q('INSERT IGNORE INTO enrolments (pupil_id, year_id, class_id, status, conditional) VALUES (?,?,?,?,?)', [$p['id'], $ny['id'], $target['id'], 'Active', $d === 'Conditional Promote' ? 1 : 0]);
            q('UPDATE pupils SET next_class_id=? WHERE id=?', [$target['id'], $p['id']]);
        }
        Messaging::toGuardian((int) $p['id'], 'promotion', ['name' => $p['first_name'], 'decision' => $d], 'promo:' . $r['year_id'] . ':' . $p['id']);
    }
}
