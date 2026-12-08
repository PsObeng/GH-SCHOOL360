<?php
/**
 * Role-based access control, deny by default. Roles and permissions follow the GH-SCHOOL360
 * specification; they are code-defined so they can be reviewed in version control.
 * Row-level scope: teachers only see the classes they teach; parents only their linked children.
 */
const RO_PERMS = ['dash.view', 'adm.view', 'pup.view', 'pup.all', 'grd.view', 'aca.view', 'tt.view', 'att.view', 'ass.view', 'rc.view', 'pro.view', 'fin.view', 'com.view', 'staff.view', 'lib.view', 'trn.view', 'inv.view', 'evt.view', 'doc.view', 'rep.view'];

const ROLES = [
    'super'      => ['Super Administrator', 'Platform configuration, users and security'],
    'prop'       => ['Proprietor / Owner', 'Strategic overview and financial monitoring'],
    'head'       => ['Headteacher', 'Leads the school: approvals, results, safeguarding'],
    'coord'      => ['Deputy Head / Academic Coordinator', 'Timetables, lesson monitoring and moderation'],
    'admin'      => ['School Administrator', 'Admissions, pupil records and class allocation'],
    'teacher'    => ['Class Teacher', 'Class management, attendance, assessment and parent engagement'],
    'subject'    => ['Subject Teacher', 'Subject lessons and assessment'],
    'bursar'     => ['Bursar / Finance Officer', 'Fees, receipts and daily collections'],
    'accountant' => ['Accountant', 'Financial controls, adjustments and reconciliation'],
    'nurse'      => ['School Nurse', 'Clinic, first aid and authorised health records'],
    'welfare'    => ['Welfare Officer / Safeguarding Lead', 'Pupil support, incidents and referrals'],
    'librarian'  => ['Librarian', 'Catalogue, lending and returns'],
    'transport'  => ['Transport Officer', 'Routes, vehicles and allocation'],
    'auditor'    => ['Auditor (read-only)', 'Read-only access to authorised records'],
    'parent'     => ['Parent / Guardian', 'Linked children only'],
    'pupil'      => ['Pupil (JHS)', 'Own learning information'],
];

function role_perms(string $role): array
{
    static $m = null;
    $m ??= [
        'super'      => ['*'],
        'prop'       => array_merge(RO_PERMS, ['dash.finance', 'rep.export', 'aud.view', 'set.view', 'web.edit']),
        'head'       => array_merge(RO_PERMS, ['dash.finance', 'adm.edit', 'adm.decide', 'adm.enrol', 'pup.edit', 'grd.edit', 'exit.manage', 'aca.config', 'tt.edit', 'les.edit', 'att.correct', 'att.staff', 'ass.review', 'ass.approve', 'ass.amend', 'pro.recommend', 'pro.decide', 'fin.approve', 'com.send', 'com.approve', 'hlt.view', 'wel.view', 'wel.edit', 'saf.manage', 'staff.edit', 'evt.edit', 'rep.export', 'set.view', 'set.edit', 'aud.view', 'web.edit', 'doc.edit']),
        'coord'      => ['dash.view', 'pup.view', 'pup.all', 'grd.view', 'aca.view', 'aca.config', 'tt.view', 'tt.edit', 'les.edit', 'att.view', 'att.correct', 'ass.view', 'ass.review', 'rc.view', 'pro.view', 'pro.recommend', 'staff.view', 'rep.view', 'rep.export', 'evt.view', 'evt.edit', 'com.view', 'com.send', 'lib.view', 'doc.view'],
        'admin'      => ['dash.view', 'adm.view', 'adm.edit', 'adm.enrol', 'pup.view', 'pup.all', 'pup.edit', 'grd.view', 'grd.edit', 'exit.manage', 'aca.view', 'tt.view', 'att.view', 'rc.view', 'com.view', 'com.send', 'staff.view', 'rep.view', 'rep.export', 'evt.view', 'evt.edit', 'trn.view', 'set.view', 'web.edit', 'doc.view', 'doc.edit'],
        'teacher'    => ['dash.view', 'pup.view', 'grd.view', 'att.view', 'att.take', 'ass.view', 'ass.enter', 'rc.view', 'pro.view', 'pro.recommend', 'tt.view', 'les.edit', 'aca.view', 'com.view', 'com.send', 'evt.view', 'lib.view', 'doc.view'],
        'subject'    => ['dash.view', 'pup.view', 'att.view', 'att.take', 'ass.view', 'ass.enter', 'rc.view', 'tt.view', 'les.edit', 'aca.view', 'com.view', 'evt.view', 'lib.view'],
        'bursar'     => ['dash.view', 'dash.finance', 'fin.view', 'fin.collect', 'fin.invoice', 'fin.expense', 'pup.view', 'pup.all', 'grd.view', 'rep.view', 'rep.export', 'com.view', 'com.send', 'inv.view', 'inv.edit', 'trn.view'],
        'accountant' => ['dash.view', 'dash.finance', 'fin.view', 'fin.approve', 'fin.reverse', 'fin.invoice', 'fin.expense', 'rep.view', 'rep.export', 'pup.view', 'pup.all', 'grd.view', 'aud.view', 'inv.view'],
        'nurse'      => ['dash.view', 'hlt.view', 'hlt.edit', 'pup.view', 'pup.all', 'grd.view', 'com.view', 'inv.view'],
        'welfare'    => ['dash.view', 'wel.view', 'wel.edit', 'saf.manage', 'hlt.view', 'pup.view', 'pup.all', 'grd.view', 'com.view', 'att.view'],
        'librarian'  => ['dash.view', 'lib.view', 'lib.edit', 'pup.view', 'pup.all', 'staff.view'],
        'transport'  => ['dash.view', 'trn.view', 'trn.edit', 'pup.view', 'pup.all', 'grd.view'],
        'auditor'    => array_merge(RO_PERMS, ['dash.finance', 'aud.view', 'set.view', 'rep.export']),
        'parent'     => ['portal.parent'],
        'pupil'      => ['portal.pupil'],
    ];
    return $m[$role] ?? [];
}

function role_name(string $r): string { return ROLES[$r][0] ?? $r; }
function is_staff_role(string $r): bool { return !in_array($r, ['parent', 'pupil'], true); }

function can(string $perm, ?array $u = null): bool
{
    $u = $u ?? current_user();
    if (!$u) return false;
    $p = role_perms($u['role']);
    return (in_array('*', $p, true) && !str_starts_with($perm, 'portal.')) || in_array($perm, $p, true);
}
function can_any(array $perms): bool { foreach ($perms as $p) if (can($p)) return true; return false; }

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false && ($cache['id'] ?? null) === ($_SESSION['uid'] ?? null)) return $cache;
    if (empty($_SESSION['uid'])) return $cache = null;
    $u = row('SELECT id, username, name, role, staff_id, guardian_id, pupil_id, email, active, must_change FROM users WHERE id=?', [$_SESSION['uid']]);
    if (!$u || !$u['active']) { unset($_SESSION['uid']); return $cache = null; }
    return $cache = $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url('app'); redirect('login'); }
    if ($u['must_change'] && !str_contains($_SERVER['REQUEST_URI'] ?? '', '/account/password')) { flash('info', 'Please set a new password before continuing.'); redirect('account/password'); }
    return $u;
}

function require_staff(): array
{
    $u = require_login();
    if (!is_staff_role($u['role'])) redirect('portal');
    return $u;
}

function need(string $perm): array
{
    $u = require_login();
    if (!can($perm, $u)) {
        audit('access-denied', 'permission', $perm);
        http_response_code(403);
        render('app/denied', ['title' => 'Access denied', 'perm' => $perm], is_staff_role($u['role']) ? 'app' : 'portal');
        exit;
    }
    return $u;
}

/** Throw inside services when a permission is missing (caught and shown as a message). */
function must(string $perm): void { if (!can($perm)) throw new DomainError('You do not have permission for this action (' . $perm . ').'); }

/** Class IDs the user may see; null means all classes. */
function class_scope(?array $u = null): ?array
{
    $u = $u ?? current_user();
    if (!$u) return [];
    if (can('pup.all', $u)) return null;
    if (!$u['staff_id']) return [];
    $ids = array_column(rows('SELECT id FROM classes WHERE teacher_id=?', [$u['staff_id']]), 'id');
    $ids = array_merge($ids, array_column(rows('SELECT DISTINCT class_id FROM timetable WHERE teacher_id=?', [$u['staff_id']]), 'class_id'));
    return array_values(array_unique(array_map('intval', $ids)));
}
function can_see_class(int $classId): bool { $s = class_scope(); return $s === null || in_array($classId, $s, true); }
function scope_sql(string $col): string
{
    $s = class_scope();
    if ($s === null) return '1=1';
    return $s ? $col . ' IN (' . implode(',', $s) . ')' : '1=0';
}
/** Subject sheets a teacher may enter: subject teacher via timetable, or class teacher for untimetabled subjects. */
function can_enter_subject(int $classId, int $subjectId): bool
{
    $u = current_user();
    if (can('ass.review') || can('pup.all')) return true;
    if (!$u['staff_id']) return false;
    if (val('SELECT 1 FROM timetable WHERE class_id=? AND subject_id=? AND teacher_id=? LIMIT 1', [$classId, $subjectId, $u['staff_id']])) return true;
    $isCt = val('SELECT 1 FROM classes WHERE id=? AND teacher_id=?', [$classId, $u['staff_id']]);
    $timetabled = val('SELECT 1 FROM timetable WHERE class_id=? AND subject_id=? AND teacher_id IS NOT NULL LIMIT 1', [$classId, $subjectId]);
    return $isCt && !$timetabled;
}
/** Pupils a parent/pupil user may see. */
function portal_pupils(array $u): array
{
    if ($u['role'] === 'parent') return rows("SELECT p.*, c.name AS class_name, l.stage FROM pupils p JOIN pupil_guardians pg ON pg.pupil_id=p.id AND pg.restricted=0 LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN levels l ON l.id=c.level_id WHERE pg.guardian_id=? ORDER BY p.dob DESC", [$u['guardian_id']]);
    if ($u['role'] === 'pupil') return rows("SELECT p.*, c.name AS class_name, l.stage FROM pupils p LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN levels l ON l.id=c.level_id WHERE p.id=?", [$u['pupil_id']]);
    return [];
}
function can_see_pupil(int $pupilId): bool
{
    $u = current_user();
    if (!$u) return false;
    if (!is_staff_role($u['role'])) return in_array($pupilId, array_map('intval', array_column(portal_pupils($u), 'id')), true);
    if (!can('pup.view')) return false;
    $cid = (int) val('SELECT class_id FROM pupils WHERE id=?', [$pupilId]);
    return can_see_class($cid);
}
