<?php
/**
 * Seed: demo Ghanaian basic school (Creche – JHS 3), deterministic. All names, numbers and records are fictitious.
 * Business records (enrolment, invoices, payments, results, promotions) go through the real services.
 */
mt_srand(20260917);
$R = fn(int $a, int $b) => mt_rand($a, $b);
$pick = fn(array $a) => $a[mt_rand(0, count($a) - 1)];
$TODAY = date('Y-m-d');

// ---------------- settings ----------------
$settings = [
    'school_name' => 'Hansua Model School', 'school_short' => 'Hansua Model Sch', 'motto' => 'Knowledge, Discipline and Service',
    'address' => 'P.O. Box 128, Hansua, Techiman', 'region' => 'Bono East Region', 'district' => 'Techiman Municipal', 'gps' => 'BT-0045-1234',
    'phone' => '035 209 1234', 'email' => 'info@hansuamodel.edu.gh', 'founded' => '1998', 'emis_code' => '',
    'head_name' => 'Mrs. Comfort Adjei-Boateng', 'proprietor_name' => 'Dr. Kwabena Owusu-Ansah',
    'bank_details' => 'GCB Bank, Techiman Branch, A/C 1081130001234 (Hansua Model School)', 'momo_merchant' => '0244 000 999 (Hansua Model Sch)',
    'pupil_prefix' => 'HMS/', 'placement_date' => '2026-09-01', 'receipt_prefix' => 'RCT/',
    'ca_max' => '50', 'ca_weight' => '50', 'ex_max' => '100', 'ex_weight' => '50',
    'notify_absent' => '1', 'notify_late' => '0', 'chronic_threshold_pct' => '85',
    'show_position' => '1', 'promo_min_average' => '40', 'promo_min_attendance' => '70', 'promo_conditional_band' => '8',
    'sibling_discount_pct' => '5', 'sms_receipts' => '1', 'momo_needs_verification' => '1',
    'mass_approval_threshold' => '20', 'library_loan_days' => '14', 'library_max_loans' => '2',
    'ecd_domains' => json_encode(['Personal, Social & Emotional', 'Communication & Language', 'Physical Development (Motor Skills)', 'Early Literacy', 'Early Numeracy', 'Creative Expression (Music, Art, Play)', 'Self-care & Hygiene']),
    'ecd_ratings' => json_encode(['Emerging', 'Developing', 'Achieved', 'Exceeding']),
    'periods' => json_encode([
        ['ASM', 'Assembly', '07:30', '08:00', 'break'], ['P1', 'Period 1', '08:00', '08:40', 'lesson'], ['P2', 'Period 2', '08:40', '09:20', 'lesson'], ['P3', 'Period 3', '09:20', '10:00', 'lesson'],
        ['BRK', 'Break', '10:00', '10:30', 'break'], ['P4', 'Period 4', '10:30', '11:10', 'lesson'], ['P5', 'Period 5', '11:10', '11:50', 'lesson'], ['P6', 'Period 6', '11:50', '12:30', 'lesson'],
        ['LUN', 'Lunch', '12:30', '13:10', 'break'], ['P7', 'Period 7', '13:10', '13:50', 'lesson'], ['P8', 'Period 8', '13:50', '14:30', 'lesson']]),
];
foreach ($settings as $k => $v) insert('settings', ['k' => $k, 'v' => $v]);

$tpls = [
    ['absent', 'Absence alert', '{school}: Dear Parent, {name} was marked ABSENT today ({date}). Kindly contact the class teacher if this is unexpected.'],
    ['late', 'Late arrival', '{school}: {name} arrived late to school today ({date}).'],
    ['receipt', 'Payment receipt', '{school}: Received {amount} for {name}. Receipt {no}. Balance: {balance}. Thank you.'],
    ['admission', 'Admission update', '{school}: Admission application {ref} for {name} — status: {status}. Check progress at the school website or visit the office.'],
    ['interview', 'Interview / assessment', '{school}: Dear {name}, your child’s admission assessment is on {date} at {time} at the school office. Please bring the original documents.'],
    ['welcome', 'Welcome / enrolment confirmed', '{school}: Welcome! {name} is enrolled in {class} for {term}. Pupil ID {no}. Reporting time 7:15am.'],
    ['fees', 'Fee reminder', '{school}: Dear Parent, {name} has an outstanding balance of {balance}. Kindly pay via MoMo or at the bursary. Thank you.'],
    ['results', 'Report card ready', '{school}: {term} report cards for {class} are now on the parent portal. Please log in to view your ward’s results.'],
    ['promotion', 'Promotion decision', '{school}: {name}’s end-of-year decision: {decision}. Details are on the parent portal.'],
    ['clinic', 'Taken ill at school', '{school}: {name} reported to the school clinic today ({complaint}). {action} Please call {phone} if you wish to collect the child.'],
    ['pta', 'PTA meeting', '{school}: Dear Parent, PTA General Meeting on {date} at {time}, school assembly hall. Your presence is important.'],
    ['reopen', 'Reopening date', '{school}: School reopens on {date}. Pupils should report by 7:15am in full uniform with all books.'],
    ['vacation', 'Vacation date', '{school}: The term ends on {date}. Next term begins {next}. Thank you for your support.'],
    ['closure', 'Emergency closure', '{school}: URGENT — school is closed {date} ({reason}). Further notice will follow.'],
    ['birthday_adult', 'Birthday — parent / staff', '{school}: Happy birthday, {name}! Wishing you good health and a wonderful year ahead. From all of us at {school}.'],
    ['birthday', 'Birthday — pupil', '{school}: Dear Parent, {name} turns {age} today! The staff and pupils wish {name} a very happy birthday.'],
    ['ntc', 'NTC licence renewal', '{school}: Dear {name}, your NTC teaching licence {no} expires on {date} — {when}. Please renew on the NTC portal and submit a copy to the school office.'],
    ['ntcx', 'NTC licence expired', '{school}: Dear {name}, your NTC teaching licence {no} EXPIRED on {date} ({days} days ago). You may not be assigned to a class until it is renewed. Please act now.'],
    ['nhis', 'NHIS renewal', '{school}: Dear Parent, the NHIS card for {name} expires on {date}. Please renew at the nearest NHIS office.'],
    ['imm', 'Immunisation due', '{school}: Dear Parent, {name} ({class}) is due for {vaccine} on {date} — {when}. Please take the child and the CWC card to the nearest health centre.'],
    ['immx', 'Immunisation missed', '{school}: Dear Parent, {name} ({class}) missed {vaccine}, due on {date} ({days} days ago). Please visit the health centre with the CWC card as soon as possible.'],
    ['nhisx', 'NHIS expired', '{school}: Dear Parent, the NHIS card for {name} ({no}) EXPIRED on {date}. Please renew it at the nearest NHIS office so the child stays covered.'],
    ['libover', 'Library book overdue', '{school}: "{title}" borrowed by {name} was due on {date}. Kindly help the child return it.'],
    ['bece', 'BECE notice', '{school}: JHS 3 parents — {message} Please see the examinations officer for details.'],
];
foreach ($tpls as [$k, $n, $b]) insert('templates', ['tkey' => $k, 'name' => $n, 'body' => $b]);

// ---------------- years, terms, holidays ----------------
$y25 = insert('academic_years', ['name' => '2025/2026', 'start_date' => '2025-09-09', 'end_date' => '2026-07-24', 'status' => 'Closed']);
$y26 = insert('academic_years', ['name' => '2026/2027', 'start_date' => '2026-09-08', 'end_date' => '2027-07-23', 'status' => 'Active']);
$terms = [
    [$y25, 'Term 1', '2025-09-09', '2025-12-19', '2025-09-30', 'Closed', '2025-10-23', '2025-10-24'],
    [$y25, 'Term 2', '2026-01-13', '2026-04-10', '2026-01-31', 'Closed', null, null],
    [$y25, 'Term 3', '2026-04-28', '2026-07-24', '2026-05-15', 'Closed', null, null],
    [$y26, 'Term 1', '2026-09-08', '2026-12-18', '2026-09-30', 'Active', '2026-10-22', '2026-10-23'],
    [$y26, 'Term 2', '2027-01-12', '2027-04-09', '2027-01-29', 'Planned', null, null],
    [$y26, 'Term 3', '2027-04-27', '2027-07-23', '2027-05-14', 'Planned', null, null],
];
$termIds = [];
foreach ($terms as $t) $termIds[] = insert('terms', ['year_id' => $t[0], 'name' => $t[1], 'start_date' => $t[2], 'end_date' => $t[3], 'fee_due' => $t[4], 'status' => $t[5], 'mid_break_from' => $t[6], 'mid_break_to' => $t[7]]);
$T1 = $termIds[3];
set_setting('current_year_id', $y26); set_setting('current_term_id', $T1); set_setting('admission_year_id', $y26);
foreach ([['2026-01-01', "New Year's Day"], ['2026-01-07', 'Constitution Day'], ['2026-03-06', 'Independence Day'], ['2026-04-03', 'Good Friday'], ['2026-04-06', 'Easter Monday'], ['2026-05-01', 'May Day'], ['2026-07-01', 'National Day of Prayer and Thanksgiving'], ['2026-08-04', "Founders' Day"], ['2026-09-21', 'Kwame Nkrumah Memorial Day'], ['2026-12-04', "Farmers' Day"], ['2026-12-25', 'Christmas Day'], ['2026-12-26', 'Boxing Day'], ['2027-01-01', "New Year's Day"], ['2027-01-07', 'Constitution Day'], ['2027-03-06', 'Independence Day'], ['2027-03-26', 'Good Friday'], ['2027-03-29', 'Easter Monday'], ['2027-05-01', 'May Day'], ['2027-07-01', 'National Day of Prayer and Thanksgiving'], ['2027-08-04', "Founders' Day"]] as [$d, $n])
    insert('holidays', ['hdate' => $d, 'name' => $n]);

// ---------------- levels, grade bands, houses ----------------
$LV = [['Creche', 'CR', 'Creche', 0, 1], ['Nursery 1', 'N1', 'Nursery', 2, 2], ['Nursery 2', 'N2', 'Nursery', 3, 3], ['KG 1', 'K1', 'KG', 4, 4], ['KG 2', 'K2', 'KG', 5, 5],
    ['Primary 1', 'B1', 'Primary', 6, 6], ['Primary 2', 'B2', 'Primary', 7, 7], ['Primary 3', 'B3', 'Primary', 8, 8], ['Primary 4', 'B4', 'Primary', 9, 9], ['Primary 5', 'B5', 'Primary', 10, 10], ['Primary 6', 'B6', 'Primary', 11, 11],
    ['JHS 1', 'B7', 'JHS', 12, 12], ['JHS 2', 'B8', 'JHS', 13, 13], ['JHS 3', 'B9', 'JHS', 14, 14]];
$levels = [];
foreach ($LV as $i => $l) $levels[$l[1]] = insert('levels', ['name' => $l[0], 'code' => $l[1], 'stage' => $l[2], 'ord' => $i, 'min_age' => $l[3], 'max_age' => $l[4] + 1, 'is_final' => $i === 13 ? 1 : 0, 'capacity' => $l[2] === 'Creche' ? 15 : 35]);
foreach ([[90, 100, '1', 'Highest'], [80, 89.99, '2', 'Higher'], [70, 79.99, '3', 'High'], [60, 69.99, '4', 'High Average'], [55, 59.99, '5', 'Average'], [50, 54.99, '6', 'Low Average'], [40, 49.99, '7', 'Low'], [35, 39.99, '8', 'Lower'], [0, 34.99, '9', 'Lowest']] as $b)
    insert('grade_bands', ['scale' => 'JHS', 'min_score' => $b[0], 'max_score' => $b[1], 'grade' => $b[2], 'remark' => $b[3]]);
foreach ([[80, 100, 'A', 'Advanced'], [70, 79.99, 'B', 'Proficient'], [60, 69.99, 'C', 'Approaching Proficiency'], [50, 59.99, 'D', 'Developing'], [40, 49.99, 'E', 'Emerging'], [0, 39.99, 'F', 'Needs Support']] as $b)
    insert('grade_bands', ['scale' => 'BASIC', 'min_score' => $b[0], 'max_score' => $b[1], 'grade' => $b[2], 'remark' => $b[3]]);
$houses = [];
foreach ([['Nkrumah House', '#CE1126'], ['Yaa Asantewaa House', '#d4a90a'], ['Aggrey House', '#006B3F'], ['Danquah House', '#1b4f8a']] as $h) $houses[] = insert('houses', ['name' => $h[0], 'colour' => $h[1]]);

// ---------------- staff ----------------
$PFX = ['024', '054', '055', '059', '020', '050', '026', '056', '027', '053'];
$phone = fn() => $pick($PFX) . str_pad((string) mt_rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
$sn = 0;
$mkStaff = function (string $title, string $first, string $last, string $sex, string $job, string $dept, array $extra = []) use (&$sn, $phone, $R, $pick) {
    $sn++;
    $teach = str_contains($job, 'Teacher') || str_contains($job, 'Head') || str_contains($job, 'Caregiver');
    return insert('staff', array_merge([
        'staff_no' => 'STF' . str_pad((string) $sn, 3, '0', STR_PAD_LEFT), 'title' => $title, 'first_name' => $first, 'last_name' => $last, 'sex' => $sex,
        'dob' => sprintf('%d-%02d-%02d', $R(1968, 1998), $R(1, 12), $R(1, 28)), 'phone' => $phone(),
        'email' => strtolower(preg_replace('/[^a-z.]/i', '', $first . '.' . $last)) . '@hansuamodel.edu.gh', 'job_title' => $job, 'dept' => $dept,
        'qualification' => 'B.Ed Basic Education', 'employment' => 'Permanent', 'ntc_licence' => $teach ? 'NTC/' . $R(100000, 999999) : null,
        'licence_expiry' => $teach ? sprintf('%d-%02d-%02d', $R(2027, 2029), $R(1, 12), $R(1, 28)) : null, 'ssnit_no' => 'C' . $R(10000000, 99999999) . 'A',
        'hired_on' => sprintf('%d-%02d-01', $R(2008, 2025), $R(1, 12)), 'salary_p' => $R(2600, 5200) * 100, 'address' => $pick(['Hansua', 'Techiman', 'Tanoso', 'Kenten']),
    ], $extra));
};
$head = $mkStaff('Mrs.', 'Comfort', 'Adjei-Boateng', 'F', 'Headteacher', 'Administration', ['qualification' => 'M.Ed Educational Leadership', 'salary_p' => 820000]);
$prop = $mkStaff('Dr.', 'Kwabena', 'Owusu-Ansah', 'M', 'Proprietor', 'Management', ['qualification' => 'PhD Education', 'employment' => 'Owner', 'ntc_licence' => null, 'licence_expiry' => null, 'salary_p' => 0]);
$coord = $mkStaff('Mr.', 'Isaac', 'Nkansah', 'M', 'Assistant Head (Academic)', 'Academics', ['qualification' => 'M.Ed Curriculum Studies']);
$adminS = $mkStaff('Ms.', 'Gifty', 'Asare', 'F', 'School Administrator', 'Administration', ['qualification' => 'HND Secretaryship']);
$bursar = $mkStaff('Mr.', 'Kofi', 'Badu', 'M', 'Bursar', 'Finance', ['qualification' => 'B.Com Accounting']);
$acct = $mkStaff('Mrs.', 'Esther', 'Takyiwaa', 'F', 'Accountant', 'Finance', ['qualification' => 'ICAG Part-Qualified']);
$nurse = $mkStaff('Mrs.', 'Patience', 'Ampofo', 'F', 'School Nurse', 'Health', ['qualification' => 'Registered General Nurse (RGN)']);
$welS = $mkStaff('Mr.', 'Richard', 'Kusi', 'M', 'Welfare Officer & Counsellor', 'Welfare', ['qualification' => 'B.A. Guidance & Counselling']);
$libS = $mkStaff('Ms.', 'Rita', 'Oforiwaa', 'F', 'Librarian', 'Library', ['qualification' => 'Diploma in Library Studies']);
$trnS = $mkStaff('Mr.', 'Alhassan', 'Mahama', 'M', 'Transport Officer', 'Transport', ['qualification' => 'Diploma in Logistics']);
$drv1 = $mkStaff('Mr.', 'Kwaku', 'Nimo', 'M', 'Driver', 'Transport', ['qualification' => 'DVLA Licence Class D']);
$drv2 = $mkStaff('Mr.', 'Yaw', 'Sekyere', 'M', 'Driver', 'Transport', ['qualification' => 'DVLA Licence Class D']);

// ---------------- classes & class teachers ----------------
$ct = [['Mrs.', 'Akua', 'Nsiah', 'F'], ['Ms.', 'Abena', 'Konadu', 'F'], ['Ms.', 'Adwoa', 'Serwaa', 'F'], ['Mrs.', 'Joyce', 'Addai', 'F'], ['Ms.', 'Linda', 'Afriyie', 'F'], ['Mrs.', 'Mercy', 'Asantewaa', 'F'], ['Mr.', 'Daniel', 'Boakye', 'M'], ['Ms.', 'Priscilla', 'Ofosu', 'F'], ['Mr.', 'Kwasi', 'Amankwah', 'M'], ['Mrs.', 'Faustina', 'Gyimah', 'F'], ['Mr.', 'Emmanuel', 'Tetteh', 'M'], ['Mr.', 'Samuel', 'Owusu-Afriyie', 'M'], ['Ms.', 'Josephine', 'Anane', 'F'], ['Mr.', 'Prince', 'Agyemang', 'M'], ['Mrs.', 'Grace', 'Darkwa', 'F']];
$classes = []; $i = 0;
foreach ($LV as $ord => $l) {
    foreach ($l[1] === 'B7' ? ['A', 'B'] : ['A'] as $stream) {
        $n = $ct[$i++];
        $ecd = in_array($l[2], ['Creche', 'Nursery'], true);
        $tid = $mkStaff($n[0], $n[1], $n[2], $n[3], $ecd ? 'Caregiver / Class Teacher' : 'Class Teacher', $l[2], ['qualification' => $ecd ? 'Diploma in Early Childhood Education' : 'B.Ed Basic Education']);
        $name = $l[0] . ($l[1] === 'B7' ? ' ' . $stream : '');
        $classes[] = ['id' => insert('classes', ['level_id' => $levels[$l[1]], 'stream' => $stream, 'name' => $name, 'room' => ($l[2] === 'JHS' ? 'J-' : ($l[2] === 'Primary' ? 'P-' : 'E-')) . ($ord + 1) . $stream, 'teacher_id' => $tid, 'capacity' => $l[2] === 'Creche' ? 15 : 35]),
            'code' => $l[1], 'stage' => $l[2], 'ord' => $ord, 'teacher' => $tid, 'name' => $name];
    }
}

// ---------------- subjects ----------------
$KG = ['K1', 'K2']; $PRI = ['B1', 'B2', 'B3', 'B4', 'B5', 'B6']; $UP = ['B4', 'B5', 'B6']; $JHS = ['B7', 'B8', 'B9'];
$subjects = [];
foreach ([['LL', 'Language & Literacy', $KG], ['NUM', 'Numeracy', $KG], ['OWK', 'Our World Our People (KG)', $KG], ['CRK', 'Creative Arts (KG)', $KG],
    ['ENG', 'English Language', array_merge($PRI, $JHS)], ['MTH', 'Mathematics', array_merge($PRI, $JHS)], ['SCI', 'Science', array_merge($PRI, $JHS)],
    ['OWP', 'Our World Our People', $PRI], ['HIS', 'History', $PRI], ['RME', 'Religious & Moral Education', array_merge($PRI, $JHS)],
    ['CAD', 'Creative Arts & Design', array_merge($PRI, $JHS)], ['GHL', 'Ghanaian Language (Asante Twi)', array_merge($PRI, $JHS)],
    ['CMP', 'Computing', array_merge($PRI, $JHS)], ['FRE', 'French', array_merge($UP, $JHS), 0], ['SOC', 'Social Studies', $JHS], ['CTE', 'Career Technology', $JHS],
    ['PE', 'Physical & Health Education', array_merge($KG, $PRI, $JHS), 1, 0]] as $s) {
    $sid = insert('subjects', ['code' => $s[0], 'name' => $s[1], 'is_core' => $s[3] ?? 1, 'examinable' => $s[4] ?? 1]);
    foreach ($s[2] as $lc) insert('subject_levels', ['subject_id' => $sid, 'level_id' => $levels[$lc]]);
    $subjects[$s[0]] = $sid;
}
$spec = [];
foreach ([['Mr.', 'Kwadwo', 'Fosu', 'M', 'MTH'], ['Mrs.', 'Grace', 'Oduro', 'F', 'ENG'], ['Mr.', 'Ebenezer', 'Quansah', 'M', 'SCI'], ['Mr.', 'Kofi', 'Adomako', 'M', 'SOC'], ['Mr.', 'Michael', 'Ankomah', 'M', 'CMP'], ['Ms.', 'Nadia', 'Koné', 'F', 'FRE'], ['Mr.', 'Yaw', 'Frimpong', 'M', 'CTE'], ['Ms.', 'Afia', 'Pokuaa', 'F', 'CAD'], ['Mr.', 'Kwabena', 'Anokye', 'M', 'GHL'], ['Mr.', 'Seidu', 'Abubakar', 'M', 'RME'], ['Mr.', 'Kelvin', 'Arthur', 'M', 'PE']] as $n)
    $spec[$n[4]] = $mkStaff($n[0], $n[1], $n[2], $n[3], 'Subject Teacher — ' . val('SELECT name FROM subjects WHERE code=?', [$n[4]]), 'JHS', ['qualification' => 'B.Ed ' . val('SELECT name FROM subjects WHERE code=?', [$n[4]])]);
q('UPDATE staff SET licence_expiry=? WHERE id=?', [date('Y-m-d', strtotime('+40 days')), $spec['PE']]);
q('UPDATE staff SET licence_expiry=? WHERE id=?', [date('Y-m-d', strtotime('-12 days')), $spec['CTE']]);

// ---------------- users ----------------
$pw = password_hash('school123', PASSWORD_DEFAULT);
$mkUser = fn(string $username, string $role, ?int $staffId, string $name) => insert('users', ['username' => $username, 'name' => $name, 'role' => $role, 'staff_id' => $staffId, 'password_hash' => $pw]);
$sname = fn(int $id) => staff_name(row('SELECT * FROM staff WHERE id=?', [$id]));
$adminUid = $mkUser('admin', 'super', null, 'System Administrator');
$mkUser('proprietor', 'prop', $prop, $sname($prop)); $mkUser('head', 'head', $head, $sname($head)); $mkUser('coordinator', 'coord', $coord, $sname($coord));
$mkUser('office', 'admin', $adminS, $sname($adminS)); $mkUser('bursar', 'bursar', $bursar, $sname($bursar)); $mkUser('accountant', 'accountant', $acct, $sname($acct));
$mkUser('nurse', 'nurse', $nurse, $sname($nurse)); $mkUser('welfare', 'welfare', $welS, $sname($welS)); $mkUser('librarian', 'librarian', $libS, $sname($libS));
$mkUser('transport', 'transport', $trnS, $sname($trnS)); $mkUser('auditor', 'auditor', null, 'Mr. Joseph Kwakye (External Auditor)');
$p4 = array_values(array_filter($classes, fn($c) => $c['code'] === 'B4'))[0];
$mkUser('teacher', 'teacher', $p4['teacher'], $sname($p4['teacher']));
$mkUser('maths', 'subject', $spec['MTH'], $sname($spec['MTH']));
foreach ($classes as $c) if ($c['teacher'] !== $p4['teacher']) $mkUser(strtolower(val('SELECT staff_no FROM staff WHERE id=?', [$c['teacher']])), 'teacher', $c['teacher'], $sname($c['teacher']));
foreach ($spec as $code => $sid) if ($code !== 'MTH') $mkUser(strtolower(val('SELECT staff_no FROM staff WHERE id=?', [$sid])), 'subject', $sid, $sname($sid));
$_SESSION['uid'] = $adminUid; // services run as the system administrator during seeding

if (!empty($GLOBALS['SEED_EMPTY'])) { echo "Empty school created (no pupils). Sign in as admin / school123 and change the password.\n"; return; }

// ---------------- transport ----------------
$v1 = insert('vehicles', ['reg_no' => 'BA 2451-19', 'make' => 'Toyota Coaster', 'seats' => 30, 'driver_id' => $drv1, 'insurance_expiry' => '2027-02-28', 'roadworthy_expiry' => date('Y-m-d', strtotime('+20 days')), 'next_service' => date('Y-m-d', strtotime('+12 days'))]);
$v2 = insert('vehicles', ['reg_no' => 'GT 7830-22', 'make' => 'Nissan Urvan', 'seats' => 18, 'driver_id' => $drv2, 'insurance_expiry' => '2026-12-31', 'roadworthy_expiry' => '2027-01-15', 'next_service' => '2027-01-30']);
$routes = [
    insert('routes', ['name' => 'Route A — Techiman Central', 'vehicle_id' => $v1, 'fee_p' => 65000, 'stops' => "Techiman Market\nHoly Family Hospital Junction\nKenten\nHansua", 'am_time' => '06:30', 'pm_time' => '15:00']),
    insert('routes', ['name' => 'Route B — Tanoso / Tuobodom Road', 'vehicle_id' => $v2, 'fee_p' => 55000, 'stops' => "Tuobodom Road Junction\nTanoso Station\nAhenbronum\nHansua", 'am_time' => '06:40', 'pm_time' => '15:05']),
    insert('routes', ['name' => 'Route C — Aworowa', 'vehicle_id' => $v1, 'fee_p' => 50000, 'stops' => "Aworowa\nBuoyem Junction\nHansua", 'am_time' => '06:15', 'pm_time' => '15:40']),
];

// ---------------- fee structure (all three terms of the current year) ----------------
$tuition = ['Creche' => 1300, 'Nursery' => 1150, 'KG' => 1150, 'Primary' => 1100, 'JHS' => 1450];
$allLv = array_values($levels);
$addFee = function (int $term, string $cat, string $name, int $cedis, array $lvIds, int $optional = 0) {
    $id = insert('fee_items', ['term_id' => $term, 'category' => $cat, 'name' => $name, 'amount_p' => $cedis * 100, 'optional' => $optional]);
    foreach ($lvIds as $l) insert('fee_item_levels', ['fee_item_id' => $id, 'level_id' => $l]);
};
$lvByStage = fn(string $st) => array_map('intval', array_column(rows('SELECT id FROM levels WHERE stage=?', [$st]), 'id'));
$upper = [$levels['B4'], $levels['B5'], $levels['B6']];
foreach (array_slice($termIds, 3) as $tid) {
    foreach ($tuition as $st => $amt) $addFee($tid, 'Tuition', 'Tuition — ' . $st, $amt, $st === 'Primary' ? array_values(array_diff($lvByStage('Primary'), $upper)) : $lvByStage($st));
    $addFee($tid, 'Tuition', 'Tuition — Upper Primary', 1200, $upper);
    $addFee($tid, 'Feeding', 'School feeding (60 days)', 600, $allLv);
    $addFee($tid, 'Books & Stationery', 'Exercise books, workbooks & stationery', 250, array_slice($allLv, 3));
    $addFee($tid, 'Care Supplies', 'Diapers, wipes & nap-time supplies', 150, $lvByStage('Creche'));
    $addFee($tid, 'PTA Levy', 'PTA levy', 50, $allLv);
    $addFee($tid, 'ICT', 'ICT / computer lab', 80, array_slice($allLv, 5));
    $addFee($tid, 'Sports & Culture', 'Sports & cultural activities', 40, array_slice($allLv, 3));
    $addFee($tid, 'Examination', 'End-of-term examination', 60, array_slice($allLv, 5));
    $addFee($tid, 'Transport', 'School bus (per route)', 550, $allLv, 1);
    $addFee($tid, 'Admission', 'Admission / registration fee', 300, $allLv, 1);
    $addFee($tid, 'Admission', 'School uniform & PE kit', 350, $allLv, 1);
}

// ---------------- guardians & pupils ----------------
$MN = ['Kwame', 'Kwaku', 'Kwadwo', 'Kwabena', 'Kwasi', 'Kofi', 'Yaw', 'Kwesi', 'Emmanuel', 'Samuel', 'Daniel', 'Michael', 'Richard', 'Prince', 'Isaac', 'Ebenezer', 'Nana Yaw', 'Ibrahim', 'Abdul-Rahman', 'Fuseini', 'Mohammed', 'Elijah', 'Caleb', 'Jeremiah', 'Nhyira', 'Kelvin', 'Benedict'];
$FN = ['Akosua', 'Adwoa', 'Abena', 'Akua', 'Yaa', 'Afua', 'Ama', 'Esi', 'Afia', 'Mercy', 'Grace', 'Priscilla', 'Gifty', 'Joyce', 'Linda', 'Abigail', 'Josephine', 'Faustina', 'Maame', 'Zainab', 'Fatima', 'Hawa', 'Amina', 'Nana Ama', 'Dzifa', 'Elikem', 'Serwaa', 'Adepa', 'Ohenewaa'];
$SN = ['Mensah', 'Owusu', 'Boateng', 'Asante', 'Osei', 'Agyeman', 'Appiah', 'Addo', 'Ofori', 'Bonsu', 'Gyasi', 'Sarpong', 'Amponsah', 'Kyei', 'Opoku', 'Darko', 'Frimpong', 'Asamoah', 'Adjei', 'Nyarko', 'Antwi', 'Donkor', 'Baffoe', 'Twumasi', 'Takyi', 'Kumi', 'Yeboah', 'Amoako', 'Issah', 'Seidu', 'Awuah', 'Manu', 'Ntim', 'Oppong', 'Acheampong', 'Kwarteng', 'Ansah', 'Duah', 'Gyamfi', 'Poku'];
$TOWNS = ['Techiman', 'Tuobodom', 'Tanoso', 'Offuman', 'Kintampo', 'Nkoranza', 'Wenchi', 'Sunyani', 'Kumasi', 'Hansua'];
$AREAS = ['Hansua', 'Techiman Central', 'Tanoso', 'Tuobodom Road', 'Aworowa', 'Kenten', 'Ahenbronum', 'Dwomo', 'Mangoase', 'Ntankro'];
$OCC = ['Trader', 'Farmer', 'Teacher', 'Nurse', 'Driver', 'Seamstress', 'Mechanic', 'Civil Servant', 'Banker', 'Pharmacist', 'Carpenter', 'Businessman', 'Businesswoman', 'Police Officer', 'Hairdresser', 'Accountant'];
$guardianPool = [];
$mkGuardian = function (string $last, bool $female) use (&$guardianPool, $pick, $FN, $MN, $phone, $OCC, $AREAS) {
    do { $ph = $phone(); } while (val('SELECT 1 FROM guardians WHERE phone=?', [$ph]));
    $id = insert('guardians', ['title' => $female ? $pick(['Mrs.', 'Mrs.', 'Ms.', 'Madam']) : $pick(['Mr.', 'Mr.', 'Mr.', 'Alhaji', 'Rev.']), 'first_name' => $female ? $pick($FN) : $pick($MN), 'last_name' => $last, 'sex' => $female ? 'F' : 'M', 'phone' => $ph, 'occupation' => $pick($OCC), 'address' => $pick($AREAS) . ', Techiman', 'prefers' => $pick(['SMS', 'SMS', 'WhatsApp']), 'dob' => mt_rand(0, 6) ? sprintf('%d-%02d-%02d', mt_rand(1972, 1996), mt_rand(1, 12), mt_rand(1, 28)) : null]);
    $guardianPool[] = $id;
    return $id;
};
$demoParent = insert('guardians', ['title' => 'Mr.', 'first_name' => 'Kwame', 'last_name' => 'Asante', 'sex' => 'M', 'phone' => '0244000001', 'email' => 'kwame.asante@example.com', 'occupation' => 'Pharmacist', 'address' => 'Kenten, Techiman']);
insert('users', ['username' => '0244000001', 'name' => 'Mr. Kwame Asante', 'role' => 'parent', 'guardian_id' => $demoParent, 'password_hash' => password_hash('parent123', PASSWORD_DEFAULT)]);

$pupilNo = 0; $allPupils = [];
$sizes = ['CR' => 9, 'N1' => 14, 'N2' => 15, 'K1' => 18, 'K2' => 18, 'B1' => 20, 'B2' => 19, 'B3' => 20, 'B4' => 21, 'B5' => 19, 'B6' => 20, 'B7' => 17, 'B8' => 22, 'B9' => 21];
$yearStart = 2026;
foreach ($classes as $ci => $c) {
    $n = $sizes[$c['code']];
    for ($k = 0; $k < $n; $k++) {
        $female = mt_rand(0, 1) === 1;
        $isDemo = ($c['code'] === 'B8' && $k === 0) || ($c['code'] === 'B4' && $k === 0);
        $last = $isDemo ? 'Asante' : $pick($SN);
        $ageY = $c['ord'] === 0 ? mt_rand(1, 2) : $c['ord'] + 1;
        $dob = $c['ord'] === 0 ? date('Y-m-d', strtotime('-' . mt_rand(10, 22) . ' months')) : sprintf('%d-%02d-%02d', $yearStart - $ageY - (mt_rand(0, 3) === 0 ? 1 : 0), mt_rand(1, 12), mt_rand(1, 28));
        if ($k === 2) $dob = ($yearStart - $ageY) . date('-m-d', strtotime('+1 day')); // a birthday tomorrow
        $pupilNo++;
        $route = mt_rand(0, 3) === 0 ? $pick($routes) : null;
        $pid = insert('pupils', [
            'pupil_no' => 'HMS/' . str_pad((string) $pupilNo, 5, '0', STR_PAD_LEFT), 'first_name' => $female ? $pick($FN) : $pick($MN), 'other_names' => mt_rand(0, 2) === 0 ? ($female ? $pick($FN) : $pick($MN)) : null,
            'last_name' => $last, 'sex' => $female ? 'F' : 'M', 'dob' => $dob, 'class_id' => $c['id'], 'house_id' => $houses[$pupilNo % 4], 'route_id' => $route, 'feeding' => mt_rand(0, 6) ? 1 : 0,
            'status' => 'Active', 'admitted_on' => sprintf('%d-09-0%d', max(2015, $yearStart - mt_rand(0, $c['ord'] + 1)), mt_rand(1, 9)), 'hometown' => $pick($TOWNS),
            'religion' => $pick(['Christian', 'Christian', 'Christian', 'Muslim', '']), 'address' => $pick($AREAS) . ', Techiman', 'gps' => 'BT-' . str_pad((string) mt_rand(1, 999), 4, '0', STR_PAD_LEFT) . '-' . mt_rand(1000, 9999),
        ]);
        if ($isDemo) $g = $demoParent;
        elseif ($guardianPool && mt_rand(0, 5) === 0) { $g = $pick($guardianPool); q('UPDATE pupils SET last_name=(SELECT last_name FROM guardians WHERE id=?) WHERE id=?', [$g, $pid]); }
        else $g = $mkGuardian($last, mt_rand(0, 2) === 0);
        insert('pupil_guardians', ['pupil_id' => $pid, 'guardian_id' => $g, 'relation' => val('SELECT sex FROM guardians WHERE id=?', [$g]) === 'F' ? 'Mother' : 'Father', 'is_primary' => 1]);
        if (mt_rand(0, 2) === 0 && !$isDemo) { $g2 = $mkGuardian($last, true); insert('pupil_guardians', ['pupil_id' => $pid, 'guardian_id' => $g2, 'relation' => 'Mother', 'is_primary' => 0]); }
        insert('enrolments', ['pupil_id' => $pid, 'year_id' => $y26, 'class_id' => $c['id'], 'status' => 'Active']);
        if ($c['ord'] > 0) {
            $prevClass = array_values(array_filter($classes, fn($x) => $x['ord'] === $c['ord'] - 1))[0];
            insert('enrolments', ['pupil_id' => $pid, 'year_id' => $y25, 'class_id' => $prevClass['id'], 'status' => 'Promoted']);
        }
        $nhisExp = mt_rand(0, 5) === 0 ? date('Y-m-d', strtotime('+' . mt_rand(-20, 50) . ' days')) : sprintf('%d-%02d-%02d', 2027, mt_rand(1, 12), mt_rand(1, 28));
        insert('health_profiles', ['pupil_id' => $pid, 'blood_group' => $pick(['O+', 'O+', 'A+', 'B+', 'AB+', 'O-', '']), 'allergies' => mt_rand(0, 9) === 0 ? $pick(['Groundnuts', 'Penicillin', 'Dust (asthma trigger)', 'Seafood']) : null,
            'conditions' => mt_rand(0, 14) === 0 ? $pick(['Asthma', 'Sickle cell (SS)', 'Eczema']) : null, 'nhis_no' => (string) mt_rand(10000000, 99999999), 'nhis_expiry' => $nhisExp]);
        $allPupils[] = ['id' => $pid, 'class' => $c, 'ability' => mt_rand(30, 95)];
    }
}
$demoKid = (int) val("SELECT p.id FROM pupils p JOIN classes c ON c.id=p.class_id WHERE p.last_name='Asante' AND c.name='JHS 2' LIMIT 1");
insert('users', ['username' => 'pupil', 'name' => val("SELECT CONCAT(first_name,' ',last_name) FROM pupils WHERE id=?", [$demoKid]), 'role' => 'pupil', 'pupil_id' => $demoKid, 'password_hash' => password_hash('pupil123', PASSWORD_DEFAULT)]);
echo count($allPupils) . " pupils.\n";

// scholarships
foreach (array_slice($allPupils, 30, 4) as $i => $p)
    insert('scholarships', ['pupil_id' => $p['id'], 'name' => $i % 2 ? 'Staff child bursary' : 'Proprietor’s needs-based scholarship', 'kind' => 'Percent', 'value' => $i % 2 ? 50 : 30, 'applies_to' => 'Tuition', 'reason' => $i % 2 ? 'Parent is a member of teaching staff' : 'Single parent, loss of income — letter from the assembly member on file', 'status' => 'Approved', 'approved_by' => $adminUid]);

// ---------------- timetable (primary uses class teacher, JHS uses specialists; clash-free) ----------------
$busy = [];
foreach ($classes as $c) {
    if (!in_array($c['stage'], ['Primary', 'JHS'], true)) continue;
    $subs = rows('SELECT s.* FROM subjects s JOIN subject_levels sl ON sl.subject_id=s.id WHERE sl.level_id=(SELECT level_id FROM classes WHERE id=?)', [$c['id']]);
    $slot = 0;
    for ($d = 1; $d <= 5; $d++) foreach (['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8'] as $per) {
        for ($try = 0; $try < count($subs); $try++) {
            $s = $subs[($slot + $try) % count($subs)];
            $teacher = $c['stage'] === 'JHS' ? ($spec[$s['code']] ?? $c['teacher']) : (in_array($s['code'], ['FRE', 'CMP', 'PE'], true) ? $spec[$s['code']] : $c['teacher']);
            if (!isset($busy["$teacher-$d-$per"])) { $busy["$teacher-$d-$per"] = 1; insert('timetable', ['class_id' => $c['id'], 'day' => $d, 'period' => $per, 'subject_id' => $s['id'], 'teacher_id' => $teacher]); break; }
        }
        $slot++;
    }
}

// ---------------- attendance: every school day of term 1 up to yesterday ----------------
$teachUsers = [];
foreach (rows("SELECT id, staff_id FROM users WHERE role IN ('teacher','subject')") as $u) $teachUsers[$u['staff_id']] = $u['id'];
$d = '2026-09-08'; $days = 0;
$pdo = db();
while ($d < $TODAY) {
    if (is_school_day($d)) {
        $days++;
        foreach ($classes as $c) {
            if ($d === date('Y-m-d', strtotime($TODAY . ' -1 day')) && in_array($c['code'], ['B4', 'B9'], true)) continue; // a couple of missing registers
            $rid = insert('registers', ['class_id' => $c['id'], 'rdate' => $d, 'term_id' => $T1, 'submitted_by' => $teachUsers[$c['teacher']] ?? $adminUid, 'submitted_at' => $d . ' 08:1' . mt_rand(0, 9) . ':00']);
            $vals = [];
            foreach ($allPupils as $p) {
                if ($p['class']['id'] !== $c['id']) continue;
                $r = mt_rand(1, 100); $chronic = $p['ability'] < 36;
                $m = $r <= ($chronic ? 78 : 93) ? 'P' : ($r <= ($chronic ? 90 : 96) ? 'A' : ($r <= 99 ? 'L' : 'E'));
                $vals[] = "($rid,{$p['id']},'$m')";
            }
            if ($vals) $pdo->exec('INSERT INTO register_marks (register_id,pupil_id,mark) VALUES ' . implode(',', $vals));
        }
    }
    $d = date('Y-m-d', strtotime($d . ' +1 day'));
}
echo "$days school days of attendance.\n";

// ---------------- assessments for term 1 ----------------
$histBy = 'Mrs. Comfort Adjei-Boateng';
foreach ($classes as $c) {
    if (in_array($c['stage'], ['Creche', 'Nursery'], true)) continue;
    $subs = rows('SELECT s.* FROM subjects s JOIN subject_levels sl ON sl.subject_id=s.id WHERE sl.level_id=(SELECT level_id FROM classes WHERE id=?) AND s.examinable=1', [$c['id']]);
    $target = in_array($c['code'], ['B1', 'B2', 'B3', 'B5', 'B6'], true) ? 'Published' : null;
    foreach ($subs as $si => $s) {
        $sheet = Results::sheet($T1, $c['id'], (int) $s['id'], true);
        $complete = !in_array($c['code'], ['K1', 'B4'], true) || $si < 3;
        $vals = [];
        foreach ($allPupils as $p) {
            if ($p['class']['id'] !== $c['id']) continue;
            $base = $p['ability'] + mt_rand(-12, 12);
            $ca = max(8, min(50, round($base / 2 + mt_rand(-4, 4))));
            $ex = $complete ? max(15, min(100, $base + mt_rand(-10, 10))) : 'NULL';
            $vals[] = "({$sheet['id']},{$p['id']},$ca,$ex)";
        }
        if ($vals) $pdo->exec('INSERT INTO marks (sheet_id,pupil_id,ca,ex) VALUES ' . implode(',', $vals));
        $status = $target ?? ($c['stage'] === 'JHS' ? ['Teacher Submitted', 'Reviewed', 'Approved', 'Draft'][$si % 4] : ($complete ? 'Teacher Submitted' : 'Draft'));
        if ($c['code'] === 'B9') $status = 'Published';
        $steps = array_slice(Results::STEPS, 1, array_search($status, Results::STEPS, true));
        foreach ($steps as $st) insert('sheet_history', ['sheet_id' => $sheet['id'], 'status' => $st, 'by_name' => $st === 'Teacher Submitted' ? $sname($c['teacher']) : $histBy]);
        update('mark_sheets', ['status' => $status], 'id=?', [$sheet['id']]);
    }
}
$conduct = ['Excellent', 'Very Good', 'Good', 'Good', 'Satisfactory'];
$comments = ['A dedicated pupil. Keep it up!', 'Good progress this term; read more at home.', 'Hardworking and respectful.', 'Can do better with more concentration.', 'Very good performance. Well done.', 'Needs to improve on punctuality.'];
foreach ($classes as $c) {
    if (!in_array($c['code'], ['B1', 'B2', 'B3', 'B5', 'B6', 'B9'], true)) continue;
    foreach (Results::roster($T1, $c['id']) as $p) {
        $card = Results::card($T1, (int) $p['id'], $c['id']);
        update('report_cards', ['teacher_comment' => $pick($comments), 'head_comment' => 'Promising. Keep working hard.', 'conduct' => $pick($conduct), 'attitude' => $pick(['Hardworking', 'Attentive', 'Cooperative', 'Punctual']), 'interest' => $pick(['Football', 'Reading', 'Drawing', 'Music', 'Quiz & debate', 'Coding'])], 'id=?', [$card['id']]);
    }
    Results::publishClass($T1, $c['id']);
}
// ECD developmental ratings for nursery
$domains = json_decode(setting('ecd_domains'), true);
foreach ($allPupils as $p) if (in_array($p['class']['stage'], ['Creche', 'Nursery'], true))
    foreach ($domains as $dm) insert('ecd_ratings', ['term_id' => $T1, 'pupil_id' => $p['id'], 'domain' => $dm, 'rating' => $pick(['Developing', 'Achieved', 'Achieved', 'Exceeding', 'Emerging'])]);

// ---------------- finance: invoices for all, payments for most ----------------
[$ok] = Finance::bulkInvoice($T1, null);
echo "$ok term invoices.\n";
$users = array_column(rows("SELECT id, username FROM users WHERE username IN ('bursar','accountant')"), 'id', 'username');
$_SESSION['uid'] = $users['bursar'];
$methods = ['Cash', 'Cash', 'Cash', 'MTN Mobile Money', 'MTN Mobile Money', 'Telecel Cash', 'Bank Deposit', 'AirtelTigo Money'];
$refN = 7000000;
foreach ($allPupils as $i => $p) {
    $bal = Finance::balance($p['id']); if ($bal <= 0) continue;
    $r = mt_rand(1, 100);
    $portions = $r <= 45 ? [1.0] : ($r <= 70 ? [0.5, 0.25] : ($r <= 85 ? [0.4] : []));
    foreach ($portions as $k => $frac) {
        $amt = round($bal * $frac / 100 / 5) * 5; if ($amt <= 0) continue;
        if ($frac === 1.0) $amt = $bal / 100;
        $m = $pick($methods);
        $date = date('Y-m-d', strtotime('2026-09-08 +' . mt_rand(0, max(0, (int) ((strtotime($TODAY) - strtotime('2026-09-08')) / 86400) - 1)) . ' days'));
        $g = primary_guardian($p['id']);
        $pid = Finance::pay(['pupil_id' => $p['id'], 'amount' => $amt, 'method' => $m, 'reference' => $m === 'Cash' ? '' : ($m === 'Bank Deposit' ? 'GCB' : 'MP') . ($refN++), 'payer' => $g['title'] . ' ' . $g['last_name'], 'payer_phone' => $g['phone'], 'pay_date' => $date]);
        // most MoMo/bank receipts already verified by the accountant
        if ($m !== 'Cash' && mt_rand(0, 9) > 1) update('payments', ['status' => 'Manually Verified', 'verified_by' => $users['accountant'], 'verified_at' => $date . ' 16:00:00'], 'id=?', [$pid]);
        q('UPDATE payments SET created_at=? WHERE id=?', [$date . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 15), mt_rand(0, 59)), $pid]);
    }
}
$_SESSION['uid'] = $adminUid;
foreach ([['Utilities (ECG/Water)', 'ECG prepaid top-up — November', 'ECG Techiman', 1850], ['Feeding Supplies', 'Rice, beans, oil & gari for kitchen', 'Techiman Market traders', 6200], ['Teaching Materials', 'JHS science lab consumables', 'Kumasi Scientific Ltd', 980], ['Fuel & Transport', 'Diesel for school buses (week 12)', 'Star Oil Techiman', 2400], ['Repairs & Maintenance', 'Plumbing — girls’ washrooms', 'Mr. Yeboah (plumber)', 650], ['Internet & Telephone', 'Fibre internet — November', 'Telecel Ghana', 450]] as $k => $x)
    insert('expenses', ['edate' => date('Y-m-d', strtotime('-' . (3 + $k * 5) . ' days')), 'category' => $x[0], 'description' => $x[1], 'payee' => $x[2], 'reference' => sprintf('PV/%s/%03d', date('Y'), $k + 1), 'amount_p' => $x[3] * 100, 'method' => $k % 2 ? 'Bank Transfer' : 'Cash', 'status' => $k === 0 ? 'Pending' : 'Approved', 'recorded_by' => $users['bursar'], 'approved_by' => $k === 0 ? null : $users['accountant']]);

// ---------------- admissions pipeline ----------------
$adm = [['Ama', 'Boakye', 'F', 'K1', 'Submitted'], ['Kojo', 'Mensah', 'M', 'B1', 'Under Review'], ['Esi', 'Arthur', 'F', 'B7', 'Interview Scheduled'], ['Yaw', 'Darko', 'M', 'N1', 'Offer Sent'], ['Adjoa', 'Frimpong', 'F', 'B4', 'Offer Accepted'], ['Fuseini', 'Issah', 'M', 'B8', 'Waitlisted'], ['Abena', 'Owusu', 'F', 'CR', 'Submitted'], ['Kwame', 'Nyarko', 'M', 'K2', 'Changes Requested']];
foreach ($adm as $i => $x) {
    $lv = row('SELECT * FROM levels WHERE code=?', [$x[3]]);
    $age = $lv['ord'] == 0 ? 1 : (int) $lv['min_age'];
    $docs = Admissions::requiredDocs((int) $lv['id']);
    if ($i % 3 === 0) array_pop($docs);
    $a = Admissions::create(['first_name' => $x[0], 'last_name' => $x[1], 'sex' => $x[2], 'dob' => sprintf('%d-%02d-%02d', 2026 - $age, mt_rand(1, 8), mt_rand(1, 28)), 'level_id' => $lv['id'], 'g_title' => $pick(['Mr.', 'Mrs.']), 'g_first_name' => $pick($MN), 'g_last_name' => $x[1], 'g_phone' => $phone(), 'g_relation' => 'Father', 'address' => $pick($AREAS) . ', Techiman', 'docs' => $docs, 'consent' => 1], $i % 2 ? 'Online' : 'Office');
    $path = ['Submitted' => [], 'Under Review' => ['Under Review'], 'Interview Scheduled' => ['Under Review', 'Interview Scheduled'], 'Offer Sent' => ['Under Review', 'Offer Sent'], 'Offer Accepted' => ['Under Review', 'Offer Sent', 'Offer Accepted'], 'Waitlisted' => ['Under Review', 'Waitlisted'], 'Changes Requested' => ['Changes Requested']][$x[4]];
    foreach ($path as $st) Admissions::move((int) $a['id'], $st, '', ['interview_at' => date('Y-m-d 09:00', strtotime('+5 days'))], true);
}

// ---------------- community, health, welfare, library, inventory ----------------
$ev = [['PTA General Meeting', 'Meeting', '+6 days', '10:00', 'Assembly hall', 'Parents', 'Agenda: Term 1 report, feeding programme, new ICT lab.'], ['End-of-Term Examinations begin', 'Examination', '+1 days', '08:00', 'Classrooms', 'Whole school', 'KG–JHS end-of-term exams run for one week.'], ['Christmas Carols & Nativity Play', 'Event', '+10 days', '15:00', 'School park', 'Whole school', 'Parents are welcome. Pupils perform carols and a nativity play.'], ['Vacation — Term 1 ends', 'Holiday', '2026-12-18', '12:00', '', 'Whole school', 'School closes at 12 noon.'], ['Term 2 reopens', 'Term date', '2027-01-12', '07:15', '', 'Whole school', ''], ['JHS 2 excursion to Kintampo Waterfalls', 'Excursion', '2027-02-05', '06:30', 'Kintampo', 'JHS 2', 'Educational trip. Cost GH₵ 120 per pupil; consent required.'], ['Inter-house sports festival', 'Sports', '2027-03-04', '08:00', 'Techiman Park', 'Whole school', ''], ['Independence Day parade', 'Event', '2027-03-06', '07:00', 'Techiman Jubilee Park', 'Primary & JHS', '']];
foreach ($ev as $e) insert('events', ['title' => $e[0], 'kind' => $e[1], 'start_date' => str_starts_with($e[2], '+') ? date('Y-m-d', strtotime($e[2])) : $e[2], 'start_time' => $e[3], 'venue' => $e[4] ?: null, 'audience' => $e[5], 'description' => $e[6] ?: null, 'needs_consent' => $e[1] === 'Excursion' ? 1 : 0, 'cost_p' => $e[1] === 'Excursion' ? 12000 : 0, 'created_by' => $adminUid]);
$posts = [
    ['term-1-examinations-timetable', 'Term 1 examinations timetable released', 'Examinations', 'End-of-term examinations for KG to JHS start next week. Timetables are on the notice board and the parent portal.', "End-of-term examinations for KG 1 to JHS 3 begin next week and run for five school days.\n\nPupils should arrive by 7:15am with pens, pencils, a mathematical set and their exercise books. Please make sure your ward rests well and eats breakfast before school.\n\nReport cards will be published on the parent portal after the results are approved by the headteacher."],
    ['new-ict-lab', 'New 30-seat ICT laboratory opens', 'News', 'Thanks to the PTA and our proprietor, every pupil from Primary 1 now has weekly hands-on computing lessons.', "We are delighted to open our new 30-seat ICT laboratory, funded jointly by the PTA levy and the proprietor.\n\nFrom this term every class from Primary 1 to JHS 3 has at least one practical Computing lesson per week, in line with the NaCCA Computing curriculum. The ICT & Coding Club meets on Wednesdays at 2:30pm."],
    ['admissions-2027', 'Admissions open for 2026/2027 (Term 2 entry)', 'Admissions', 'Limited places in Creche, KG 1, Primary 1 and JHS 1. Apply online today.', "Applications are open for a limited number of places for Term 2 entry in Creche, KG 1, Primary 1 and JHS 1.\n\nApply online in about 10 minutes, or collect a form at the school office. You will receive an SMS with your reference number and can track the application on our website."],
    ['bece-2026-results', 'Excellent BECE 2026 results', 'Achievements', 'All candidates qualified for senior high school, with 61% scoring aggregate 6–15.', "We congratulate our 2026 BECE candidates: every one of them qualified for placement into senior high school, and 61% obtained aggregates between 6 and 15.\n\nThank you to our hardworking teachers and supportive parents."],
];
foreach ($posts as $k => $p) insert('posts', ['slug' => $p[0], 'title' => $p[1], 'category' => $p[2], 'summary' => $p[3], 'body' => $p[4], 'status' => 'Published', 'published_at' => date('Y-m-d H:i:s', strtotime('-' . ($k * 9 + 1) . ' days')), 'created_by' => $adminUid]);
insert('enquiries', ['name' => 'Mrs. Akosua Fosu', 'phone' => '0245551234', 'topic' => 'Admissions', 'message' => 'Do you have space in KG 1 for Term 2? My daughter turns 4 in January.']);

$_SESSION['uid'] = (int) val("SELECT id FROM users WHERE username='nurse'");
$cdays = array_column(rows("SELECT pay_date, COUNT(*) n, SUM(IF(method='Cash',amount_p,0)) cash, SUM(IF(method<>'Cash',amount_p,0)) other FROM payments WHERE recorded_by=? AND kind='payment' AND pay_date < CURDATE() GROUP BY pay_date ORDER BY pay_date DESC LIMIT 6", [$users['bursar']]), null, 'pay_date');
$ci = 0; foreach ($cdays as $day => $c) { $var = $ci === 2 ? -2000 : 0;
    insert('closings', ['cdate' => $day, 'cashier_id' => $users['bursar'], 'tx_count' => $c['n'], 'expected_cash_p' => (int) $c['cash'], 'non_cash_p' => (int) $c['other'], 'counted_p' => (int) $c['cash'] + $var, 'variance_p' => $var, 'note' => $var ? 'GH₵20 short — torn note returned to the bank' : null,
        'status' => $ci === 0 ? 'Pending' : 'Approved', 'approved_by' => $ci === 0 ? null : $users['accountant'], 'approved_at' => $ci === 0 ? null : $day . ' 17:30:00']); $ci++; }
$sp = $allPupils[90];
insert('scholarships', ['pupil_id' => $sp['id'], 'name' => 'Needs-based Bursary', 'kind' => 'Percent', 'value' => 25, 'applies_to' => 'Tuition,Feeding', 'reason' => 'Father lost his job in October; mother sells at the market. Recommended by the class teacher.', 'status' => 'Pending', 'requested_by' => $users['bursar']]);
foreach (array_slice($allPupils, 40, 6) as $k => $p) Health::visit(['pupil_id' => $p['id'], 'complaint' => ['Headache', 'Stomach ache', 'Minor cut on knee', 'Fever (38.2°C)', 'Nose bleed', 'Malaria symptoms'][$k], 'action_taken' => ['Rested in sick bay, given water', 'Rested; observed for 30 mins', 'Wound cleaned and dressed', 'Tepid sponging; parent called', 'Pinched nose, rested', 'Parent called to take child to hospital'][$k], 'medicine' => $k === 3 ? 'Paracetamol syrup 5ml (parent consent on file)' : '', 'outcome' => [$k === 5 ? 'Referred to hospital' : ($k === 3 ? 'Sent home' : 'Returned to class')][0], 'notify' => $k >= 3 ? 1 : 0]);
q('UPDATE clinic_visits SET vdate = vdate - INTERVAL (id % 4) DAY'); // spread this week's visits over the last few days
// earlier visits this term for the monthly statistics
foreach (range(1, 26) as $k) { $c = ['Headache', 'Insect bite — swelling', 'Vomiting', 'Grazed knee — fell at break', 'Nose bleed', 'Asthma symptoms', 'Fever and headache', 'Stomach ache'][$k % 8]; insert('clinic_visits', ['pupil_id' => $allPupils[($k * 7) % count($allPupils)]['id'], 'vdate' => date('Y-m-d H:i:s', strtotime('-' . (8 + $k * 2) . ' days 10:' . str_pad((string) ($k * 2), 2, '0', STR_PAD_LEFT))), 'complaint' => $c, 'action_taken' => $k % 3 ? 'First aid given; rested in sick bay' : 'Observed for 30 mins; parent informed', 'outcome' => $k % 9 === 0 ? 'Sent home' : 'Returned to class', 'guardian_notified' => $k % 3 ? 0 : 1, 'recorded_by' => $adminUid]); }
// EPI history for the under-fives: most doses given at the CWC; a few missed or coming up
$today = date('Y-m-d');
foreach (rows("SELECT id, dob FROM pupils WHERE status='Active' AND dob > DATE_SUB(CURDATE(), INTERVAL 5 YEAR)") as $k => $p) {
    foreach (Imm::EPI as $j => [$vac, $mo]) {
        $due = Imm::dueDate($p['dob'], $mo);
        if ($due > $today) continue;
        $missed = $k % 5 === 1 && $due > date('Y-m-d', strtotime('-40 days'));
        if ($missed) continue;
        insert('immunisations', ['pupil_id' => $p['id'], 'vaccine' => $vac, 'due_on' => $due, 'given_on' => date('Y-m-d', strtotime($due . ' +' . ($j % 3) . ' days')), 'source' => $k % 2 ? 'Ridge Hospital CWC' : 'Adabraka Polyclinic RCH']);
    }
}
// clinic supplies in the sick bay
foreach ([['Paracetamol 500mg (strip)', 'strips', 10, 60, 41], ['Oral rehydration salts (sachet)', 'sachets', 20, 100, 72], ['Plasters (box of 100)', 'boxes', 2, 6, 4], ['Gauze & bandage roll', 'rolls', 10, 30, 23], ['Methylated spirit (500ml)', 'bottles', 2, 4, 3], ['Disposable gloves (box)', 'boxes', 2, 5, 4]] as $it) {
    $iid = insert('stock_items', ['name' => $it[0], 'category' => 'Clinic supplies', 'unit' => $it[1], 'min_qty' => $it[2], 'location' => 'Sick bay']);
    insert('stock_moves', ['item_id' => $iid, 'direction' => 'IN', 'qty' => $it[3], 'mdate' => '2026-09-01', 'note' => 'Opening stock', 'by_name' => 'School nurse']);
    insert('stock_moves', ['item_id' => $iid, 'direction' => 'OUT', 'qty' => $it[3] - $it[4], 'mdate' => date('Y-m-d', strtotime('-6 days')), 'note' => 'Used in the sick bay', 'by_name' => 'School nurse']);
}
// a standing medication plan (asthma inhaler) and one pupil whose parent withholds consent for medication
$mp = $allPupils[60];
$plan = insert('med_plans', ['pupil_id' => $mp['id'], 'medicine' => 'Salbutamol inhaler', 'dose' => '2 puffs', 'schedule' => 'When wheezing, max 4 times a day', 'authorised_by' => 'Dr. A. Mensah, Ridge Hospital (letter on file)', 'from_date' => date('Y-m-d', strtotime('-30 days')), 'to_date' => date('Y-m-d', strtotime('+60 days')), 'created_by' => $adminUid]);
insert('med_doses', ['plan_id' => $plan, 'given_at' => date('Y-m-d 10:20:00', strtotime('-2 days')), 'given_by' => $adminUid]);
foreach ([[62, 'Salbutamol inhaler (own supply)', '2 puffs as needed', 'As needed'], [63, 'Folic acid (parent-supplied)', '5 mg daily', '12:30 daily']] as [$ix, $med, $dose, $sch]) insert('med_plans', ['pupil_id' => $allPupils[$ix]['id'], 'medicine' => $med, 'dose' => $dose, 'schedule' => $sch, 'authorised_by' => 'Parent consent form + prescription on file', 'from_date' => '2026-09-08', 'to_date' => '2026-12-18', 'created_by' => $adminUid]);
q('UPDATE pupil_guardians SET consent_medical=0 WHERE pupil_id=? AND is_primary=1', [$allPupils[61]['id']]);
$_SESSION['uid'] = (int) val("SELECT id FROM users WHERE username='teacher'");
$p4pupils = array_values(array_filter($allPupils, fn($p) => $p['class']['code'] === 'B4'));
Welfare::report(['pupil_id' => $p4pupils[3]['id'], 'type' => 'Welfare', 'category' => 'Attendance concern', 'concern' => 'Frequently absent on Mondays and appears tired. Says he helps at the family farm on weekends.', 'occurred_on' => date('Y-m-d', strtotime('-9 days')), 'risk' => 'Medium']);
Welfare::report(['pupil_id' => $p4pupils[5]['id'], 'type' => 'Safeguarding', 'category' => 'Physical harm concern', 'concern' => 'Visible bruising on the forearm; pupil reluctant to explain. Reported to the DSL the same day.', 'occurred_on' => date('Y-m-d', strtotime('-3 days')), 'risk' => 'High']);
$_SESSION['uid'] = (int) val("SELECT id FROM users WHERE username='welfare'");
Welfare::act(1, ['action_text' => 'Met the pupil and called the father. Agreed farm work only on Saturdays; attendance to be monitored for 4 weeks.', 'status' => 'Follow-up', 'guardian_notified' => 1]);
$_SESSION['uid'] = $adminUid;

$books = [['Ananse Stories (Graded Reader 3)', 'Peggy Appiah', 'Reader', 6], ['Primary Mathematics for Ghana B4', 'NaCCA approved', 'Textbook', 25], ['English for JHS 2', 'Sedco', 'Textbook', 30], ['Science for Basic Schools B5', 'Aki-Ola', 'Textbook', 20], ['Things Fall Apart', 'Chinua Achebe', 'Literature', 4], ['The Great Ghanaian Atlas', 'Survey Dept', 'Reference', 2], ['Integrated Science for JHS 3 (BECE)', 'Aki-Ola', 'Textbook', 22], ['Asante Twi Kasa Mmara', 'Bureau of Ghana Languages', 'Language', 8], ['Children of the Soil', 'Ama Ata Aidoo', 'Literature', 5], ['Computing for Primary Schools B6', 'Mastermind', 'Textbook', 15]];
$bookIds = [];
foreach ($books as $k => $b) $bookIds[] = insert('books', ['isbn' => '978-9988-' . mt_rand(10000, 99999) . '-' . mt_rand(0, 9), 'title' => $b[0], 'author' => $b[1], 'category' => $b[2], 'copies' => $b[3], 'shelf' => chr(65 + $k % 5) . '-' . ($k + 1)]);
foreach (array_slice($allPupils, 150, 12) as $k => $p) insert('loans', ['book_id' => $bookIds[$k % 10], 'borrower_type' => 'pupil', 'borrower_id' => $p['id'], 'out_on' => date('Y-m-d', strtotime('-' . (5 + $k * 2) . ' days')), 'due_on' => date('Y-m-d', strtotime('-' . (5 + $k * 2) . ' days +14 days')), 'returned_on' => $k < 4 ? date('Y-m-d', strtotime('-2 days')) : null, 'return_condition' => $k < 4 ? 'Good' : null]);
foreach ([['Exercise books (A4, 80 leaves)', 'Stationery', 'pcs', 200, 1200, 1050], ['Chalk (white, box)', 'Teaching', 'box', 20, 60, 48], ['Rice (50kg bag)', 'Kitchen', 'bags', 4, 30, 27], ['Cooking oil (25L)', 'Kitchen', 'gallons', 2, 8, 7], ['Diapers (size 4)', 'Creche', 'packs', 10, 40, 22], ['Toner — HP 85A', 'Office', 'pcs', 2, 6, 5], ['Football (size 4)', 'Sports', 'pcs', 3, 12, 4], ['Hand sanitiser (5L)', 'Health', 'gallons', 2, 10, 4]] as $it) {
    $iid = insert('stock_items', ['name' => $it[0], 'category' => $it[1], 'unit' => $it[2], 'min_qty' => $it[3], 'location' => 'Main store']);
    insert('stock_moves', ['item_id' => $iid, 'direction' => 'IN', 'qty' => $it[4], 'mdate' => '2026-09-01', 'note' => 'Opening stock', 'by_name' => 'Mr. Kofi Badu']);
    insert('stock_moves', ['item_id' => $iid, 'direction' => 'OUT', 'qty' => $it[5], 'mdate' => date('Y-m-d', strtotime('-4 days')), 'note' => 'Issued to classes / kitchen', 'by_name' => 'Mr. Kofi Badu']);
}
foreach ($classes as $c) if (in_array($c['code'], ['B4', 'B7', 'B8', 'B9'], true)) {
    insert('homework', ['class_id' => $c['id'], 'subject_id' => $subjects['MTH'], 'staff_id' => $c['stage'] === 'JHS' ? $spec['MTH'] : $c['teacher'], 'title' => $c['stage'] === 'JHS' ? 'Simultaneous equations — Exercise 7B, Q1–10' : 'Fractions: add and subtract — workbook p. 42', 'details' => 'Show all working in your exercise book.', 'set_on' => date('Y-m-d', strtotime('-2 days')), 'due_on' => date('Y-m-d', strtotime('+2 days'))]);
    insert('homework', ['class_id' => $c['id'], 'subject_id' => $subjects['ENG'], 'staff_id' => $c['stage'] === 'JHS' ? $spec['ENG'] : $c['teacher'], 'title' => 'Composition: "A day I will never forget" (250 words)', 'set_on' => date('Y-m-d', strtotime('-1 days')), 'due_on' => date('Y-m-d', strtotime('+4 days'))]);
}
insert('staff_leave', ['staff_id' => $classes[5]['teacher'], 'type' => 'Sick leave', 'from_date' => date('Y-m-d', strtotime('+1 day')), 'to_date' => date('Y-m-d', strtotime('+3 days')), 'reason' => 'Medical review at Holy Family Hospital', 'status' => 'Pending']);
Messaging::notifyRole('head', 'Welcome to GH-SCHOOL360. Review pending mark sheets, the safeguarding case and payment verifications.', 'app');
// birthdays today, so the Birthdays page has something to greet
q("UPDATE pupils SET dob=CONCAT(YEAR(dob), DATE_FORMAT(CURDATE(), '-%m-%d')) WHERE id IN (?, ?)", [$allPupils[7]['id'], $allPupils[61]['id']]);
q("UPDATE guardians SET dob=CONCAT(1983, DATE_FORMAT(CURDATE(), '-%m-%d')) WHERE id=?", [$guardianPool[11]]);
q("UPDATE staff SET dob=CONCAT(1979, DATE_FORMAT(CURDATE() + INTERVAL 3 DAY, '-%m-%d')) WHERE id=(SELECT id FROM (SELECT id FROM staff ORDER BY id LIMIT 5, 1) x)");
// house points (the standings are the sum of the ledger) and the clubs with their members
foreach ([[0, 312], [1, 298], [2, 305], [3, 287]] as [$i, $pts]) {
    insert('house_points', ['house_id' => $houses[$i], 'points' => $pts - 40, 'reason' => 'Points carried from last term', 'awarded_at' => date('Y-m-d H:i:s', strtotime('-80 days'))]);
    insert('house_points', ['house_id' => $houses[$i], 'points' => 40, 'reason' => 'Inter-house athletics', 'awarded_at' => date('Y-m-d H:i:s', strtotime('-20 days'))]);
}
$teachers = array_column(rows("SELECT id FROM staff WHERE status<>'Left' AND job_title LIKE '%Teacher%' ORDER BY id"), 'id') ?: array_column(rows('SELECT id FROM staff ORDER BY id'), 'id');
$older = array_column(rows("SELECT p.id FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND l.ord >= 9 ORDER BY p.id"), 'id');
foreach ([['Cultural Troupe (Adowa & Kete)', 'Wed 14:30', 6], ['Debate & Quiz Club', 'Fri 14:30', 11], ['French Club', 'Fri 14:30', 9], ['Girls’ Club', 'Fri 14:30', 9],
          ['ICT & Coding Club', 'Fri 14:30', 8], ['Junior Red Cross', 'Fri 14:30', 8], ['STEM Club', 'Thu 14:30', 8], ['School Choir', 'Fri 14:30', 5]] as $k => [$name, $meets, $n]) {
    $cid = insert('clubs', ['name' => $name, 'patron_id' => $teachers[($k * 3 + 2) % count($teachers)], 'meets' => $meets]);
    $pick = $older; shuffle($pick);
    if ($name === 'Girls’ Club') $pick = array_column(rows("SELECT p.id FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND p.sex='F' AND l.ord >= 9 ORDER BY RAND()"), 'id');
    foreach (array_slice($pick, 0, $n) as $pid) insert('club_members', ['club_id' => $cid, 'pupil_id' => $pid]);
}
// parent absence requests (one pending for the demo parent's child) and two weeks of staff attendance
$parentUid = (int) val("SELECT id FROM users WHERE username='0244000001'");
$kidClass = (int) val('SELECT class_id FROM pupils WHERE id=?', [$demoKid]);
insert('absence_requests', ['pupil_id' => $demoKid, 'class_id' => $kidClass, 'from_date' => date('Y-m-d', strtotime('+2 days')), 'to_date' => date('Y-m-d', strtotime('+2 days')), 'reason' => 'Hospital appointment (eye clinic)', 'requested_by' => $parentUid]);
foreach (array_slice($allPupils, 20, 2) as $k => $p) insert('absence_requests', ['pupil_id' => $p['id'], 'class_id' => val('SELECT class_id FROM pupils WHERE id=?', [$p['id']]), 'from_date' => date('Y-m-d', strtotime('-' . (6 + $k * 3) . ' days')), 'to_date' => date('Y-m-d', strtotime('-' . (5 + $k * 3) . ' days')), 'reason' => $k ? 'Family funeral in Kumasi' : 'Malaria — doctor\'s note given', 'status' => 'Approved', 'requested_by' => $parentUid, 'decided_by' => $adminUid, 'decided_at' => date('Y-m-d H:i:s', strtotime('-' . (7 + $k * 3) . ' days'))]);
$actStaff = array_column(rows("SELECT id FROM staff WHERE status='Active'"), 'id');
for ($i = 14; $i >= 1; $i--) { $d = date('Y-m-d', strtotime("-$i days")); if (!is_school_day($d)) continue;
    foreach ($actStaff as $k => $sid) { $r = ($k * 7 + $i * 3) % 41; insert('staff_attendance', ['sdate' => $d, 'staff_id' => $sid, 'mark' => $r === 0 ? 'A' : ($r < 3 ? 'L' : 'P'), 'recorded_by' => $adminUid, 'recorded_at' => $d . ' 08:10:00']); } }
// documents register: school policies and a few admission documents sighted (no copy kept)
foreach ([['Child Protection & Safeguarding Policy', 'Policy', 'Approved by the Board, Sept 2026', null], ['GES Registration Certificate', 'Compliance', 'Reg. no. GES/BE/TCH/0412', null],
          ['Fire Safety Certificate', 'Compliance', 'Ghana National Fire Service', date('Y-m-d', strtotime('+40 days'))], ['Fee Policy 2026/2027', 'Finance', 'Board minute 14/26', null],
          ['Data Protection Notice', 'Policy', 'Act 843 — registered with the DPC', date('Y-m-d', strtotime('+300 days'))]] as $k => $d)
    insert('documents', ['owner_type' => 'school', 'name' => $d[0], 'category' => $d[1], 'reference' => $d[2], 'expiry' => $d[3], 'uploaded_by' => $adminUid, 'uploaded_at' => date('Y-m-d H:i:s', strtotime('-' . (60 - $k * 9) . ' days'))]);
foreach (array_slice($allPupils, 0, 8) as $k => $p) insert('documents', ['owner_type' => 'pupil', 'owner_id' => $p['id'], 'name' => 'Birth certificate', 'category' => 'Admission', 'reference' => 'Sighted — entry no. ' . mt_rand(100000, 999999), 'uploaded_by' => $adminUid, 'uploaded_at' => date('Y-m-d H:i:s', strtotime('-' . (30 - $k) . ' days'))]);
q('DELETE FROM outbox WHERE id > 0'); // keep the demo outbox focused on what you do next
require __DIR__ . '/seed_notifications.php'; // finance-desk alerts for the records above
audit('seed', 'system', null, null, ['pupils' => count($allPupils)]);
unset($_SESSION['uid']);
echo "Seed complete.\n";
