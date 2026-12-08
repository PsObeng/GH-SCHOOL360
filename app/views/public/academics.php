<section class="page-hero"><div class="wrap"><h1>Academics</h1><p>From first words to the BECE — a clear path through every stage of Ghanaian basic education.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap stack">
<?php
$about = [
  'Creche' => 'Loving care for babies and toddlers (from about 6 months): routines, play, early language and self-care, with daily updates to parents.',
  'Nursery' => 'Play-based learning for ages 2–3: songs, stories, sensory play and social skills. Developmental reports instead of marks.',
  'KG' => 'Kindergarten 1–2 builds early literacy and numeracy through the NaCCA KG curriculum, preparing children for Basic 1.',
  'Primary' => 'Basic 1–6 follows the Standards-Based Curriculum with continuous assessment (SBA) and end-of-term examinations.',
  'JHS' => 'Basic 7–9 (JHS 1–3) deepens subject learning and prepares candidates for the BECE, with Career Technology and Computing.',
];
$byStage = [];
foreach ($levels as $l) $byStage[$l['stage']][] = $l['name'];
foreach ($byStage as $stage => $names): ?>
  <div class="stage">
    <h2 style="margin-bottom:4px"><?= e($stage) ?> <small class="muted" style="font-size:.85rem">· <?= e(implode(', ', $names)) ?></small></h2>
    <p><?= e($about[$stage] ?? '') ?></p>
    <?php if (!empty($subs[$stage])): ?><p class="small"><b>Subjects:</b> <?= e(implode(' · ', array_unique($subs[$stage]))) ?></p>
    <?php else: ?><p class="small"><b>Learning areas:</b> <?= e(implode(' · ', json_decode(school('ecd_domains', '[]'), true) ?: [])) ?></p><?php endif; ?>
  </div>
<?php endforeach; ?>
  <div class="card">
    <h2>Assessment &amp; grading</h2>
    <p>Each subject is scored from <b>Class Score (SBA) <?= (float) school('ca_weight', 50) ?>%</b> and <b>End-of-Term Examination <?= (float) school('ex_weight', 50) ?>%</b>. Report cards show the subject grade, position and teacher remarks, and every card carries a verification code that anyone can check on <a href="<?= url('verify') ?>">our verification page</a>.</p>
    <div class="grid g2">
      <?php foreach (['JHS' => 'JHS grading (1–9)', 'BASIC' => 'KG & Primary grading'] as $sc => $lab): ?>
      <div class="tablewrap"><table class="t"><caption class="small muted" style="text-align:left;padding:4px 0"><?= $lab ?></caption><thead><tr><th>Score</th><th>Grade</th><th>Remark</th></tr></thead><tbody>
        <?php foreach (rows('SELECT * FROM grade_bands WHERE scale=? ORDER BY min_score DESC', [$sc]) as $b): ?><tr><td><?= (float) $b['min_score'] ?>–<?= floor((float) $b['max_score']) ?></td><td><b><?= e($b['grade']) ?></b></td><td><?= e($b['remark']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php endforeach; ?>
    </div>
    <p class="small muted" style="margin-top:10px">Grading scales are school-configured and reviewed against current GES/NaCCA guidance each year.</p>
  </div>
</div></section>
