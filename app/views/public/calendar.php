<section class="page-hero"><div class="wrap"><h1>School calendar</h1><p>Term dates, events and public holidays.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap grid g2">
  <div>
    <h2>Term dates</h2>
    <div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Term</th><th>Reopens</th><th>Vacates</th><th>Fees due</th></tr></thead><tbody>
    <?php foreach ($terms as $t): ?><tr><td><b><?= e($t['year_name'] . ' ' . $t['name']) ?></b><?= $t['mid_break_from'] ? '<br><span class="small muted">Mid-term break ' . fdate($t['mid_break_from'], 'j M') . '–' . fdate($t['mid_break_to'], 'j M') . '</span>' : '' ?></td><td><?= fdate($t['start_date']) ?></td><td><?= fdate($t['end_date']) ?></td><td><?= fdate($t['fee_due']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <h2 style="margin-top:24px">Public holidays</h2>
    <ul><?php foreach ($hol as $h): ?><li><?= fdate($h['hdate'], 'D j M Y') ?> — <?= e($h['name']) ?></li><?php endforeach; ?></ul>
    <p class="small muted">Holiday dates are confirmed each year by the Ministry of the Interior; Eid dates depend on the moon sighting.</p>
  </div>
  <div>
    <h2>Events</h2>
    <?php foreach ($events as $ev): ?>
      <div class="cal-item"><div class="cal-date"><b><?= date('j', strtotime($ev['start_date'])) ?></b><small><?= date('M', strtotime($ev['start_date'])) ?></small></div>
      <div><b><?= e($ev['title']) ?></b><div class="small muted"><?= e($ev['kind']) ?> · <?= e($ev['audience']) ?><?= $ev['start_time'] ? ' · ' . e($ev['start_time']) : '' ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></div><?php if ($ev['description']): ?><div class="small"><?= e($ev['description']) ?></div><?php endif; ?></div></div>
    <?php endforeach; if (!$events): ?><p class="muted">No upcoming events.</p><?php endif; ?>
  </div>
</div></section>
