<?php $isEcd = $cls && is_ecd($cls['stage']); $domains = json_decode(school('ecd_domains', '[]'), true) ?: []; $ratings = json_decode(school('ecd_ratings', '[]'), true) ?: []; $pub = count(array_filter($cards, fn($c) => $c && $c['status'] === 'Published')); ?>
<div class="page-h"><div><h1>Report cards</h1><p><?= e(term_name($tid)) ?> · <?= e($cls['name'] ?? '') ?> · <?= $pub ?>/<?= count($roster) ?> published</p></div>
<form class="filters" method="get" style="margin:0">
  <div class="field"><label for="rt">Term</label><select id="rt" name="term" data-autosubmit><?php foreach ($terms as $t): ?><option value="<?= $t['id'] ?>"<?= (int) $t['id'] === $tid ? ' selected' : '' ?>><?= e($t['year_name'] . ' ' . $t['name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="rcl">Class</label><select id="rcl" name="class" data-autosubmit><?= opt($classes, $cid) ?></select></div>
  <a class="btn" href="<?= url('print/report?term=' . $tid . '&class=' . $cid) ?>">🖨 Print class set</a>
</form></div>
<?php if (!$ready): ?><div class="alert alert-warn">! Not all subject mark sheets for this class are Published yet. Remarks can be written now; publishing is enabled once every sheet is Published.</div><?php endif; ?>
<?php if ($res): ?>
<div class="card flush" style="margin-bottom:16px"><div class="card-h"><h2 style="margin:0">Broadsheet</h2><span class="small muted">totals per subject · positions share ties</span></div><div class="tablewrap"><table class="t">
<thead><tr><th>Pos</th><th>Pupil</th><?php foreach ($res['subs'] as $s): ?><th class="num" title="<?= e($s['name']) ?>"><?= e($s['code']) ?></th><?php endforeach; ?><th class="num">Avg</th></tr></thead><tbody>
<?php $rows = $res['rows']; usort($rows, fn($a, $b) => ($a['position'] ?? 999) <=> ($b['position'] ?? 999)); foreach ($rows as $r): ?>
<tr><td><b><?= ordinal($r['position']) ?></b></td><td class="nowrap"><?= e($r['pupil']['last_name'] . ', ' . $r['pupil']['first_name']) ?></td><?php foreach ($res['subs'] as $s): $x = $r['per'][$s['id']]; ?><td class="num"><?= $x['total'] ?? '—' ?><?= $x['total'] !== null ? '<br><span class="small muted">' . e($x['grade']['grade']) . '</span>' : '' ?></td><?php endforeach; ?><td class="num"><b><?= $r['avg'] ?? '—' ?></b></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="remarks">
<div class="card flush"><div class="card-h"><h2 style="margin:0">Remarks<?= $isEcd ? ' & developmental ratings' : '' ?></h2><span class="small muted">Class teacher writes remarks; the headteacher adds the head’s comment.</span></div><div class="tablewrap"><table class="t">
<thead><tr><th>Pupil</th><?php if ($isEcd): foreach ($domains as $d): ?><th class="small"><?= e($d) ?></th><?php endforeach; else: ?><th>Conduct</th><th>Attitude</th><th>Interest</th><?php endif; ?><th>Class teacher’s remark</th><?php if (can('ass.approve')): ?><th>Head’s remark</th><?php endif; ?><th>Card</th></tr></thead><tbody>
<?php foreach ($roster as $p): $c = $cards[$p['id']] ?? null; $k = 'rc[' . $p['id'] . ']'; $lock = $c && $c['status'] === 'Published' && !can('ass.approve'); ?>
<tr><td class="nowrap"><b><?= e($p['last_name']) ?></b>, <?= e($p['first_name']) ?></td>
<?php if ($isEcd): foreach ($domains as $d): ?><td><select name="<?= $k ?>[ecd][<?= e($d) ?>]" aria-label="<?= e($d) ?>" <?= $lock ? 'disabled' : '' ?>><?= opt($ratings, $ecd[$p['id']][$d] ?? '', 'id', 'name', '—') ?></select></td><?php endforeach; else: ?>
<td><select name="<?= $k ?>[conduct]" <?= $lock ? 'disabled' : '' ?>><?= opt(['Excellent', 'Very Good', 'Good', 'Satisfactory', 'Needs Improvement'], $c['conduct'] ?? 'Good') ?></select></td>
<td><input name="<?= $k ?>[attitude]" value="<?= e($c['attitude'] ?? '') ?>" <?= $lock ? 'disabled' : '' ?> style="min-width:110px"></td><td><input name="<?= $k ?>[interest]" value="<?= e($c['interest'] ?? '') ?>" <?= $lock ? 'disabled' : '' ?> style="min-width:110px"></td><?php endif; ?>
<td><input name="<?= $k ?>[teacher_comment]" value="<?= e($c['teacher_comment'] ?? '') ?>" <?= $lock ? 'disabled' : '' ?> style="min-width:220px"></td>
<?php if (can('ass.approve')): ?><td><input name="<?= $k ?>[head_comment]" value="<?= e($c['head_comment'] ?? '') ?>" style="min-width:200px"></td><?php endif; ?>
<td class="nowrap"><?= $c ? pill($c['status']) : pill('Draft') ?> <a class="btn sm" href="<?= url('print/report?term=' . $tid . '&pupil=' . $p['id']) ?>">View</a></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<p class="row"><?php if (can_any(['ass.enter', 'ass.approve'])): ?><button class="btn">💾 Save remarks</button><?php endif; ?></p>
</form>
<?php if (can('ass.approve')): ?>
<form method="post" data-confirm="Publish report cards for <?= e($cls['name'] ?? '') ?>? Parents are notified by SMS and see them on the portal."><?= csrf_field() ?><input type="hidden" name="do" value="publish"><button class="btn green" <?= $ready ? '' : 'disabled' ?>>✓ Publish report cards for <?= e($cls['name'] ?? '') ?></button></form>
<?php endif; ?>
