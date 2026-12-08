<section class="page-hero"><div class="wrap"><h1>About <?= e(school('school_name')) ?></h1><p><?= e(school('motto')) ?></p></div><div class="kente"></div></section>
<section class="section"><div class="wrap grid g2">
  <div>
    <h2>Our story</h2>
    <p>Founded in <?= e(school('founded')) ?>, <?= e(school('school_name')) ?> is a private basic school in <?= e(school('district')) ?>, <?= e(school('region')) ?>. We serve families from Creche through Junior High School, combining the Ghana Education Service framework and the NaCCA Standards-Based Curriculum with close, personal attention to every child.</p>
    <p>Our pupils sit the Basic Education Certificate Examination (BECE) at the end of JHS 3, and we prepare them with continuous School-Based Assessment, termly examinations and a strong culture of reading.</p>
    <h2>Vision &amp; mission</h2>
    <p><b>Vision:</b> to raise confident, disciplined and patriotic young Ghanaians who love learning.</p>
    <p><b>Mission:</b> to provide quality, affordable basic education in a safe and caring environment, in partnership with parents and the community.</p>
    <h2>Core values</h2>
    <ul><li>Discipline and respect</li><li>Excellence in learning</li><li>Integrity and honesty</li><li>Service to community and nation</li><li>Care for every child</li></ul>
  </div>
  <div class="stack">
    <div class="card"><h3>Leadership</h3>
      <dl class="kv"><dt>Headteacher</dt><dd><?= e(school('head_name')) ?></dd><dt>Proprietor</dt><dd><?= e(school('proprietor_name')) ?></dd><dt>EMIS code</dt><dd><?= e(school('emis_code') ?: 'Pending') ?></dd><dt>Location</dt><dd><?= e(school('address')) ?></dd><dt>GhanaPost GPS</dt><dd><?= e(school('gps')) ?></dd></dl>
    </div>
    <div class="card"><h3>Houses</h3>
      <?php foreach (rows('SELECT * FROM houses') as $h): ?><p style="margin:4px 0"><span class="pill pill-neutral"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= e($h['colour']) ?>"></span> <?= e($h['name']) ?></span></p><?php endforeach; ?>
    </div>
    <div class="card"><h3>Safeguarding</h3><p class="muted" style="margin:0">Every member of staff is trained to recognise and report concerns. Our designated safeguarding lead works with the Department of Social Welfare and DOVVSU when needed. Concerns can be raised in confidence through the school office.</p></div>
  </div>
</div></section>
