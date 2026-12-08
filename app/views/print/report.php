<?php $cls = $res['cls']; $ecdStage = is_ecd($cls['stage']); $domains = json_decode(school('ecd_domains', '[]'), true) ?: []; $n = count($cards); ?>
<?php foreach ($cards as $i => $c): $p = $c['pupil']; $r = $c['row']; $card = $c['card']; ?>
<div class="doc<?= $i < $n - 1 ? ' page-break' : '' ?>">
  <?php $docTitle = 'Terminal Report — ' . $term['year_name'] . ' ' . $term['name']; require __DIR__ . '/_head.php'; ?>
  <?php if (!$card || $card['status'] !== 'Published'): ?><p style="text-align:center;color:#a00;font-weight:700">DRAFT — not yet published</p><?php endif; ?>
  <div class="grid-2" style="margin-bottom:10px">
    <div>Name: <b><?= e(pupil_name($p)) ?></b></div><div>Pupil ID: <b><?= e($p['pupil_no']) ?></b></div>
    <div>Class: <b><?= e($cls['name']) ?></b></div><div>Number on roll: <b><?= count($res['rows']) ?></b></div>
    <?php if (!$ecdStage): ?><?php if (setting('show_position', '1') === '1'): ?><div>Position in class: <b><?= $r && $r['position'] ? ordinal($r['position']) : '—' ?></b></div><?php endif; ?><div>Average: <b><?= $r['avg'] ?? '—' ?>%</b></div><?php endif; ?>
    <div>Attendance: <b><?= $c['att']['attended'] ?> out of <?= $c['att']['days'] ?></b> day(s)</div><div>Vacation: <b><?= fdate($term['end_date']) ?></b> · Next term begins: <b><?= $next ? fdate($next['start_date']) : 'TBA' ?></b></div>
  </div>
  <?php if ($ecdStage): ?>
  <table class="t" style="width:100%"><thead><tr><th>Learning & development area</th><th>Rating</th></tr></thead><tbody>
  <?php foreach ($domains as $d): ?><tr><td><?= e($d) ?></td><td><b><?= e($c['ecd'][$d] ?? '—') ?></b></td></tr><?php endforeach; ?></tbody></table>
  <p class="small">Ratings: <?= e(implode(' · ', json_decode(school('ecd_ratings', '[]'), true) ?: [])) ?>. Young children are observed, not examined.</p>
  <?php else: ?>
  <table class="t" style="width:100%"><thead><tr><th>Subject</th><th>Class score (<?= (float) school('ca_weight') ?>%)</th><th>Exam score (<?= (float) school('ex_weight') ?>%)</th><th>Total (100)</th><th>Grade</th><th>Position</th><th>Remark</th></tr></thead><tbody>
  <?php foreach ($res['subs'] as $s): $x = $r['per'][$s['id']] ?? null; $sh = $res['sheets'][$s['id']] ?? null; ?>
    <tr><td><?= e($s['name']) ?></td>
      <td style="text-align:center"><?= $x && $x['ca'] !== null && $sh ? round($x['ca'] / $sh['ca_max'] * $sh['ca_weight'], 1) : '—' ?></td>
      <td style="text-align:center"><?= $x && $x['ex'] !== null && $sh ? round($x['ex'] / $sh['ex_max'] * $sh['ex_weight'], 1) : '—' ?></td>
      <td style="text-align:center"><b><?= $x['total'] ?? '—' ?></b></td><td style="text-align:center"><?= e($x['grade']['grade'] ?? '—') ?></td><td style="text-align:center"><?= $x && $x['pos'] ? ordinal($x['pos']) : '—' ?></td><td><?= e($x['grade']['remark'] ?? '') ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
  <div class="grid-2" style="margin-top:10px">
    <div>Conduct: <b><?= e($card['conduct'] ?? '—') ?></b></div><div>Attitude: <b><?= e($card['attitude'] ?? '—') ?></b></div>
    <div>Interest: <b><?= e($card['interest'] ?? '—') ?></b></div><div></div>
  </div>
  <p style="margin:10px 0 4px">Class teacher’s remarks: <i><?= e($card['teacher_comment'] ?? '') ?></i></p>
  <p style="margin:4px 0">Headteacher’s remarks: <i><?= e($card['head_comment'] ?? '') ?></i></p>
  <div class="sign"><div>Class Teacher</div><div><?= e(school('head_name')) ?><br>Headteacher</div></div>
  <?php if ($card): ?><p class="small" style="margin-top:16px;text-align:center">Verify this report at <b><?= e(url('verify')) ?></b> with code <b class="mono"><?= e($card['verify_code']) ?></b><?= !$ecdStage ? ' · Grading: ' . ($cls['stage'] === 'JHS' ? '1 (Highest) – 9 (Lowest)' : 'A (80–100) to F (below 40)') : '' ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
