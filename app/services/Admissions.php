<?php
/** Admissions pipeline (spec Module 3): online/office application → review → offer → acceptance → enrolment. */
final class Admissions
{
    const STATES = ['Submitted', 'Under Review', 'Interview Scheduled', 'Offer Sent', 'Offer Accepted', 'Enrolled'];
    const OTHER = ['Changes Requested', 'Waitlisted', 'Deferred', 'Rejected', 'Withdrawn'];
    const DECISIVE = ['Offer Sent', 'Rejected', 'Waitlisted', 'Deferred'];
    const DOCS = [
        'Creche'  => ['Birth certificate', 'Child Health Record Book (weighing card)', 'Passport photo'],
        'Nursery' => ['Birth certificate', 'Child Health Record Book (weighing card)', 'Passport photo'],
        'KG'      => ['Birth certificate', 'Passport photo'],
        'Primary' => ['Birth certificate', 'Passport photo', 'Last report card'],
        'JHS'     => ['Birth certificate', 'Passport photo', 'Last report card', 'Transfer letter'],
    ];

    public static function placementHint(string $dob): ?array
    {
        $a = age($dob, school('placement_date', today()));
        return row('SELECT * FROM levels WHERE ? BETWEEN min_age AND max_age ORDER BY ord LIMIT 1', [$a]) ?: null;
    }

    public static function requiredDocs(int $levelId): array
    {
        $stage = (string) val('SELECT stage FROM levels WHERE id=?', [$levelId]);
        return self::DOCS[$stage] ?? [];
    }
    public static function missingDocs(array $a): array
    {
        $have = json_decode($a['docs'] ?: '[]', true) ?: [];
        return array_values(array_diff(self::requiredDocs((int) $a['level_id']), $have));
    }

    public static function validate(array $v): array
    {
        $err = [];
        foreach (['first_name' => 'Child’s first name', 'last_name' => 'Child’s surname', 'dob' => 'Date of birth', 'sex' => 'Sex', 'level_id' => 'Class applying for', 'g_first_name' => 'Parent’s first name', 'g_last_name' => 'Parent’s surname', 'g_phone' => 'Parent’s phone'] as $k => $l)
            if (trim((string) ($v[$k] ?? '')) === '') $err[] = $l . ' is required.';
        if (!empty($v['g_phone']) && !phone_ok($v['g_phone'])) $err[] = 'Enter a valid Ghana phone number, e.g. 024 123 4567.';
        if (!empty($v['g_email']) && !filter_var($v['g_email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Email address is not valid.';
        if (!empty($v['gps']) && !gps_ok($v['gps'])) $err[] = 'GhanaPost GPS should look like BT-0045-1234.';
        if (!empty($v['dob']) && ($v['dob'] > today() || age($v['dob']) > 18)) $err[] = 'Check the date of birth.';
        return $err;
    }

    public static function create(array $v, string $source = 'Office'): array
    {
        if ($source === 'Office') must('adm.edit');
        if ($err = self::validate($v)) throw new DomainError(implode(' ', $err));
        $year = (int) school('admission_year_id', current_year_id());
        $dupP = row('SELECT pupil_no FROM pupils WHERE LOWER(first_name)=LOWER(?) AND LOWER(last_name)=LOWER(?) AND dob=?', [$v['first_name'], $v['last_name'], $v['dob']]);
        if ($dupP) throw new DomainError('A pupil with the same name and date of birth already exists (' . $dupP['pupil_no'] . '). Duplicate enrolment is not allowed.');
        $dupA = row("SELECT ref FROM applications WHERE year_id=? AND LOWER(first_name)=LOWER(?) AND LOWER(last_name)=LOWER(?) AND dob=? AND status NOT IN ('Rejected','Withdrawn')", [$year, $v['first_name'], $v['last_name'], $v['dob']]);
        if ($dupA) throw new DomainError('An open application already exists for this child this academic year (' . $dupA['ref'] . ').');
        return tx(function () use ($v, $source, $year) {
            $ref = next_no('app' . date('Y'), 'ADM/' . date('Y') . '/', 4);
            $data = [
                'ref' => $ref, 'year_id' => $year, 'level_id' => (int) $v['level_id'],
                'first_name' => ucwords(trim($v['first_name'])), 'other_names' => trim($v['other_names'] ?? '') ?: null, 'last_name' => ucwords(trim($v['last_name'])),
                'sex' => $v['sex'] === 'F' ? 'F' : 'M', 'dob' => $v['dob'], 'prev_school' => $v['prev_school'] ?? null, 'address' => $v['address'] ?? null,
                'gps' => !empty($v['gps']) ? strtoupper($v['gps']) : null, 'allergies' => $v['allergies'] ?? null,
                'g_title' => $v['g_title'] ?? 'Mr.', 'g_first_name' => ucwords(trim($v['g_first_name'])), 'g_last_name' => ucwords(trim($v['g_last_name'])),
                'g_phone' => norm_phone($v['g_phone']), 'g_email' => $v['g_email'] ?? null, 'g_relation' => $v['g_relation'] ?? 'Parent', 'g_occupation' => $v['g_occupation'] ?? null,
                'docs' => json_encode(array_values((array) ($v['docs'] ?? []))), 'source' => $source, 'status' => 'Submitted',
                'track_token' => bin2hex(random_bytes(16)), 'notes' => $v['notes'] ?? null, 'consent_at' => !empty($v['consent']) ? date('Y-m-d H:i:s') : null,
            ];
            $id = insert('applications', $data);
            $by = current_user()['name'] ?? ($source === 'Online' ? 'Online applicant' : 'system');
            insert('application_history', ['application_id' => $id, 'status' => 'Submitted', 'note' => $source . ' application', 'by_name' => $by]);
            audit('create', 'applications', $id, null, ['ref' => $ref, 'source' => $source]);
            Messaging::notifyRole('admin', 'New ' . strtolower($source) . ' application ' . $ref . ' (' . $data['first_name'] . ' ' . $data['last_name'] . ').', 'app/admissions/' . $id);
            if ($source === 'Online') Messaging::queue('SMS', $data['g_phone'], $data['g_first_name'], Messaging::tpl('admission', ['ref' => $ref, 'name' => $data['first_name'], 'status' => 'Received']));
            return row('SELECT * FROM applications WHERE id=?', [$id]);
        });
    }

    public static function move(int $id, string $status, string $note = '', array $extra = [], bool $override = false): void
    {
        $a = row('SELECT * FROM applications WHERE id=?', [$id]);
        if (!$a) throw new DomainError('Application not found.');
        if (!in_array($status, array_merge(self::STATES, self::OTHER), true) || $status === 'Enrolled') throw new DomainError('Invalid status.');
        must(in_array($status, self::DECISIVE, true) ? 'adm.decide' : 'adm.edit');
        if ($a['status'] === 'Enrolled') throw new DomainError('This applicant is already enrolled.');
        if ($status === 'Offer Sent' && ($miss = self::missingDocs($a)) && !$override) throw new DomainError('Missing required documents: ' . implode(', ', $miss) . '. Tick "override" to send the offer anyway.');
        if ($status === 'Offer Accepted' && $a['status'] !== 'Offer Sent') throw new DomainError('An offer must be sent before it can be accepted.');
        $set = ['status' => $status];
        if ($status === 'Interview Scheduled') { if (empty($extra['interview_at'])) throw new DomainError('Choose the interview date and time.'); $set['interview_at'] = $extra['interview_at']; }
        update('applications', $set, 'id=?', [$id]);
        insert('application_history', ['application_id' => $id, 'status' => $status, 'note' => $note ?: null, 'by_name' => current_user()['name']]);
        audit('status', 'applications', $id, ['status' => $a['status']], ['status' => $status], $note ?: null);
        if (in_array($status, array_merge(self::DECISIVE, ['Interview Scheduled']), true) && phone_ok($a['g_phone'])) {
            $msg = $status === 'Interview Scheduled'
                ? Messaging::tpl('interview', ['name' => $a['g_first_name'], 'date' => fdate($set['interview_at']), 'time' => date('H:i', strtotime($set['interview_at']))])
                : Messaging::tpl('admission', ['ref' => $a['ref'], 'name' => $a['first_name'], 'status' => $status]);
            Messaging::queue('SMS', $a['g_phone'], $a['g_first_name'], $msg);
        }
    }

    public static function setDocs(int $id, array $docs): void
    {
        must('adm.edit');
        update('applications', ['docs' => json_encode(array_values($docs))], 'id=?', [$id]);
        audit('docs', 'applications', $id, null, ['docs' => $docs]);
    }

    /** Enrol an accepted applicant: guardian (re-used by phone → sibling link), pupil, enrolment, health profile, parent login, first invoice. */
    public static function enrol(int $id, int $classId): int
    {
        must('adm.enrol');
        $a = row('SELECT * FROM applications WHERE id=?', [$id]);
        if (!$a || $a['status'] !== 'Offer Accepted') throw new DomainError('Only accepted offers can be enrolled.');
        $cls = class_row($classId);
        if (!$cls) throw new DomainError('Choose a class.');
        $size = (int) val("SELECT COUNT(*) FROM pupils WHERE class_id=? AND status='Active'", [$classId]);
        if ($size >= (int) $cls['capacity']) throw new DomainError($cls['name'] . ' is full (' . $size . '/' . $cls['capacity'] . '). Choose another stream or raise the capacity in Academics.');
        return tx(function () use ($a, $classId, $cls) {
            $female = in_array($a['g_title'], ['Mrs.', 'Ms.', 'Miss', 'Hajia', 'Madam', 'Dr. (Mrs.)'], true);
            $g = row('SELECT * FROM guardians WHERE phone=?', [$a['g_phone']]);
            $gid = $g ? (int) $g['id'] : insert('guardians', [
                'title' => $a['g_title'] ?: 'Mr.', 'first_name' => $a['g_first_name'], 'last_name' => $a['g_last_name'], 'sex' => $female ? 'F' : 'M',
                'phone' => $a['g_phone'], 'email' => $a['g_email'], 'occupation' => $a['g_occupation'], 'address' => $a['address'],
            ]);
            $houses = array_column(rows('SELECT id FROM houses ORDER BY id'), 'id');
            $count = (int) val('SELECT COUNT(*) FROM pupils');
            $pupilNo = next_no('pupil', school('pupil_prefix', 'PUP/'), 5);
            $pid = insert('pupils', [
                'pupil_no' => $pupilNo, 'first_name' => $a['first_name'], 'other_names' => $a['other_names'], 'last_name' => $a['last_name'], 'sex' => $a['sex'], 'dob' => $a['dob'],
                'class_id' => $classId, 'house_id' => $houses ? $houses[$count % count($houses)] : null, 'status' => 'Active', 'admitted_on' => today(),
                'address' => $a['address'], 'gps' => $a['gps'], 'prev_school' => $a['prev_school'], 'application_id' => $a['id'],
            ]);
            insert('pupil_guardians', ['pupil_id' => $pid, 'guardian_id' => $gid, 'relation' => $a['g_relation'] ?: 'Parent', 'is_primary' => 1]);
            insert('enrolments', ['pupil_id' => $pid, 'year_id' => current_year_id(), 'class_id' => $classId, 'status' => 'Active']);
            insert('health_profiles', ['pupil_id' => $pid, 'allergies' => $a['allergies']]);
            $tempPass = null;
            if (!val('SELECT 1 FROM users WHERE guardian_id=?', [$gid])) {
                $tempPass = 'GH' . random_int(100000, 999999);
                insert('users', ['username' => $a['g_phone'], 'name' => ($a['g_title'] ?: 'Mr.') . ' ' . $a['g_first_name'] . ' ' . $a['g_last_name'], 'role' => 'parent', 'guardian_id' => $gid, 'password_hash' => password_hash($tempPass, PASSWORD_DEFAULT), 'must_change' => 1]);
            }
            update('applications', ['status' => 'Enrolled', 'pupil_id' => $pid, 'class_id' => $classId], 'id=?', [$a['id']]);
            insert('application_history', ['application_id' => $a['id'], 'status' => 'Enrolled', 'note' => 'Pupil ' . $pupilNo . ' → ' . $cls['name'], 'by_name' => current_user()['name']]);
            audit('enrol', 'pupils', $pid, null, ['pupil_no' => $pupilNo, 'class' => $cls['name'], 'application' => $a['ref']]);
            $t = current_term();
            if ($t) { try { Finance::generateInvoice($pid, (int) $t['id'], true, true); } catch (DomainError $e) { /* no fee structure yet — bursar can invoice later */ } }
            Messaging::toGuardian($pid, 'welcome', ['name' => $a['first_name'], 'class' => $cls['name'], 'term' => $t ? term_name((int) $t['id']) : '', 'no' => $pupilNo]);
            if ($tempPass) Messaging::queue('SMS', $a['g_phone'], $a['g_first_name'], school('school_short') . ': Parent portal login — username ' . $a['g_phone'] . ', temporary password ' . $tempPass . '. You will be asked to change it.');
            return $pid;
        });
    }
}
