<?php
/* School clinic, first aid & health records — the specification's Pages.health: page head with
   "＋ Clinic visit", stat cylinders (layout), then Immunisation due | NHIS renewals | Clinic register |
   Immunisation (under 5) | Medication administration | Allergies & conditions | Monthly statistics |
   Clinic supplies. Opening this module is recorded in the access log. */
$edit = can('hlt.edit');
$pc = fn($p, $sub = null) => '<a class="who" href="' . url('app/pupils/' . $p['id'] . '?tab=health') . '">' . pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'] ?? null, 'p' . $p['id']) . '<span><b>' . e($p['first_name'] . ' ' . $p['last_name']) . '</b>' . ($sub ? '<small>' . e($sub) . '</small>' : '') . '</span></a>';
$guard = function (int $pid) { $g = primary_guardian($pid); return $g ? '<span class="vstack"><b>' . e(trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'])) . '</b><small>' . e(phone_fmt($g['phone'])) . (phone_ok((string) $g['phone']) ? '' : ' ⚠') . '</small></span>' : '<span class="badge b-bad">No contact</span>'; };
$ck = fn($n, $on, $l) => '<label class="check"><input type="checkbox" name="' . $n . '" value="1"' . ($on ? ' checked' : '') . '> ' . $l . '</label>';
$bars = function (array $data, bool $h = false) {
    if (!$data) return '<div class="empty">No data</div>';
    $m = max(1, ...array_map(fn($x) => (float) $x['value'], $data)); $pal = ['#006B3F', '#7a1631', '#d4a90a', '#1b4f8a', '#CE1126', '#0a7d46'];
    $o = '<div>'; foreach ($data as $i => $x) $o .= '<div style="display:grid;grid-template-columns:minmax(80px,120px) 1fr minmax(40px,max-content);gap:8px;align-items:center;margin:5px 0;font-size:12.5px"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' . e($x['label']) . '">' . e($x['label']) . '</span><div style="background:var(--neu-bg);border-radius:6px;height:14px;overflow:hidden"><div style="height:100%;width:' . round((float) $x['value'] / $m * 100, 1) . '%;background:' . $pal[$i % 6] . ';border-radius:6px"></div></div><b style="text-align:right">' . (int) $x['value'] . '</b></div>';
    return $o . '</div>';
};
?>
<div class="page-h"><div><h1>School clinic, first aid &amp; health records</h1><p>Restricted. An administrative record — it does not replace qualified clinical judgement or emergency procedures.</p></div>
<div class="row"><?php if ($edit): ?><button type="button" class="btn pri" data-dlg="dlg-visit">＋ Clinic visit</button><?php endif; ?></div></div>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'due'): $late = count(array_filter($list, fn($r) => $r['overdue'])); $stepTxt = implode(', ', array_filter($cfg['steps'])) . ' days before, then ' . sprintf('%02d', $cfg['dueHour']) . ':00 on the day'; ?>
<div class="card">
  <div class="tbar one"><span class="rowttl">💉 Immunisation due</span><span class="selnote"><?= count($list) ?> coming up · <?= $late ?> missed · reminders <?= e($stepTxt) ?></span><span class="sp"></span>
    <?php if ($may): ?><form method="post" class="inline-form" data-confirm="Send the immunisation reminders that are owed now on <?= e(implode(' and ', $cfg['channels'])) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="imm_run"><button class="btn sm pri">📣 Send due reminders</button></form><?php endif; ?>
    <?php if (can('set.edit')): ?><button type="button" class="btn sm" data-dlg="dlg-imm-cfg">⚙ Rules</button><?php endif; ?></div>
  <div class="alert info" style="margin-bottom:10px">Guardians are messaged on <b><?= e(implode(' and ', $cfg['channels'])) ?></b> at <b><?= e(implode(', ', array_filter($cfg['steps']))) ?> days</b> before the appointment and again at <b><?= sprintf('%02d', $cfg['dueHour']) ?>:00 on the due date</b>; the class teacher and the pupil are notified inside the app. Dates follow the GHS EPI schedule from each child’s date of birth.<?= setting('imm_last_sweep') ? ' Last checked ' . e(ago((string) setting('imm_last_sweep'))) . '.' : '' ?></div>
  <div data-tbar-here></div>
  <div class="tablewrap"><table class="t pillhead" data-filters="State:state"><thead><tr><th>Child</th><th>Next dose</th><th>Due</th><th class="n">Countdown</th><th>Guardian</th><th>Reminders sent</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): $p = $r['p']; $pid = (int) $p['id']; $done = array_keys($r['log']); usort($done, fn($a, $b) => $b <=> $a); ?><tr data-href="?tab=due&amp;log=<?= $pid ?>" style="cursor:pointer" data-f-state="<?= $r['overdue'] ? 'Missed' : 'Coming up' ?>">
    <td class="nowrap"><?= $pc($p, $p['class_name'] . ' · ' . age_text($p['dob'])) ?></td><td><b><?= e($r['vaccine']) ?></b><br><small class="dim">EPI <?= $r['months'] ?> month<?= $r['months'] == 1 ? '' : 's' ?></small></td>
    <td class="nowrap"><span class="vstack"><b><?= fdate($r['due']) ?></b><small><?= $r['overdue'] ? 'missed' : ($r['days'] === 0 ? 'today' : ($r['days'] === 1 ? 'tomorrow' : 'in ' . $r['days'] . ' days')) ?></small></span></td>
    <td class="n nowrap"><span class="badge <?= $r['overdue'] ? 'b-bad' : ($r['days'] <= 1 ? 'b-warn' : 'b-info') ?>"><?= $r['overdue'] ? abs($r['days']) . ' days late' : $r['days'] . ' days' ?></span></td>
    <td class="nowrap"><?= $guard($pid) ?></td>
    <td class="nowrap"><?= $done ? '<span class="acts">' . implode('', array_map(fn($s) => '<span class="whenpill on">' . ($s < 0 ? 'missed' : ($s === 0 ? 'on the day' : $s . 'd')) . '</span>', $done)) . '</span>' : '<span class="whenpill off">none yet</span>' ?></td>
    <td class="nowrap"><?php if ($may): ?><span class="acts"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="imm_remind"><input type="hidden" name="pupil" value="<?= $pid ?>"><button class="btn sm">Remind</button></form><?php if ($edit): ?><button type="button" class="btn sm pri" data-dlg="dlg-ig-<?= $pid ?>">Given</button><?php endif; ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="7" class="empty">No under-five has a dose falling due in the next <?= max($cfg['steps']) ?> days.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php
if ($edit) foreach ($list as $r) { $pid = (int) $r['p']['id'];
    echo edit_dialog('dlg-ig-' . $pid, 'Record dose — ' . $r['p']['first_name'] . ' ' . $r['p']['last_name'], '<p class="sub">' . e($r['vaccine']) . ' · due ' . fdate($r['due']) . '</p><input type="hidden" name="do" value="imm_given"><input type="hidden" name="pupil" value="' . $pid . '"><input type="hidden" name="vaccine" value="' . e($r['vaccine']) . '">'
        . '<div class="field"><label class="req" for="igD' . $pid . '">Date given</label><input id="igD' . $pid . '" type="date" name="date" required max="' . today() . '" value="' . today() . '"></div><div class="field"><label class="req" for="igB' . $pid . '">Given at / by</label><input id="igB' . $pid . '" name="by" required value="CWC / RCH clinic"></div>',
        url('app/health?tab=due'), 'Save', 'slim'); }
if (can('set.edit')) echo edit_dialog('dlg-imm-cfg', 'Immunisation reminder rules', '<input type="hidden" name="do" value="imm_cfg">' . $ck('enabled', $cfg['enabled'], 'Send reminders automatically')
    . '<div class="field"><label class="req" for="icS">Days before the appointment</label><input id="icS" name="steps" required value="' . e(implode(', ', array_filter($cfg['steps']))) . '"><small>Comma separated, for example 14, 7, 3, 1</small></div>'
    . '<div class="grid g2"><div class="field"><label class="req" for="icH">Hour of the morning note on the day</label><input id="icH" type="number" name="hour" min="0" max="23" required value="' . $cfg['dueHour'] . '"></div><div class="field"><label class="req" for="icG">Keep chasing a missed dose for (days)</label><input id="icG" type="number" name="grace" min="0" max="180" required value="' . $cfg['graceDays'] . '"></div></div>'
    . $ck('sms', in_array('SMS', $cfg['channels'], true), 'Send by SMS') . $ck('wa', in_array('WhatsApp', $cfg['channels'], true), 'Send by WhatsApp') . $ck('tell_teacher', $cfg['tellTeacher'], 'Notify the class teacher') . $ck('tell_pupil', $cfg['tellPupil'], 'Notify the pupil in their portal'),
    url('app/health?tab=due'), 'Save', 'slim');
if (isset($ilog)) { $p = $ilog['p']; $r = $ilog['r'];
    $roll = ''; foreach ($ilog['sent'] as $x) $roll .= '<div class="actrow ' . ($x['step'] < 0 ? 'k-bad' : 'k-do') . '"><span class="actt">' . ($x['step'] < 0 ? 'missed' : ($x['step'] == 0 ? 'on the day' : (int) $x['step'] . ' days')) . '</span><span class="actdot"></span><span class="acttx">' . e($x['channels']) . '<small>' . e(fdt($x['sent_at'])) . ' · ' . e((string) $x['result']) . '</small></span></div>';
    $given = ''; foreach ($ilog['had'] as $x) $given .= '<div class="actrow k-do"><span class="actt">' . fdate($x['given_on'], 'd M') . '</span><span class="actdot"></span><span class="acttx">' . e($x['vaccine']) . '<small>' . fdate($x['given_on']) . ' · ' . e((string) ($x['source'] ?? '')) . '</small></span></div>';
    echo '<div class="dlg" id="dlg-imm-log" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-imm-log-t"><div class="box clubbox"><div class="mh"><b id="dlg-imm-log-t">Immunisation — ' . e($p['first_name'] . ' ' . $p['last_name']) . '</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><div class="clubw"><div class="actkv">'
        . '<span>Age</span><b>' . e(age_text($p['dob'])) . ' · born ' . fdate($p['dob']) . '</b><span>Next dose</span><b>' . ($r ? e($r['vaccine']) : 'Schedule complete') . '</b>'
        . '<span>Due</span><b>' . ($r ? fdate($r['due']) . ' · ' . ($r['overdue'] ? abs($r['days']) . ' days late' : $r['days'] . ' days away') : '—') . '</b><span>Doses recorded</span><b>' . count($ilog['had']) . ' of ' . count(Imm::EPI) . '</b></div>'
        . '<div class="onsep">Reminders for this appointment</div>' . ($roll ? '<div class="hroll">' . $roll . '</div>' : '<div class="empty">No reminder has gone out for this appointment yet.</div>')
        . '<div class="onsep">Doses already given</div><div class="hroll">' . ($given ?: '<div class="empty">No dose recorded yet.</div>') . '</div></div></div><div class="mf"><button type="button" class="btn pri" data-dlg-close>Close</button></div></div></div>';
} ?>

<?php elseif ($tab === 'nhis'): $gone = count(array_filter($list, fn($r) => $r['expired'])); $owed = count(array_filter($list, fn($r) => !Nhis::fresh($r))); ?>
<div class="card">
  <div class="tbar one"><span class="rowttl">🪪 NHIS renewals</span><span class="selnote"><?= count($list) ?> due · <?= $gone ?> expired · reminders every <?= $cfg['repeatDays'] ?> days from <?= $cfg['leadDays'] ?> days out</span><span class="sp"></span>
    <?php if ($may && $list): ?><form method="post" class="inline-form" data-confirm="Send NHIS reminders on <?= e(implode(' and ', $cfg['channels'])) ?> to <?= $owed ?: count($list) ?> guardian(s)?<?= $owed ? '' : ' All of them were reminded within the last ' . $cfg['repeatDays'] . ' days, so this is an extra round.' ?>"><?= csrf_field() ?><input type="hidden" name="do" value="nhis_run"><input type="hidden" name="force" value="<?= $owed ? '0' : '1' ?>"><button class="btn sm pri">📣 Send reminders now</button></form><?php endif; ?>
    <?php if (can('set.edit')): ?><button type="button" class="btn sm" data-dlg="dlg-nhis-cfg">⚙ Rules</button><?php endif; ?></div>
  <div class="alert info" style="margin-bottom:10px">Guardians are messaged on <b><?= e(implode(' and ', $cfg['channels'])) ?></b>, the class teacher and the pupil are notified inside the app. The first notice goes out <?= $cfg['leadDays'] ?> days before the card expires and repeats weekly until it is renewed.<?= setting('nhis_last_sweep') ? ' Last run ' . fdate((string) setting('nhis_last_sweep')) . '.' : '' ?></div>
  <div data-tbar-here></div>
  <div class="tablewrap"><table class="t pillhead" data-filters="State:state"><thead><tr><th>Pupil</th><th>Card no.</th><th>Expires</th><th class="n">Days</th><th>Guardian</th><th>Reminders</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): $p = $r['p']; $pid = (int) $p['id']; ?><tr data-href="?tab=nhis&amp;log=<?= $pid ?>" style="cursor:pointer" data-f-state="<?= $r['expired'] ? 'Expired' : 'Expiring soon' ?>">
    <td class="nowrap"><?= $pc($p, $p['class_name']) ?></td><td class="nowrap"><?= e($p['nhis_no'] ?: '—') ?></td>
    <td class="nowrap"><span class="vstack"><b><?= fdate($p['nhis_expiry']) ?></b><small><?= $r['expired'] ? 'expired' : 'valid' ?></small></span></td>
    <td class="n nowrap"><span class="badge <?= $r['expired'] ? 'b-bad' : ($r['days'] <= 14 ? 'b-warn' : 'b-info') ?>"><?= $r['expired'] ? abs($r['days']) . ' overdue' : $r['days'] . ' left' ?></span></td>
    <td class="nowrap"><?= $guard($pid) ?></td>
    <td class="nowrap"><?= $r['sent'] ? '<span class="vstack"><b>' . $r['sent'] . ' sent</b><small>' . e(ago($r['last'])) . '</small></span>' : '<span class="whenpill off">none yet</span>' ?></td>
    <td class="nowrap"><?php if ($may): ?><span class="acts"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="nhis_remind"><input type="hidden" name="pupil" value="<?= $pid ?>"><button class="btn sm">Remind</button></form><?php if ($edit): ?><button type="button" class="btn sm pri" data-dlg="dlg-nr-<?= $pid ?>">Renewed</button><?php endif; ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="7" class="empty">No NHIS card expires within the next <?= $cfg['leadDays'] ?> days. Nothing to chase.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php
if ($edit) foreach ($list as $r) { $p = $r['p']; $pid = (int) $p['id'];
    echo edit_dialog('dlg-nr-' . $pid, 'NHIS renewed — ' . $p['first_name'] . ' ' . $p['last_name'], '<input type="hidden" name="do" value="nhis_renew"><input type="hidden" name="pupil" value="' . $pid . '">'
        . '<div class="field"><label class="req" for="nrN' . $pid . '">NHIS card number</label><input id="nrN' . $pid . '" name="nhis_no" required maxlength="20" value="' . e((string) $p['nhis_no']) . '"></div>'
        . '<div class="field"><label class="req" for="nrX' . $pid . '">New expiry date</label><input id="nrX' . $pid . '" type="date" name="nhis_expiry" required min="' . date('Y-m-d', strtotime('+1 day')) . '" value="' . date('Y-m-d', strtotime('+365 days')) . '"></div>',
        url('app/health?tab=nhis'), 'Save', 'slim'); }
if (can('set.edit')) echo edit_dialog('dlg-nhis-cfg', 'NHIS reminder rules', '<input type="hidden" name="do" value="nhis_cfg">' . $ck('enabled', $cfg['enabled'], 'Send reminders automatically')
    . '<div class="grid g2"><div class="field"><label class="req" for="ncL">First notice (days before expiry)</label><input id="ncL" type="number" name="lead" min="7" max="180" required value="' . $cfg['leadDays'] . '"></div><div class="field"><label class="req" for="ncR">Repeat every (days)</label><input id="ncR" type="number" name="repeat" min="1" max="30" required value="' . $cfg['repeatDays'] . '"></div></div>'
    . $ck('sms', in_array('SMS', $cfg['channels'], true), 'Send by SMS') . $ck('wa', in_array('WhatsApp', $cfg['channels'], true), 'Send by WhatsApp') . $ck('tell_teacher', $cfg['tellTeacher'], 'Notify the class teacher') . $ck('tell_pupil', $cfg['tellPupil'], 'Notify the pupil in their portal'),
    url('app/health?tab=nhis'), 'Save', 'slim');
if (isset($log)) { $p = $log['p'];
    $roll = ''; foreach ($log['rows'] as $x) $roll .= '<div class="actrow k-do"><span class="actt">' . e(ago($x['sent_at'])) . '</span><span class="actdot"></span><span class="acttx">' . e($x['channels'] . ' · ' . $x['why']) . '<small>' . e(fdt($x['sent_at'])) . ' · ' . ((int) $x['days'] < 0 ? abs((int) $x['days']) . ' days overdue' : (int) $x['days'] . ' days before expiry') . ' · ' . e((string) $x['result']) . '</small></span></div>';
    echo '<div class="dlg" id="dlg-nhis-log" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-nhis-log-t"><div class="box clubbox"><div class="mh"><b id="dlg-nhis-log-t">NHIS — ' . e($p['first_name'] . ' ' . $p['last_name']) . '</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><div class="clubw"><div class="actkv">'
        . '<span>Card</span><b>' . e($p['nhis_no'] ?: '—') . '</b><span>Expires</span><b>' . fdate($p['nhis_expiry']) . '</b><span>Sent</span><b>' . count($log['rows']) . ' reminder' . (count($log['rows']) === 1 ? '' : 's') . '</b></div>'
        . ($roll ? '<div class="hroll">' . $roll . '</div>' : '<div class="empty">No reminder has been sent for this card yet.</div>') . '</div></div><div class="mf"><button type="button" class="btn pri" data-dlg-close>Close</button></div></div></div>';
} ?>

<?php elseif ($tab === 'visits'): ?>
<div class="card"><div class="tbar one"><span class="rowttl">🩺 Clinic register</span><span class="selnote"><?= count($list) ?> visits recorded</span></div><div data-tbar-here></div>
  <div class="tablewrap"><table class="t pillhead"><thead><tr><th>Date</th><th>Pupil</th><th>Complaint</th><th>Treatment / action</th><th>Referral</th><th>Parent informed</th></tr></thead><tbody>
  <?php foreach ($list as $v): ?><tr><td class="nowrap"><span class="vstack"><b><?= fdate($v['vdate']) ?></b><small><?= fdate($v['vdate'], 'H:i') ?></small></span></td><td class="nowrap"><?= $pc(['id' => $v['pupil_id']] + $v, $v['class_name']) ?></td><td><?= e($v['complaint']) ?></td><td><?= e($v['action_taken']) ?><?= $v['medicine'] ? '<br><small>' . e($v['medicine']) . '</small>' : '' ?></td>
    <td class="nowrap"><?= $v['outcome'] === 'Referred to hospital' || $v['outcome'] === 'Sent home' ? '<span class="badge b-warn">' . e($v['outcome']) . '</span>' : '—' ?></td>
    <td class="nowrap"><?= $v['guardian_notified'] ? '<span class="whenpill on">✔ Yes</span>' : '<span class="badge b-bad">No</span>' ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="empty">No clinic visits in this period.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php elseif ($tab === 'imm'): $epi = Imm::EPI; ?>
<div class="alert info">Schedule shown follows the Ghana Health Service Expanded Programme on Immunization (EPI) as configured for this school — confirm against the child’s Child Health Record Book (weighing card) and current GHS guidance.</div>
<div class="card"><div class="tw"><table class="tt"><tr><th style="text-align:left">Child</th><th>Age</th><?php foreach ($epi as [$v, $m]): ?><th title="<?= e($v) ?>" style="font-size:10px;max-width:70px;white-space:normal"><?= e(explode(' / ', $v)[0]) ?><br><small><?= $m < 1 ? 'birth' : $m . 'm' ?></small></th><?php endforeach; ?><th>Overdue</th></tr>
  <?php foreach ($kids as $p): $pid = (int) $p['id']; $mo = Imm::ageMonths($p['dob']); $od = 0; $cells = ''; foreach ($epi as $i => [$v, $m]) { $got = isset($had[$pid][$v]); $due = $m <= $mo; if (!$got && $due) $od++;
      $cells .= '<td' . (!$got && $due && $edit ? ' data-dlg="dlg-ir-' . $pid . '-' . $i . '" style="cursor:pointer;background:var(--bad-bg)"' : '') . '>' . ($got ? '✔' : ($due ? '✖' : '·')) . '</td>'; } ?>
  <tr><td style="text-align:left"><?= e($p['first_name'] . ' ' . $p['last_name']) ?><br><small><?= e((string) $p['class_name']) ?></small></td><td><?= $mo ?>m</td><?= $cells ?><td><?= $od ? '<b style="color:var(--bad)">' . $od . '</b>' : '0' ?></td></tr>
  <?php endforeach; ?></table></div>
  <p><small>✔ recorded · ✖ due but not recorded (click to record) · · not yet due</small></p></div>
<?php if ($edit) foreach ($kids as $p) { $pid = (int) $p['id']; $mo = Imm::ageMonths($p['dob']); foreach ($epi as $i => [$v, $m]) { if (isset($had[$pid][$v]) || $m > $mo) continue;
    echo edit_dialog('dlg-ir-' . $pid . '-' . $i, 'Record vaccine — ' . $p['first_name'] . ' ' . $p['last_name'], '<p><b>' . e($v) . '</b></p><input type="hidden" name="do" value="imm_record"><input type="hidden" name="pupil" value="' . $pid . '"><input type="hidden" name="vaccine" value="' . e($v) . '">'
        . '<div class="field"><label class="req" for="irD' . $pid . $i . '">Date given</label><input id="irD' . $pid . $i . '" type="date" name="date" required min="' . e($p['dob']) . '" max="' . today() . '"></div><div class="field"><label class="req" for="irB' . $pid . $i . '">Source</label><input id="irB' . $pid . $i . '" name="by" required value="Child Health Record Book (sighted)"></div>',
        url('app/health?tab=imm'), 'Save', 'slim'); } } ?>

<?php elseif ($tab === 'meds'): ?>
<div class="card"><?php if ($edit): ?><button type="button" class="btn pri sm" data-dlg="dlg-med" style="margin-bottom:10px">＋ Medication plan</button><?php endif; ?>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Pupil</th><th>Medicine</th><th>Dose</th><th>Schedule</th><th>Authorisation</th><th>Period</th><th>Last given</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $m): $on = today() >= $m['from_date'] && today() <= $m['to_date']; ?><tr><td class="nowrap"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></td><td><?= e($m['medicine']) ?></td><td><?= e($m['dose']) ?></td><td><?= e($m['schedule']) ?></td><td><?= e($m['authorised_by']) ?></td><td class="nowrap"><?= fdate($m['from_date']) ?> – <?= fdate($m['to_date']) ?></td><td class="nowrap"><?= $m['last'] ? e(fdt($m['last'])) : '—' ?></td>
    <td class="nowrap"><?php if ($edit && $on): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="med_dose"><input type="hidden" name="plan" value="<?= (int) $m['id'] ?>"><button class="btn sm pri">Record dose</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No medication plans.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php if ($edit) echo edit_dialog('dlg-med', 'Medication administration plan', '<input type="hidden" name="do" value="med_plan">'
    . '<div class="field"><label class="req" for="mdP">Pupil</label><select id="mdP" name="pupil_id" required><option value="">— choose —</option>' . implode('', array_map(fn($p) => '<option value="' . (int) $p['id'] . '">' . e($p['last_name'] . ', ' . $p['first_name'] . ' — ' . $p['class_name']) . '</option>', $pupils)) . '</select></div>'
    . '<div class="grid g2"><div class="field"><label class="req" for="mdM">Medicine (parent-supplied)</label><input id="mdM" name="medicine" required></div><div class="field"><label class="req" for="mdD">Dose</label><input id="mdD" name="dose" required></div>'
    . '<div class="field"><label class="req" for="mdS">When</label><input id="mdS" name="schedule" required></div><div class="field"><label class="req" for="mdA">Written authorisation</label><input id="mdA" name="authorised_by" required placeholder="Parent consent form + prescription"></div>'
    . '<div class="field"><label class="req" for="mdF">From</label><input id="mdF" type="date" name="from_date" required value="' . today() . '"></div><div class="field"><label class="req" for="mdT">To</label><input id="mdT" type="date" name="to_date" required value="' . today() . '"></div></div>',
    url('app/health?tab=meds'), 'Save'); ?>

<?php elseif ($tab === 'alerts'): ?>
<div class="card"><div class="tablewrap"><table class="t"><thead><tr><th>Pupil</th><th>Allergies</th><th>Conditions</th><th>Blood group</th><th></th></tr></thead><tbody>
<?php foreach ($list as $h): ?><tr><td class="nowrap"><?= $pc($h, $h['class_name']) ?></td><td><?= e((string) $h['allergies']) ?></td><td><?= e((string) $h['conditions']) ?></td><td><?= e((string) $h['blood_group']) ?></td><td><a class="btn sm" href="<?= url('app/pupils/' . $h['id'] . '?tab=health') ?>">Open</a></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="5" class="empty">No allergies or conditions on file.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php elseif ($tab === 'stats'): ?>
<div class="grid g2"><div class="card"><h3>Visits per month</h3><?= $months ? '<div class="chart">' . svg_bars(array_map(fn($x) => substr($x['m'], 2), $months), [['name' => 'Visits', 'data' => array_map(fn($x) => (int) $x['n'], $months), 'color' => '#006B3F']], ['title' => 'Visits per month']) . '</div>' : '<div class="empty">No data</div>' ?></div>
<div class="card"><h3>Common complaints</h3><?= $bars(array_map(fn($x) => ['label' => $x['complaint'], 'value' => $x['n']], $complaints)) ?></div></div>

<?php else: ?>
<div class="card"><div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Item</th><th>Category</th><th class="n">In stock</th><th class="n">Min</th><th>Location</th><th>Status</th></tr></thead><tbody>
<?php foreach ($supplies as $i): ?><tr><td><b><?= e($i['name']) ?></b></td><td><?= e($i['category']) ?></td><td class="n"><?= (int) $i['qty'] ?> <?= e($i['unit']) ?></td><td class="n"><?= (int) $i['min_qty'] ?></td><td><?= e((string) $i['location']) ?></td><td><?= (int) $i['qty'] <= 0 ? '<span class="badge b-bad">Out of stock</span>' : ((int) $i['qty'] <= (int) $i['min_qty'] ? '<span class="badge b-warn">Reorder</span>' : '<span class="badge b-ok">OK</span>') ?></td></tr><?php endforeach; ?>
<?php if (!$supplies): ?><tr><td colspan="6" class="empty">No clinic supplies in the store register.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php endif; ?>

<?php if ($edit) {
    $po = ''; foreach ($pupils as $p) $po .= '<option value="' . (int) $p['id'] . '"' . ($p['allergies'] || $p['conditions'] ? ' data-alert="' . e(trim(($p['allergies'] ? 'Allergy: ' . $p['allergies'] : '') . ($p['allergies'] && $p['conditions'] ? ' · ' : '') . (string) $p['conditions'])) . '"' : '') . '>' . e($p['last_name'] . ', ' . $p['first_name'] . ' — ' . $p['class_name']) . '</option>';
    $so = '<option value="">— none —</option>'; foreach ($supplies as $i) if ((int) $i['qty'] > 0) $so .= '<option value="' . (int) $i['id'] . '">' . e($i['name'] . ' (' . (int) $i['qty'] . ' ' . $i['unit'] . ')') . '</option>';
    echo edit_dialog('dlg-visit', 'Record clinic visit', '<div class="alert bad" data-visit-alert hidden></div><input type="hidden" name="do" value="visit">'
        . '<div class="field"><label class="req" for="vP">Pupil</label><select id="vP" name="pupil_id" required data-alert-target="[data-visit-alert]"><option value="">— choose —</option>' . $po . '</select></div>'
        . '<div class="field"><label class="req" for="vC">Injury / illness</label><input id="vC" name="complaint" required maxlength="200"></div>'
        . '<div class="field"><label class="req" for="vA">First aid / action taken</label><textarea id="vA" name="action_taken" required rows="3"></textarea></div>'
        . '<div class="grid g2"><div class="field"><label for="vM">Medicine given</label><input id="vM" name="medicine" maxlength="120"></div><div class="field"><label for="vI">Clinic supply used</label><select id="vI" name="item_id">' . $so . '</select></div>'
        . '<div class="field"><label for="vO">Outcome</label><select id="vO" name="outcome">' . opt(['Returned to class', 'Resting', 'Sent home', 'Referred to hospital'], 'Returned to class') . '</select></div></div>'
        . $ck('notify', true, 'Notify the parent by SMS (no clinical details)'),
        url('app/health?tab=visits'), 'Save');
} ?>
