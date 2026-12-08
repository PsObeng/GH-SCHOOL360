<div class="page-h"><div><h1>Reports & exports</h1><p><?= e(term_name((int) (current_term()['id'] ?? 0))) ?> · Exports are CSV (opens in Excel) and every export is recorded in the audit trail.</p></div></div>
<div class="grid g2">
<div class="card"><h2>Enrolment by stage</h2><?= $enrol ? svg_bars(array_column($enrol, 'stage'), [['name' => 'Boys', 'data' => array_map('intval', array_column($enrol, 'boys'))], ['name' => 'Girls', 'data' => array_map('intval', array_column($enrol, 'girls'))]]) : '<p class="empty">No pupils.</p>' ?>
  <p class="small">Total: <b><?= array_sum(array_column($enrol, 'total')) ?></b> · Girls <?= array_sum(array_column($enrol, 'girls')) ?> · Boys <?= array_sum(array_column($enrol, 'boys')) ?> (for the GES/EMIS annual school census)</p></div>
<div class="card"><h2>Class averages — published report cards</h2><?= $avg ? svg_bars(array_column($avg, 'name'), [['name' => 'Average %', 'data' => array_map('floatval', array_column($avg, 'avg'))]]) : '<p class="empty">No published results this term yet.</p>' ?></div>
</div>
<?php if (can('rep.export')): ?>
<div class="card flush" style="margin-top:16px"><h2>Downloads</h2><table class="t"><tbody>
<?php foreach (['enrolment' => ['Enrolment by class (boys/girls)', 'pup.view'], 'attendance' => ['Attendance per pupil — this term', 'att.view'], 'results' => ['Results & positions — this term', 'rc.view'], 'payments' => ['Payments — this term', 'fin.view'], 'guardians' => ['Parent/guardian contact list', 'grd.view'], 'staff' => ['Staff list with NTC & SSNIT', 'staff.view']] as $k => [$l, $perm]): if (!can($perm)) continue; ?>
<tr><td><?= e($l) ?></td><td style="text-align:right"><a class="btn sm" href="?export=<?= $k ?>">⬇ CSV</a></td></tr><?php endforeach; ?>
<tr><td>Debtors list</td><td style="text-align:right"><?php if (can('fin.view')): ?><a class="btn sm" href="<?= url('app/finance?tab=debtors&export=1') ?>">⬇ CSV</a><?php endif; ?></td></tr>
<tr><td>Pupil register (all details)</td><td style="text-align:right"><a class="btn sm" href="<?= url('app/pupils?export=1') ?>">⬇ CSV</a></td></tr>
</tbody></table></div>
<?php endif; ?>
