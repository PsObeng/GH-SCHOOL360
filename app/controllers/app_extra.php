<?php
/** Staff webapp: Birthdays (Community) and Documents (Operations), as in the specification. */

function bday_presets(): array
{
    $t = today(); $add = fn(int $n) => date('Y-m-d', strtotime("$t $n days"));
    $ahead = Birthdays::cfg()['ahead'];
    $term = current_term();
    $m0 = date('Y-m-01'); $pm = date('Y-m-01', strtotime("$m0 -1 month"));
    return [
        'today' => ['Today', $t, $t], 'next7' => ['Next 7 days', $t, $add(7)], 'ahead' => ['Next ' . $ahead . ' days', $t, $add($ahead)],
        'next30' => ['Next 30 days', $t, $add(30)], 'thism' => ['This month', $m0, date('Y-m-t')], 'lastm' => ['Last month', $pm, date('Y-m-t', strtotime($pm))],
        'last7' => ['Last 7 days', $add(-7), $t], 'last30' => ['Last 30 days', $add(-30), $t],
        'term' => ['This term', $term['start_date'] ?? $t, $term['end_date'] ?? $t], 'year' => ['This year', date('Y-01-01'), date('Y-12-31')],
    ];
}

function page_birthdays(?int $id): void
{
    need('com.view');
    if (is_post()) {
        $do = (string) input('do');
        if ($do === 'run') {
            need('com.send');
            $n = Birthdays::run();
            flash($n ? 'ok' : 'info', $n ? $n . ' birthday greeting(s) sent.' : 'Everyone with a birthday today has already been greeted.');
        } elseif ($do === 'one') {
            need('com.send');
            $r = null;
            foreach (Birthdays::today() as $x) if ($x['kind'] === input('kind') && $x['id'] === input_int('pid')) $r = $x;
            if ($r && Birthdays::wish($r, 'sent by hand')) { audit('send', 'birthdays', $r['id'], null, ['kind' => $r['kind']]); flash('ok', 'Greeting sent to ' . $r['name'] . '.'); }
            else flash('error', 'No greeting sent — already greeted this year, or no valid phone number on record.');
        } elseif ($do === 'rules') {
            need('set.edit');
            $ch = array_values(array_intersect((array) input('channels', []), ['SMS', 'WhatsApp']));
            $v = ['bday_enabled' => input('enabled') ? '1' : '0', 'bday_hour' => (string) max(0, min(23, input_int('hour'))), 'bday_ahead' => (string) max(1, min(90, input_int('ahead'))),
                  'bday_pupils' => input('pupils') ? '1' : '0', 'bday_guardians' => input('guardians') ? '1' : '0', 'bday_staff' => input('staff') ? '1' : '0',
                  'bday_channels' => implode(',', $ch ?: ['SMS']), 'bday_tell_teacher' => input('tell_teacher') ? '1' : '0', 'bday_tell_head' => input('tell_head') ? '1' : '0'];
            foreach ($v as $k => $x) set_setting($k, $x);
            audit('update', 'settings', 'bday', null, $v);
            flash('ok', 'Birthday rules saved.');
        }
        back('app/birthdays');
    }
    Birthdays::autoRun();
    $presets = bday_presets();
    $q = (string) input('q', 'ahead');
    if ($q !== 'custom' && !isset($presets[$q])) $q = 'ahead';
    [$from, $to] = $q === 'custom' ? [(string) input('from', today()), (string) input('to', today())] : [$presets[$q][1], $presets[$q][2]];
    $valid = preg_match('/^\d{4}-\d\d-\d\d$/', $from) && preg_match('/^\d{4}-\d\d-\d\d$/', $to) && $from <= $to && substr($to, 0, 4) - substr($from, 0, 4) <= 5;
    $rows = $valid ? Birthdays::range($from, $to) : [];
    $all = $rows;
    $g = (string) input('g', ''); $gs = (string) input('gs', '');
    if ($g !== '') $rows = array_values(array_filter($rows, fn($r) => $r['kind'] === $g));
    if ($gs !== '') $rows = array_values(array_filter($rows, fn($r) => $r['greeted'] === ($gs === 'yes')));
    $hist = [];
    if ($rows) foreach (rows('SELECT * FROM bday_wishes ORDER BY sent_at DESC') as $w) $hist[$w['kind'] . $w['person_id']][] = $w;
    render('app/birthdays', ['title' => 'Birthdays', 'presets' => $presets, 'q' => $q, 'from' => $from, 'to' => $to, 'valid' => $valid, 'rows' => $rows, 'all' => $all,
        'today' => Birthdays::today(), 'pending' => Birthdays::pending(), 'missing' => Birthdays::missing(), 'cfg' => Birthdays::cfg(), 'g' => $g, 'gs' => $gs, 'hist' => $hist,
        'onRoll' => (int) val("SELECT COUNT(*) FROM pupils p WHERE p.status='Active' AND " . scope_sql('p.class_id')), 'activeStaff' => (int) val("SELECT COUNT(*) FROM staff WHERE status='Active'")], 'app');
}

/* ---------------- Documents ---------------- */

const DOC_CATEGORIES = ['Admission', 'Medical & consent', 'Transfer', 'Policy', 'Compliance', 'Staff', 'Finance', 'Other'];
const DOC_MIME = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

/** Save a document record (and optional file) for the school, a pupil or a staff member; returns the new version number. */
function doc_save(string $ownerType, ?int $ownerId): int
{
    $name = trim((string) input('name'));
    $cat = (string) input('category');
    if ($name === '' || !in_array($cat, DOC_CATEGORIES, true)) throw new RuntimeException('Give the document a name and a category.');
    $exp = (string) input('expiry', '');
    if ($exp !== '' && !preg_match('/^\d{4}-\d\d-\d\d$/', $exp)) throw new RuntimeException('The expiry date is not valid.');
    $file = [];
    $f = $_FILES['file'] ?? null;
    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('The file did not upload — please try again.');
        if ($f['size'] > 700 * 1024) throw new RuntimeException('The file is larger than 700 KB.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(DOC_MIME[$mime])) throw new RuntimeException('Only PDF, JPG or PNG files are accepted.');
        $dir = ROOT . '/storage/uploads/docs';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $stored = bin2hex(random_bytes(12)) . '.' . DOC_MIME[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) throw new RuntimeException('The file could not be stored.');
        $file = ['file_name' => mb_substr(basename((string) $f['name']), 0, 160), 'file_path' => 'docs/' . $stored, 'file_mime' => $mime, 'file_size' => (int) $f['size']];
    }
    $ver = 1 + (int) val('SELECT COUNT(*) FROM documents WHERE owner_type=? AND owner_id <=> ? AND LOWER(name)=LOWER(?)', [$ownerType, $ownerId, $name]);
    $id = insert('documents', ['owner_type' => $ownerType, 'owner_id' => $ownerId, 'name' => $name, 'category' => $cat, 'reference' => trim((string) input('reference')) ?: null,
        'expiry' => $exp ?: null, 'version' => $ver, 'uploaded_by' => current_user()['id']] + $file);
    audit('create', 'documents', $id, null, ['name' => $name, 'owner' => $ownerType . ':' . $ownerId, 'version' => $ver, 'file' => $file ? 'yes' : 'no']);
    return $ver;
}

/** Documents visible to the user, optionally for one owner. Teachers see pupil documents for their classes only. */
function doc_rows(?string $ownerType = null, ?int $ownerId = null, string $cat = '', string $q = ''): array
{
    $w = ['(d.owner_type<>\'pupil\' OR ' . scope_sql('p.class_id') . ')']; $a = [];
    if ($ownerType !== null) { $w[] = 'd.owner_type=? AND d.owner_id <=> ?'; $a[] = $ownerType; $a[] = $ownerId; }
    if ($cat !== '') { $w[] = 'd.category=?'; $a[] = $cat; }
    if ($ownerType === null) $w[] = rng_sql('d.uploaded_at');   // the documents page follows the date window; profile tabs show all
    if ($q !== '') { $w[] = '(d.name LIKE ? OR d.reference LIKE ? OR CONCAT(p.first_name, " ", p.last_name) LIKE ? OR CONCAT(s.first_name, " ", s.last_name) LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%", "%$q%"); }
    return rows('SELECT d.*, p.first_name p_first, p.last_name p_last, p.sex p_sex, s.title s_title, s.first_name s_first, s.last_name s_last, s.sex s_sex, u.name by_name
        FROM documents d LEFT JOIN pupils p ON d.owner_type=\'pupil\' AND p.id=d.owner_id LEFT JOIN staff s ON d.owner_type=\'staff\' AND s.id=d.owner_id LEFT JOIN users u ON u.id=d.uploaded_by
        WHERE ' . implode(' AND ', $w) . ' ORDER BY d.uploaded_at DESC, d.id DESC', $a);
}

function page_documents(?int $id): void
{
    need('doc.view');
    if ($id && input('dl') !== null) {
        $d = row('SELECT d.*, p.class_id FROM documents d LEFT JOIN pupils p ON d.owner_type=\'pupil\' AND p.id=d.owner_id WHERE d.id=?', [$id]);
        if (!$d || !$d['file_path']) not_found();
        if ($d['owner_type'] === 'pupil' && ($s = class_scope()) !== null && !in_array((int) $d['class_id'], $s, true)) not_found();
        $path = ROOT . '/storage/uploads/' . $d['file_path'];
        if (!is_file($path)) not_found();
        audit('download', 'documents', $id, null, ['name' => $d['name']]);
        header('Content-Type: ' . $d['file_mime']);
        header('Content-Disposition: inline; filename="' . preg_replace('/[^\w. -]/', '_', $d['file_name'] ?: 'document') . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
    if (is_post()) {
        need('doc.edit');
        $ot = in_array(input('owner_type'), ['pupil', 'staff'], true) ? (string) input('owner_type') : 'school';
        $oid = $ot === 'school' ? null : (input_int($ot . '_id_pick') ?: input_int('owner_id'));
        if ($ot === 'pupil' && !val('SELECT 1 FROM pupils WHERE id=?', [$oid])) { flash('error', 'Choose the pupil the document belongs to.'); back('app/documents'); }
        if ($ot === 'staff' && !val('SELECT 1 FROM staff WHERE id=?', [$oid])) { flash('error', 'Choose the staff member the document belongs to.'); back('app/documents'); }
        try { $v = doc_save($ot, $oid); flash('ok', 'Document saved' . ($v > 1 ? ' as version ' . $v : '') . '.'); }
        catch (RuntimeException $e) { flash('error', $e->getMessage()); }
        back('app/documents');
    }
    $cat = (string) input('category', ''); $q = trim((string) input('q', ''));
    render('app/documents', ['title' => 'Documents', 'docs' => doc_rows(null, null, in_array($cat, DOC_CATEGORIES, true) ? $cat : '', $q), 'cat' => $cat, 'q' => $q], 'app');
}

/** The documents table (shared by the Documents page and the pupil / staff record). */
function doc_table(array $docs, bool $showOwner = true): string
{
    ob_start(); ?>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Document</th><th>Category</th><?php if ($showOwner): ?><th>Belongs to</th><?php endif; ?><th>Reference / note</th><th>Expiry</th><th>Added</th><th>File</th></tr></thead><tbody>
<?php foreach ($docs as $d): $soon = $d['expiry'] && $d['expiry'] <= date('Y-m-d', strtotime('+60 days')); ?>
<tr><td><b><?= e($d['name']) ?></b> <small class="muted">v<?= (int) $d['version'] ?></small></td><td class="small"><?= e($d['category']) ?></td>
<?php if ($showOwner): ?><td><?php if ($d['owner_type'] === 'pupil' && $d['p_first']): ?><a class="who" href="<?= url('app/pupils/' . $d['owner_id']) ?>"><span class="avatar <?= $d['p_sex'] === 'F' ? 'f' : '' ?>"><?= e(initials($d['p_first'] . ' ' . $d['p_last'])) ?></span><span><b><?= e($d['p_first'] . ' ' . $d['p_last']) ?></b><small>Pupil</small></span></a>
<?php elseif ($d['owner_type'] === 'staff' && $d['s_first']): ?><a class="who" href="<?= url('app/staff/' . $d['owner_id']) ?>"><span class="avatar <?= $d['s_sex'] === 'F' ? 'f' : '' ?>"><?= e(initials($d['s_first'] . ' ' . $d['s_last'])) ?></span><span><b><?= e(trim($d['s_title'] . ' ' . $d['s_first'] . ' ' . $d['s_last'])) ?></b><small>Staff</small></span></a>
<?php else: ?><span class="whenpill role">School</span><?php endif; ?></td><?php endif; ?>
<td class="small"><?= e($d['reference'] ?? '') ?></td>
<td class="nowrap"><?= $d['expiry'] ? ($d['expiry'] < today() ? '<span class="whenpill soon">expired ' . fdate($d['expiry'], 'j M Y') . '</span>' : ($soon ? '<span class="whenpill month">' . fdate($d['expiry'], 'j M Y') . '</span>' : fdate($d['expiry']))) : '<span class="muted">—</span>' ?></td>
<td class="small nowrap"><?= fdate($d['uploaded_at']) ?><br><span class="muted"><?= e($d['by_name'] ?? '') ?></span></td>
<td class="nowrap"><?= $d['file_path'] ? '<a class="btn sm" href="' . url('app/documents/' . $d['id'] . '?dl=1') . '" target="_blank" rel="noopener">⬇ ' . strtoupper(DOC_MIME[$d['file_mime']] ?? 'file') . ' · ' . max(1, (int) round($d['file_size'] / 1024)) . ' KB</a>' : '<span class="small muted">sighted, no copy kept</span>' ?></td></tr>
<?php endforeach; ?>
<?php if (!$docs): ?><tr><td colspan="<?= $showOwner ? 7 : 6 ?>" class="empty">No documents recorded.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php return ob_get_clean();
}

/** The "Add document" dialog body; owner fields are fixed when adding from a record. */
function doc_dialog(string $ownerType = '', ?int $ownerId = null, array $data = []): string
{
    ob_start(); ?>
<?php if ($ownerType === ''): ?>
<div class="grid g2"><div class="field"><label class="req" for="dOt">Belongs to</label><select id="dOt" name="owner_type"><?= opt(['school' => 'The school', 'pupil' => 'A pupil', 'staff' => 'A staff member'], 'school') ?></select></div>
<div class="field"><label for="dSt">Staff member <span class="hint">if staff</span></label><select id="dSt" name="staff_id_pick"><?= opt($data['staff'] ?? [], '', 'id', 'name', '—') ?></select></div></div>
<div class="field"><label for="dp">Pupil <span class="hint">if a pupil</span></label><?= pupil_select('pupil_id_pick', '', 'dp', false) ?></div>
<?php else: ?><input type="hidden" name="owner_type" value="<?= e($ownerType) ?>"><input type="hidden" name="owner_id" value="<?= (int) $ownerId ?>"><?php endif; ?>
<div class="grid g2">
  <div class="field"><label class="req" for="dN">Document name</label><input id="dN" name="name" required maxlength="120" placeholder="e.g. Birth certificate"></div>
  <div class="field"><label class="req" for="dC">Category</label><select id="dC" name="category" required><?= opt(DOC_CATEGORIES, $ownerType === 'staff' ? 'Staff' : ($ownerType === 'pupil' ? 'Admission' : 'Policy')) ?></select></div>
  <div class="field"><label for="dR">Reference / note</label><input id="dR" name="reference" maxlength="160" placeholder="e.g. certificate number sighted"></div>
  <div class="field"><label for="dE">Expiry date <span class="hint">if any</span></label><input id="dE" type="date" name="expiry"></div>
</div>
<div class="field"><label for="dF">File <span class="hint">PDF, JPG or PNG · max 700 KB</span></label><input id="dF" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
<p class="small muted" style="margin:0">Optional — you can record that a document was sighted without storing a copy (data minimisation). Downloads are logged in the audit trail. A document with the same name becomes a new version.</p>
<?php return ob_get_clean();
}

/* ---------------- ID card registers (the specification's Pages.pupilcards / Pages.staffcards) ---------------- */

/** Status words used on the register: Not printed → Printed → Issued. */
function card_status(array $x): string { return $x['card_issued_at'] ? 'Issued' : ($x['card_printed_at'] ? 'Printed' : 'Not printed'); }

function card_register(string $kind): void
{
    $pupil = $kind === 'pupil';
    need($pupil ? 'pup.all' : 'staff.view');
    $table = $pupil ? 'pupils' : 'staff';
    if (is_post()) {
        $ids = array_values(array_filter(array_map('intval', (array) input('ids', []))));
        $do = (string) input('do');
        if (!$ids) { flash('error', 'Tick the rows first.'); back(); }
        if ($do === 'print') redirect(($pupil ? 'print/idcards' : 'print/staffcards') . '?ids=' . implode(',', $ids));
        need($pupil ? 'pup.edit' : 'staff.edit');
        $in = implode(',', $ids);
        if ($do === 'issue') q("UPDATE $table SET card_issued_at=NOW(), card_printed_at=COALESCE(card_printed_at, NOW()) WHERE id IN ($in)");
        elseif ($do === 'unissue') q("UPDATE $table SET card_issued_at=NULL WHERE id IN ($in)");
        audit($do, $table . '_cards', null, null, ['ids' => $ids]);
        flash('ok', count($ids) . ' card(s) marked ' . ($do === 'issue' ? 'issued' : 'not issued') . '.');
        back();
    }
    $tab = input('tab') === 'cards' ? 'cards' : 'list';
    $cls = input_int('class'); $st = (string) input('card', ''); $q = trim((string) input('q', ''));
    if ($pupil) {
        $all = rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, p.sex, p.class_id, p.card_printed_at, p.card_issued_at, c.name class_name, hp.blood_group, hp.allergies, hp.conditions
            FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id LEFT JOIN health_profiles hp ON hp.pupil_id=p.id
            WHERE p.status='Active' AND " . scope_sql('p.class_id') . ' ORDER BY l.ord, c.stream, p.last_name, p.first_name');
        $classes = rows('SELECT c.id, c.name FROM classes c JOIN levels l ON l.id=c.level_id WHERE c.active=1 AND ' . scope_sql('c.id') . ' ORDER BY l.ord, c.stream');
    } else {
        $all = rows("SELECT s.id, s.staff_no, s.title, s.first_name, s.last_name, s.sex, s.job_title, s.dept, s.ntc_licence, s.licence_expiry, s.card_printed_at, s.card_issued_at FROM staff s WHERE s.status<>'Left' ORDER BY s.last_name, s.first_name");
        $classes = [];
    }
    $rows = array_values(array_filter($all, fn($x) => (!$cls || !$pupil || (int) $x['class_id'] === $cls) && ($st === '' || card_status($x) === $st)
        && ($q === '' || stripos($x['first_name'] . ' ' . $x['last_name'] . ' ' . ($pupil ? $x['pupil_no'] : $x['staff_no']), $q) !== false)));
    $cards = [];
    if ($tab === 'cards') {
        // the card gallery draws real cards, so it shows one class (pupils) or up to 60 people at a time
        if ($pupil && !$cls && $classes) $cls = (int) $classes[0]['id'];
        $ids = array_column(array_slice(array_values(array_filter($rows, fn($x) => !$pupil || (int) $x['class_id'] === $cls)), 0, 60), 'id');
        if ($ids && $pupil) {
            $cards = rows('SELECT p.*, c.name class_name, h.name house, hp.blood_group, hp.allergies, hp.conditions, r.name route FROM pupils p JOIN classes c ON c.id=p.class_id LEFT JOIN houses h ON h.id=p.house_id LEFT JOIN health_profiles hp ON hp.pupil_id=p.id LEFT JOIN routes r ON r.id=p.route_id WHERE p.id IN (' . implode(',', $ids) . ') ORDER BY p.last_name, p.first_name');
            foreach ($cards as &$x) $x['guardians'] = rows('SELECT g.title, g.first_name, g.last_name, g.phone, pg.relation, pg.is_primary FROM pupil_guardians pg JOIN guardians g ON g.id=pg.guardian_id WHERE pg.pupil_id=? AND pg.restricted=0 ORDER BY pg.is_primary DESC, pg.emergency DESC LIMIT 2', [$x['id']]);
            unset($x);
        } elseif ($ids) {
            $cards = rows("SELECT s.*, (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM classes c WHERE c.teacher_id=s.id AND c.active=1) classes FROM staff s WHERE s.id IN (" . implode(',', $ids) . ') ORDER BY s.last_name');
        }
    }
    render('app/cards', ['title' => $pupil ? 'ID Cards' : 'Staff ID Cards', 'kind' => $kind, 'all' => $all, 'rows' => $rows, 'tab' => $tab, 'cls' => $cls, 'st' => $st, 'q' => $q,
        'classes' => $classes, 'cards' => $cards, 'year' => val('SELECT name FROM academic_years WHERE id=?', [current_year_id()])], 'app');
}

function page_idcards(?int $id): void { card_register('pupil'); }
function page_staffcards(?int $id): void { card_register('staff'); }
