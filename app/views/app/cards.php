<?php
/* ID card register — the specification's Pages.pupilcards / Pages.staffcards: figures, then a List tab
   (tick rows → print, mark issued, not issued) and a Cards tab showing the cards themselves. */
$pupil = $kind === 'pupil';
$base = $pupil ? 'app/idcards' : 'app/staffcards';
$canEdit = can($pupil ? 'pup.edit' : 'staff.edit');
$n = count($all);
$printed = count(array_filter($all, fn($x) => $x['card_printed_at']));
$issued = count(array_filter($all, fn($x) => $x['card_issued_at']));
$alert = fn($x) => $pupil ? implode(' · ', array_filter([$x['conditions'] ?? '', ($x['allergies'] ?? '') ? 'Allergy: ' . $x['allergies'] : ''])) : '';
$alerts = $pupil ? count(array_filter($all, fn($x) => $alert($x) !== '')) : count(array_filter($all, fn($x) => $x['ntc_licence'] && $x['licence_expiry'] && $x['licence_expiry'] < today()));
$qs = fn(array $x) => url($base) . '?' . http_build_query(array_filter(array_merge(['tab' => $tab, 'class' => $cls ?: null, 'card' => $st, 'q' => $q], $x), fn($v) => $v !== null && $v !== ''));
$pct = fn($a) => $n ? round($a * 100 / $n) : 0;
?>
<div class="phead"><h1><?= $pupil ? 'Pupil ID cards' : 'Staff ID cards' ?></h1><p class="sub">Print CR80 (85.6 × 54 mm) PVC cards — front and back — then record which cards have been handed over</p>
  <nav class="tabs hdtabs"><a href="<?= e($qs(['tab' => 'list'])) ?>"<?= $tab === 'list' ? ' aria-current="page"' : '' ?>>📋 List</a><a href="<?= e($qs(['tab' => 'cards'])) ?>"<?= $tab === 'cards' ? ' aria-current="page"' : '' ?>>🪪 Cards</a></nav>
  <div class="row"><a class="btn pri" href="<?= url(($pupil ? 'print/idcards' : 'print/staffcards') . ($rows && count($rows) < $n ? '?ids=' . implode(',', array_column($rows, 'id')) : ($pupil && $cls ? '?class=' . $cls : ''))) ?>" target="_blank" rel="noopener">🪪 Print all shown</a></div></div>
<?= kpi_row([
    ['wine', $pupil ? 'Pupils on roll' : 'Staff in post', $n, $pupil ? 'active enrolments' : 'active and on leave', $qs(['card' => null])],
    ['green', 'Cards printed', $printed, $pct($printed) . '% of the ' . ($pupil ? 'roll' : 'staff'), $qs(['card' => 'Printed'])],
    [$n - $printed ? 'gold' : 'green', 'Not printed', $n - $printed, 'still to run off', $qs(['card' => 'Not printed'])],
    ['info', 'Issued out', $issued, $pupil ? 'handed to the pupil' : 'handed over', $qs(['card' => 'Issued'])],
    [$n - $issued ? 'red' : 'green', 'Not issued', $n - $issued, 'awaiting collection', null],
    [$alerts ? 'red' : 'green', $pupil ? 'Medical alerts' : 'Licence expired', $alerts, $pupil ? 'printed in red on the card' : 'NTC licence shown on the card', null],
]) ?>
<form class="filters" method="get"><input type="hidden" name="tab" value="<?= $tab ?>">
  <div class="field"><label for="cq">Search</label><input id="cq" type="search" name="q" value="<?= e($q) ?>" placeholder="Name or <?= $pupil ? 'pupil' : 'staff' ?> no."></div>
  <?php if ($pupil): ?><div class="field"><label for="cc">Class</label><select id="cc" name="class" data-autosubmit><?= opt($classes, $cls ?: '', 'id', 'name', $tab === 'cards' ? '' : 'All classes') ?></select></div><?php endif; ?>
  <div class="field"><label for="cs">Card</label><select id="cs" name="card" data-autosubmit><?= opt(['Not printed', 'Printed', 'Issued'], $st, 'id', 'name', 'Any status') ?></select></div>
  <button class="btn">Search</button>
</form>

<?php if ($tab === 'list'): ?>
<form method="post" action="<?= url($base) ?>" class="card flush"><?= csrf_field() ?>
  <div class="row" style="padding:10px 14px;gap:6px;align-items:center"><b class="rowttl">🪪 <?= count($rows) ?> <?= $pupil ? 'pupil' : 'staff' ?> card<?= count($rows) === 1 ? '' : 's' ?></b><span style="flex:1"></span>
    <button class="btn sm pri" name="do" value="print" formtarget="_blank">🪪 Print cards</button>
    <?php if ($canEdit): ?><button class="btn sm" name="do" value="issue">✔ Mark issued</button><button class="btn sm" name="do" value="unissue">↺ Not issued</button><?php endif; ?></div>
  <div class="tablewrap"><table class="t"><thead><tr><th><input type="checkbox" data-check-all="ids[]" aria-label="Select all"></th><th><?= $pupil ? 'Pupil' : 'Staff member' ?></th><th><?= $pupil ? 'Pupil no.' : 'Staff no.' ?></th><th><?= $pupil ? 'Class' : 'Role' ?></th><?php if ($pupil): ?><th>Blood</th><th>Alert</th><?php else: ?><th>NTC licence</th><?php endif; ?><th>Photo</th><th>Card</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $x): $nm = trim((!$pupil ? $x['title'] . ' ' : '') . $x['first_name'] . ' ' . $x['last_name']); $a = $alert($x); ?>
  <tr><td><input type="checkbox" name="ids[]" value="<?= $x['id'] ?>" aria-label="Select <?= e($nm) ?>"></td>
    <td><a class="who" href="<?= url(($pupil ? 'app/pupils/' : 'app/staff/') . $x['id']) ?>"><?= pav($x['first_name'] . ' ' . $x['last_name'], $x['sex'], ($pupil ? 'p' : 's') . $x['id']) ?><span><b><?= e($nm) ?></b><small><?= $pupil ? ($x['sex'] === 'F' ? 'Girl' : 'Boy') : e($x['dept'] ?? '') ?></small></span></a></td>
    <td class="mono small"><?= e($pupil ? $x['pupil_no'] : $x['staff_no']) ?></td>
    <td class="small"><?= e($pupil ? $x['class_name'] : $x['job_title']) ?></td>
    <?php if ($pupil): ?><td><?= $x['blood_group'] ? '<span class="cellpill">' . e($x['blood_group']) . '</span>' : '—' ?></td>
    <td><?= $a !== '' ? '<span class="badge b-bad" title="' . e($a) . '">⚠ ' . e(mb_strimwidth($a, 0, 20, '…')) . '</span>' : '<span class="badge b-ok">clear</span>' ?></td>
    <?php else: ?><td class="small"><?= $x['ntc_licence'] ? e($x['ntc_licence']) . ($x['licence_expiry'] && $x['licence_expiry'] < today() ? ' <span class="badge b-bad">expired</span>' : '') : '<span class="muted">not held</span>' ?></td><?php endif; ?>
    <td><span class="whenpill month">initials</span></td>
    <td class="nowrap"><?= $x['card_issued_at'] ? '<span class="whenpill on">issued</span><br><small class="muted">' . fdate($x['card_issued_at']) . '</small>' : ($x['card_printed_at'] ? '<span class="whenpill month">printed</span><br><small class="muted">' . fdate($x['card_printed_at']) . '</small>' : '<span class="whenpill off">not printed</span>') ?></td>
    <td><a class="btn sm" href="<?= url(($pupil ? 'print/idcards?preview=1&pupil=' : 'print/staffcards?preview=1&staff=') . $x['id']) ?>" target="_blank" rel="noopener">Preview</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="empty">No records match.</td></tr><?php endif; ?>
  </tbody></table></div>
</form>
<?php else: ?>
<div class="card">
  <?php if ($cards): $list = $cards; include APP . '/views/print/idcards.php'; ?>
  <?php if ($pupil && count($rows) > count($cards)): ?><p class="small muted" style="margin:10px 0 0">Showing <?= e((string) ($classes[array_search($cls, array_map('intval', array_column($classes, 'id')))]['name'] ?? '')) ?> — choose another class above to see its cards.</p><?php endif; ?>
  <?php else: ?><p class="empty">No cards to show.</p><?php endif; ?>
</div>
<?php endif; ?>
