<?php
/* Birthdays — the specification's Pages.birthdays: a window picker, eight figures, the rules note and the list. */
$may = can('com.send');
$kind = fn(string $k) => count(array_filter($all, fn($r) => $r['kind'] === $k));
$past = array_values(array_filter($all, fn($r) => $r['days'] < 0));
$oneDay = $from === $to;
$label = $oneDay ? fdate($from) : fdate($from) . ' → ' . fdate($to);
$qs = fn(array $x) => '?' . http_build_query(array_merge(['q' => $q, 'from' => $from, 'to' => $to], $x));
$when = function (array $r): string {
    $d = $r['days'];
    if ($d === 0) return '<span class="whenpill soon">today</span>';
    if ($d === 1) return '<span class="whenpill near">tomorrow</span>';
    if ($d === -1) return '<span class="whenpill past">yesterday</span>';
    return $d > 0 ? '<span class="whenpill ' . ($d <= 7 ? 'near' : 'month') . '">in ' . $d . ' days</span>' : '<span class="whenpill past">' . -$d . ' days ago</span>';
};
$link = fn(array $r) => $r['kind'] === 'Pupil' ? url('app/pupils/' . $r['id']) : ($r['kind'] === 'Staff' ? url('app/staff/' . $r['id']) : url('app/guardians/' . $r['id']));
?>
<div class="phead"><h1>Birthday wishes</h1><p class="sub">Pupils, parents and staff greeted by SMS and WhatsApp on the day — once per person per year</p></div>
<?= kpi_row([
    [$today ? 'gold' : 'muted', 'Birthdays today', count($today), $today ? count($pending) . ' still to greet' : 'none today', $qs(['q' => 'today', 'g' => '', 'gs' => ''])],
    [$pending ? 'red' : 'green', 'Waiting to go out', count($pending), $pending ? 'send now, or at ' . sprintf('%02d', $cfg['hour']) . ':00' : 'all clear', $qs(['q' => 'today', 'gs' => 'no'])],
    ['info', $oneDay ? 'On this day' : 'In this range', count($all), $label, null],
    ['muted', 'Already passed', count($past), $past ? count(array_filter($past, fn($r) => $r['greeted'])) . ' were greeted' : 'none in the past', null],
    ['wine', 'Pupils', $kind('Pupil'), 'of ' . $onRoll . ' on roll', $qs(['g' => 'Pupil'])],
    ['gold', 'Parents', $kind('Guardian'), 'parents and guardians', $qs(['g' => 'Guardian'])],
    ['green', 'Staff', $kind('Staff'), 'of ' . $activeStaff . ' active', $qs(['g' => 'Staff'])],
    [$missing ? 'red' : 'green', 'No date of birth', count($missing), $missing ? 'cannot be greeted' : 'every record has one', '#nodob'],
]) ?>
<div class="card">
  <form class="row fsrow" method="get" style="margin-bottom:10px">
    <div class="fld"><label for="bdQ">Show</label><select class="inp" id="bdQ" name="q" data-autosubmit><?php foreach ($presets as $k => $p): ?><option value="<?= $k ?>"<?= $k === $q ? ' selected' : '' ?>><?= e($p[0]) ?></option><?php endforeach; ?><option value="custom"<?= $q === 'custom' ? ' selected' : '' ?>>Custom range…</option></select></div>
    <div class="fld"><label for="bdF">From</label><input type="date" class="inp" id="bdF" name="from" value="<?= e($from) ?>" data-custom="bdQ"></div>
    <div class="fld"><label for="bdTo">To</label><input type="date" class="inp" id="bdTo" name="to" value="<?= e($to) ?>" data-custom="bdQ"></div>
    <div class="fld"><label for="bdG">Group</label><select class="inp" id="bdG" name="g" data-autosubmit><?= opt(['Pupil' => 'Pupils', 'Guardian' => 'Parents', 'Staff' => 'Staff'], $g, 'id', 'name', 'Everyone') ?></select></div>
    <div class="fld"><label for="bdS">Greeting</label><select class="inp" id="bdS" name="gs" data-autosubmit><?= opt(['yes' => 'Sent', 'no' => 'Not sent'], $gs, 'id', 'name', 'Any') ?></select></div>
    <noscript><button class="btn sm">Show</button></noscript>
    <span class="sp"></span><span class="selnote">Showing <?= e($label) ?></span>
  </form>
  <?php if (!$valid): ?><div class="alert alert-error">Choose a “from” date on or before the “to” date (at most five years apart).</div><?php endif; ?>
  <div class="alert alert-info" style="margin-bottom:10px">Greetings go out automatically at <b><?= sprintf('%02d', $cfg['hour']) ?>:00</b> by <?= e(implode(' + ', $cfg['channels'])) ?><?= $cfg['enabled'] ? '' : ' <b>(automatic sending is switched off)</b>' ?> — once per person per year. A pupil’s greeting is sent to their guardians, so young children are covered. Wording lives in <a href="<?= url('app/communication?tab=templates') ?>">Templates</a>. Pick any window above to look back at past birthdays and check what was sent.</div>
  <div class="row" style="align-items:center;margin-bottom:8px">
    <b class="rowttl">🎂 <?= count($rows) ?> birthday<?= count($rows) === 1 ? '' : 's' ?></b><span class="sp" style="flex:1"></span>
    <?php if ($may): ?><form method="post" data-confirm="Send <?= count($pending) ?> birthday greeting(s) now by <?= e(implode(' and ', $cfg['channels'])) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="run"><button class="btn sm pri"<?= $pending ? '' : ' disabled' ?>>🎉 Send today’s greetings<?= $pending ? ' (' . count($pending) . ')' : '' ?></button></form><?php endif; ?>
    <?php if (can('set.edit')): ?><button type="button" class="btn sm" data-dlg="dlg-rules">⚙ Rules</button><?php endif; ?>
  </div>
  <div class="tablewrap"><table class="t"><thead><tr><th>Who</th><th>Group</th><th>Class / role</th><th>Birthday</th><th>When</th><th class="num">Age</th><th>Greeting</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $h = $hist[$r['kind'] . $r['id']] ?? []; $did = 'dlg-h' . $r['kind'][0] . $r['id']; ?>
  <tr><td><a class="who" href="<?= $link($r) ?>"><?= pav($r['name'], $r['sex'], strtolower($r['kind'][0]) . $r['id']) ?><span><b><?= e($r['name']) ?></b><small><?= $r['kind'] === 'Guardian' ? 'Parent' : $r['kind'] ?></small></span></a></td>
    <td><span class="whenpill <?= $r['kind'] === 'Pupil' ? 'month' : ($r['kind'] === 'Staff' ? 'near' : 'role') ?>"><?= $r['kind'] === 'Guardian' ? 'Parent' : $r['kind'] ?></span></td>
    <td class="small muted"><?= e($r['where'] ?? '') ?></td><td class="nowrap"><?= fdate($r['on']) ?></td><td class="nowrap"><?= $when($r) ?></td><td class="num"><?= (int) $r['turns'] ?></td>
    <td><?= $r['greeted'] ? '<span class="whenpill on">sent</span>' : ($r['days'] <= 0 ? '<span class="whenpill off">not sent</span>' : '<span class="muted small">—</span>') ?></td>
    <td class="nowrap"><?php if ($may && $r['days'] === 0 && !$r['greeted']): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="one"><input type="hidden" name="kind" value="<?= $r['kind'] ?>"><input type="hidden" name="pid" value="<?= $r['id'] ?>"><button class="btn sm pri">Send now</button></form><?php endif; ?>
      <?php if ($h): ?><button type="button" class="btn sm" data-dlg="<?= $did ?>">History</button>
      <div class="dlg" id="<?= $did ?>" hidden role="dialog" aria-modal="true"><div class="box slim"><div class="mh"><b>Birthday greetings — <?= e($r['name']) ?></b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div>
        <div class="mb"><ul class="list pills"><?php foreach ($h as $w): ?><li><small><?= fdt($w['sent_at']) ?></small><span>Turned <?= (int) $w['age'] ?> · <?= e($w['channels']) ?> · <?= e($w['why']) ?></span></li><?php endforeach; ?></ul></div>
        <div class="mf"><button type="button" class="btn" data-dlg-close>Close</button></div></div></div><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">No birthdays between <?= fdate($from) ?> and <?= fdate($to) ?>.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>

<?php if ($missing): ?>
<div class="card flush" id="nodob" style="margin-top:16px"><h2>No date of birth — cannot be greeted (<?= count($missing) ?>)</h2><div class="tablewrap"><table class="t"><thead><tr><th>Who</th><th>Group</th><th>Class / role</th></tr></thead><tbody>
<?php foreach (array_slice($missing, 0, 100) as $r): ?><tr><td><a class="who" href="<?= $link($r) ?>"><?= pav($r['name'], $r['sex'], strtolower($r['kind'][0]) . $r['id']) ?><span><b><?= e($r['name']) ?></b><small>add a date of birth</small></span></a></td><td><span class="whenpill <?= $r['kind'] === 'Pupil' ? 'month' : ($r['kind'] === 'Staff' ? 'near' : 'role') ?>"><?= $r['kind'] === 'Guardian' ? 'Parent' : $r['kind'] ?></span></td><td class="small muted"><?= e($r['where'] ?? '') ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>

<?php if (can('set.edit')) { ob_start(); ?><input type="hidden" name="do" value="rules">
  <label class="check"><input type="checkbox" name="enabled" value="1"<?= $cfg['enabled'] ? ' checked' : '' ?>> Send birthday greetings automatically</label>
  <div class="grid g2"><div class="field"><label class="req" for="brH">Send at (hour, 24h)</label><input id="brH" type="number" name="hour" min="0" max="23" required value="<?= $cfg['hour'] ?>"></div>
    <div class="field"><label class="req" for="brA">Default look-ahead (days)</label><input id="brA" type="number" name="ahead" min="1" max="90" required value="<?= $cfg['ahead'] ?>"></div></div>
  <label class="check"><input type="checkbox" name="pupils" value="1"<?= $cfg['pupils'] ? ' checked' : '' ?>> Greet pupils (sent to their guardians)</label>
  <label class="check"><input type="checkbox" name="guardians" value="1"<?= $cfg['guardians'] ? ' checked' : '' ?>> Greet parents and guardians</label>
  <label class="check"><input type="checkbox" name="staff" value="1"<?= $cfg['staff'] ? ' checked' : '' ?>> Greet staff</label>
  <label class="check"><input type="checkbox" name="channels[]" value="SMS"<?= in_array('SMS', $cfg['channels'], true) ? ' checked' : '' ?>> Send by SMS</label>
  <label class="check"><input type="checkbox" name="channels[]" value="WhatsApp"<?= in_array('WhatsApp', $cfg['channels'], true) ? ' checked' : '' ?>> Send by WhatsApp</label>
  <label class="check"><input type="checkbox" name="tell_teacher" value="1"<?= $cfg['tellTeacher'] ? ' checked' : '' ?>> Tell the class teacher</label>
  <label class="check"><input type="checkbox" name="tell_head" value="1"<?= $cfg['tellHead'] ? ' checked' : '' ?>> Tell the headteacher</label>
<?php echo edit_dialog('dlg-rules', 'Birthday greeting rules', ob_get_clean(), '', 'Save', 'slim'); } ?>
