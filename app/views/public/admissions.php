<section class="page-hero"><div class="wrap"><h1>Admissions</h1><p>Simple, transparent and fully trackable — apply online or at the school office.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap grid g2">
  <div>
    <h2>How it works</h2>
    <ol class="timeline" style="list-style:none">
      <li><b>1. Apply</b><br><span class="muted">Complete the <a href="<?= url('apply') ?>">online form</a> (10 minutes) or collect a form at the office. You receive an SMS with your reference number.</span></li>
      <li><b>2. Review &amp; documents</b><br><span class="muted">The admissions office checks your documents and may request changes.</span></li>
      <li><b>3. Assessment / interview</b><br><span class="muted">KG–JHS applicants take a short placement assessment; we send the date by SMS.</span></li>
      <li><b>4. Offer</b><br><span class="muted">Successful applicants receive an offer. Accept it at the office or by phone.</span></li>
      <li><b>5. Enrolment</b><br><span class="muted">Your child gets a pupil ID and class; you receive parent-portal login details and the first-term invoice.</span></li>
    </ol>
    <p><a class="btn pri" href="<?= url('apply') ?>">Start online application</a> <a class="btn" href="<?= url('apply/status') ?>">Track an application</a></p>
  </div>
  <div class="stack">
    <div class="card"><h3>Documents required</h3>
      <div class="tablewrap"><table class="t"><thead><tr><th>Stage</th><th>Documents</th></tr></thead><tbody>
      <?php foreach (Admissions::DOCS as $st => $docs): ?><tr><td><b><?= e($st) ?></b></td><td><?= e(implode('; ', $docs)) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
    <div class="card"><h3>Age guide</h3>
      <p class="small muted">Guide ages on <?= fdate(school('placement_date', today())) ?>. Final placement follows assessment.</p>
      <div class="tablewrap"><table class="t"><thead><tr><th>Class</th><th>Age</th></tr></thead><tbody>
      <?php foreach ($levels as $l): ?><tr><td><?= e($l['name']) ?></td><td><?= (int) $l['min_age'] ?>–<?= (int) $l['max_age'] ?> yrs</td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div></section>
