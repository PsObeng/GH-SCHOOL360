<section class="site-hero">
  <div class="wrap">
    <img class="crestbig" src="<?= asset('img/crest.svg') ?>" alt="">
    <h1 class="school3d"><?= e(school('school_name')) ?></h1>
    <p class="motto">“<?= e(school('motto')) ?>”</p>
    <p class="lead"><b>A caring, disciplined Ghanaian school — from Creche to JHS 3.</b> We follow the NaCCA Standards-Based Curriculum in <?= e(school('district')) ?>, prepare every pupil for the BECE, and keep parents informed every single day.</p>
    <div class="lvl"><?php foreach (['Creche', 'Nursery 1–2', 'KG 1–2', 'Primary 1–6', 'JHS 1–3'] as $x): ?><span><?= $x ?></span><?php endforeach; ?></div>
    <div class="row">
      <a class="btn gold" href="<?= url('apply') ?>">Apply for <?= e(val('SELECT name FROM academic_years WHERE id=?', [(int) school('admission_year_id', current_year_id())]) ?: 'admission') ?></a>
      <a class="btn" href="<?= url('admissions') ?>">How admission works</a>
      <a class="btn pri" href="<?= url('login') ?>">Parent portal →</a>
    </div>
  </div>
  <div class="kente"></div>
</section>
<div class="wrap">
  <div class="stats" aria-label="School at a glance">
    <div class="s"><b><?= number_format($stats['pupils']) ?></b>pupils enrolled</div>
    <div class="s"><b><?= number_format($stats['teachers']) ?></b>trained teachers &amp; caregivers</div>
    <div class="s"><b><?= number_format($stats['classes']) ?></b>classes, Creche – JHS 3</div>
    <div class="s"><b><?= e($stats['founded'] ?: '—') ?></b>year founded</div>
  </div>
</div>

<section class="section">
  <div class="wrap">
    <h2>Why parents choose us</h2>
    <p class="sub">Strong foundations in literacy and numeracy, care for the whole child, and complete transparency on results, attendance and fees.</p>
    <div class="grid g3">
      <div class="feature"><div class="ic">📚</div><h3>NaCCA curriculum</h3><p class="muted">Standards-based teaching from KG to JHS, with English, Mathematics, Science, Computing, Ghanaian Language and Creative Arts.</p></div>
      <div class="feature"><div class="ic">🎓</div><h3>BECE readiness</h3><p class="muted">Termly mock examinations, SBA tracking and extra classes for JHS 3 candidates.</p></div>
      <div class="feature"><div class="ic">👶</div><h3>Early childhood care</h3><p class="muted">Creche and Nursery led by trained caregivers with small class sizes, nap-time and developmental reports.</p></div>
      <div class="feature"><div class="ic">📱</div><h3>Parents always informed</h3><p class="muted">SMS alerts for absence, fee receipts and results; an online portal for report cards and homework.</p></div>
      <div class="feature"><div class="ic">💳</div><h3>Pay fees by MoMo</h3><p class="muted">MTN MoMo, Telecel Cash and AT Money accepted, with instant SMS receipts and online statements.</p></div>
      <div class="feature"><div class="ic">🚌</div><h3>Safe school bus</h3><p class="muted">Routes across <?= e(school('district')) ?> with vetted drivers and roadworthy, insured vehicles.</p></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="wrap grid g2">
    <div>
      <div class="row between"><h2 style="margin:0">Latest news</h2><a href="<?= url('news') ?>">All news →</a></div>
      <div class="stack" style="margin-top:14px">
        <?php foreach ($posts as $p): ?>
          <a class="post-card" href="<?= url('news/' . $p['slug']) ?>"><time><?= fdate($p['published_at']) ?> · <?= e($p['category']) ?></time><h3 style="margin:6px 0"><?= e($p['title']) ?></h3><p class="muted" style="margin:0"><?= e($p['summary']) ?></p></a>
        <?php endforeach; if (!$posts): ?><p class="muted">No news yet.</p><?php endif; ?>
      </div>
    </div>
    <div>
      <div class="row between"><h2 style="margin:0">Coming up</h2><a href="<?= url('calendar') ?>">Full calendar →</a></div>
      <div style="margin-top:8px">
        <?php foreach ($events as $ev): ?>
          <div class="cal-item"><div class="cal-date"><b><?= date('j', strtotime($ev['start_date'])) ?></b><small><?= date('M', strtotime($ev['start_date'])) ?></small></div>
            <div><b><?= e($ev['title']) ?></b><div class="small muted"><?= e($ev['kind']) ?><?= $ev['start_time'] ? ' · ' . e($ev['start_time']) : '' ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></div></div></div>
        <?php endforeach; if (!$events): ?><p class="muted">No upcoming events.</p><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="cta">
      <div><h2 style="margin:0 0 4px">Admissions are open</h2><p style="margin:0;opacity:.9">Apply online in 10 minutes. You will get an SMS with your reference number and can track every step.</p></div>
      <div class="row"><a class="btn gold" href="<?= url('apply') ?>">Start application</a><a class="btn" href="<?= url('fees') ?>">See fees</a></div>
    </div>
  </div>
</section>
