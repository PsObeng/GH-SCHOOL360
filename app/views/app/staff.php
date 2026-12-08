<?php
/* Staff directory & HR — the specification's Pages.staff: a page head with "＋ Add staff", the stat
   cylinders (inserted by the layout), then three tabs — Directory (Department / Status filters and an
   "🪪 ID cards" tool in the table bar), Licence renewals (NTC reminders: send now, remind one, record a
   renewal, the rules) and Leave requests. */
$name = fn($s) => trim($s['title'] . ' ' . $s['first_name'] . ' ' . $s['last_name']);
$cell = fn($s, $sub) => '<a class="who" href="' . url('app/staff/' . $s['id']) . '">' . pav($s['first_name'] . ' ' . $s['last_name'], $s['sex'], 's' . $s['id']) . '<span><b>' . e($name($s)) . '</b>' . ($sub !== '' ? '<small>' . e((string) $sub) . '</small>' : '') . '</span></a>';
$schoolDays = function (string $a, string $b): int { $n = 0; for ($d = $a, $i = 0; $d <= $b && $i < 400; $d = date('Y-m-d', strtotime("$d +1 day")), $i++) if (is_school_day($d)) $n++; return $n; };
$mayLic = can_any(['staff.edit', 'com.send']);
?>
<div class="page-h"><div><h1>Staff directory &amp; HR</h1><p>Profiles, assignments, NTC licences, leave, appraisal and onboarding</p></div>
<div class="row"><?php if (can('staff.edit')): ?><a class="btn pri" href="?new=1">＋ Add staff</a><?php endif; ?></div></div>
<nav class="tabs"><?php foreach (['dir' => 'Directory', 'lic' => 'Licence renewals' . ($licDue ? ' (' . $licDue . ')' : ''), 'leave' => 'Leave requests'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'dir'): ?>
<div class="card flush">
  <?php if (can('staff.view')): ?><template class="tbx"><button type="button" class="btn sm" data-sel-href="<?= url('print/staffcards') ?>" title="ID cards for the ticked staff, or every active member of staff">🪪 ID cards</button></template><?php endif; ?>
  <div class="tablewrap"><table class="t" data-filters="Department,Status"><thead><tr><th>Staff</th><th>Staff no.</th><th>Role</th><th>Department</th><th>Phone</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr data-id="<?= (int) $s['id'] ?>"><td class="nowrap"><?= $cell($s, '') ?></td><td class="nowrap"><?= e($s['staff_no']) ?></td><td class="nowrap"><?= e($s['job_title']) ?></td><td class="nowrap"><?= e($s['dept'] ?? '—') ?></td><td class="nowrap"><?= e(phone_fmt($s['phone'])) ?></td><td><?= pill($s['on_leave'] && $s['status'] === 'Active' ? 'On Leave' : $s['status']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="6" class="empty">No staff on file.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php elseif ($tab === 'lic'): $gone = count(array_filter($list, fn($r) => $r['expired'])); ?>
<div class="card">
  <div class="tbar one"><span class="rowttl">🎓 NTC licence renewals</span>
    <span class="selnote"><?= count($list) ?> due · <?= $gone ?> expired · reminders every <?= $cfg['repeatDays'] ?> days from <?= $cfg['leadDays'] ?> days out</span>
    <span class="sp"></span>
    <?php if ($mayLic): ?><form method="post" class="inline-form" data-confirm="Send NTC licence reminders on <?= e(implode(' and ', $cfg['channels'])) ?> to the staff due now?"><?= csrf_field() ?><input type="hidden" name="do" value="lic_run"><button class="btn sm pri">📣 Send reminders now</button></form><?php endif; ?>
    <?php if (can('set.edit')): ?><button type="button" class="btn sm" data-dlg="dlg-lic-cfg">⚙ Rules</button><?php endif; ?></div>
  <div class="alert info" style="margin-bottom:10px">The licence holder is messaged on <b><?= e(implode(' and ', $cfg['channels'])) ?></b>; the head and the school administrator are notified inside the app. The first notice goes out <?= $cfg['leadDays'] ?> days before expiry and repeats every <?= $cfg['repeatDays'] ?> days until a new expiry date is recorded.<?= setting('lic_last_run') ? ' Last run ' . fdate(setting('lic_last_run'), 'd M Y') . '.' : '' ?></div>
  <div data-tbar-here></div>
  <div class="tablewrap"><table class="t pillhead" data-filters="State:state"><thead><tr><th>Staff</th><th>Staff no.</th><th>Role</th><th>Licence</th><th>Expires</th><th>Days</th><th>Mobile</th><th>Reminders</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): $s = $r['s']; ?><tr data-id="<?= (int) $s['id'] ?>" data-f-state="<?= $r['expired'] ? 'Expired' : 'Expiring soon' ?>">
  <td class="nowrap"><?= $cell($s, '') ?></td><td class="nowrap"><?= e($s['staff_no']) ?></td><td class="nowrap"><?= e($s['job_title']) ?></td><td class="nowrap"><?= e($s['ntc_licence'] ?: '—') ?></td>
  <td class="nowrap"><span class="vstack"><b><?= fdate($s['licence_expiry'], 'd M Y') ?></b><small><?= $r['expired'] ? 'expired' : 'valid' ?></small></span></td>
  <td class="n nowrap"><span class="badge <?= $r['expired'] ? 'b-bad' : ($r['days'] <= 14 ? 'b-warn' : 'b-info') ?>"><?= $r['expired'] ? abs($r['days']) . ' overdue' : $r['days'] . ' left' ?></span></td>
  <td class="nowrap"><?= e(phone_fmt($s['phone'])) ?><?= phone_ok($s['phone']) ? '' : ' <span class="badge b-bad">bad number</span>' ?></td>
  <td class="nowrap"><a href="?tab=lic&amp;log=<?= (int) $s['id'] ?>" title="Reminder history"><?= $r['sent'] ? '<span class="vstack"><b>' . $r['sent'] . ' sent</b><small>' . e(ago($r['last'])) . '</small></span>' : '<span class="whenpill off">none yet</span>' ?></a></td>
  <td class="nowrap"><?php if ($mayLic): ?><span class="acts"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="lic_remind"><input type="hidden" name="staff" value="<?= (int) $s['id'] ?>"><button class="btn sm">Remind</button></form><button type="button" class="btn sm pri" data-dlg="dlg-renew-<?= (int) $s['id'] ?>">Renewed</button></span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="9" class="empty">No NTC licence expires within the next <?= $cfg['leadDays'] ?> days.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php
if ($mayLic) foreach ($list as $r) { $s = $r['s'];
    echo edit_dialog('dlg-renew-' . $s['id'], 'NTC licence renewed — ' . $name($s),
        '<input type="hidden" name="do" value="lic_renew"><input type="hidden" name="staff" value="' . (int) $s['id'] . '">'
        . '<div class="field"><label class="req" for="rn' . $s['id'] . '">Licence number</label><input id="rn' . $s['id'] . '" name="ntc_licence" required value="' . e($s['ntc_licence']) . '"></div>'
        . '<div class="field"><label class="req" for="rx' . $s['id'] . '">New expiry date</label><input id="rx' . $s['id'] . '" type="date" name="licence_expiry" required min="' . date('Y-m-d', strtotime('+1 day')) . '" value="' . date('Y-m-d', strtotime('+1095 days')) . '"></div>',
        url('app/staff?tab=lic'), 'Save', 'slim');
}
if (can('set.edit')) {
    $ck = fn($n, $on, $l) => '<label class="check"><input type="checkbox" name="' . $n . '" value="1"' . ($on ? ' checked' : '') . '> ' . $l . '</label>';
    echo edit_dialog('dlg-lic-cfg', 'NTC licence reminder rules',
        '<input type="hidden" name="do" value="lic_cfg">' . $ck('enabled', $cfg['enabled'], 'Send reminders automatically')
        . '<div class="grid g2"><div class="field"><label class="req" for="lcL">First notice (days before expiry)</label><input id="lcL" type="number" name="lead" min="7" max="365" required value="' . $cfg['leadDays'] . '"></div>'
        . '<div class="field"><label class="req" for="lcR">Repeat every (days)</label><input id="lcR" type="number" name="repeat" min="1" max="30" required value="' . $cfg['repeatDays'] . '"></div></div>'
        . $ck('sms', in_array('SMS', $cfg['channels'], true), 'Send by SMS') . $ck('wa', in_array('WhatsApp', $cfg['channels'], true), 'Send by WhatsApp')
        . $ck('tell_head', $cfg['tellHead'], 'Notify the headteacher') . $ck('tell_admin', $cfg['tellHR'], 'Notify the school administrator'),
        url('app/staff?tab=lic'), 'Save', 'slim');
}
if (isset($log)) { $s = $log['s']; $dl = $log['days'];
    $roll = '';
    foreach ($log['rows'] as $x) $roll .= '<div class="actrow k-do"><span class="actt">' . e(ago($x['sent_at'])) . '</span><span class="actdot"></span><span class="acttx">' . e($x['channels'] . ' · ' . $x['why']) . '<small>' . e(fdt($x['sent_at'])) . ' · ' . ($x['days'] < 0 ? abs($x['days']) . ' days overdue' : $x['days'] . ' days before expiry') . ' · ' . e((string) $x['result']) . '</small></span></div>';
    echo '<div class="dlg" id="dlg-lic-log" hidden data-open data-strip="log" role="dialog" aria-modal="true" aria-labelledby="dlg-lic-log-t"><div class="box clubbox"><div class="mh"><b id="dlg-lic-log-t">NTC licence — ' . e($name($s)) . '</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div>'
        . '<div class="mb"><div class="clubw"><div class="actkv"><span>Licence</span><b>' . e($s['ntc_licence'] ?: '—') . '</b><span>Expires</span><b>' . ($s['licence_expiry'] ? fdate($s['licence_expiry'], 'd M Y') . ' · ' . ($dl < 0 ? abs($dl) . ' days overdue' : $dl . ' days left') : '—') . '</b>'
        . '<span>Mobile</span><b>' . e(phone_fmt($s['phone'])) . '</b><span>Sent</span><b>' . count($log['rows']) . ' reminder' . (count($log['rows']) === 1 ? '' : 's') . '</b></div>'
        . ($roll ? '<div class="hroll">' . $roll . '</div>' : '<div class="empty">No reminder has been sent to this member of staff yet.</div>') . '</div></div>'
        . '<div class="mf"><button type="button" class="btn pri" data-dlg-close>Close</button></div></div></div>';
}
?>

<?php else: $mine = !can('staff.edit'); $me = (int) (current_user()['staff_id'] ?? 0); ?>
<div class="card flush">
  <?php if ($me): ?><div style="padding:14px 16px 0"><button type="button" class="btn pri sm" data-dlg="dlg-leave">＋ Request leave</button></div><?php endif; ?>
  <div class="tablewrap"><table class="t"><thead><tr><th>Staff</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $l): ?><tr><td class="nowrap"><?= $cell(['id' => $l['staff_id']] + $l, $l['staff_no'] . ' · ' . $l['job_title']) ?></td><td class="nowrap"><?= e($l['type']) ?></td><td class="nowrap"><?= fdate($l['from_date'], 'd M Y') ?></td><td class="nowrap"><?= fdate($l['to_date'], 'd M Y') ?></td>
  <td class="n"><?= $schoolDays($l['from_date'], $l['to_date']) ?></td><td class="nowrap"><?= e((string) $l['reason']) ?></td><td class="nowrap"><?= pill($l['status']) ?></td>
  <td class="nowrap"><?php if ($l['status'] === 'Pending' && !$mine && (int) $l['staff_id'] !== $me): ?><span class="acts"><?php foreach (['1' => ['Approve', 'btn sm pri'], '0' => ['Decline', 'btn sm']] as $v => [$lab, $cls]): ?><form method="post" action="<?= url('app/staff/' . $l['id'] . '?tab=leave') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="decide_leave"><input type="hidden" name="ok" value="<?= $v ?>"><button class="<?= $cls ?>"><?= $lab ?></button></form><?php endforeach; ?></span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="empty">No leave requests.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if ($me) echo edit_dialog('dlg-leave', 'Leave request',
    '<input type="hidden" name="do" value="leave">'
    . '<div class="field"><label class="req" for="lvT">Type</label><select id="lvT" name="type" required>' . opt(['Annual leave', 'Sick leave', 'Casual leave', 'Maternity leave', 'Paternity leave', 'Study leave', 'Bereavement'], 'Annual leave') . '</select></div>'
    . '<div class="grid g2"><div class="field"><label class="req" for="lvF">From</label><input id="lvF" type="date" name="from_date" required></div><div class="field"><label class="req" for="lvTo">To</label><input id="lvTo" type="date" name="to_date" required></div></div>'
    . '<div class="field"><label class="req" for="lvR">Reason</label><input id="lvR" name="reason" required></div>',
    url('app/staff?tab=leave'), 'Submit request', 'slim'); ?>
<?php endif; ?>
