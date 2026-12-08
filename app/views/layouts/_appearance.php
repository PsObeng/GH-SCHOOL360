<?php
// the specification's Theme panel: brightness and colour skin, saved on this device
$modes = [['light', '☀', 'Light'], ['auto', '◑', 'Automatic'], ['dark', '☾', 'Dark']];
$skins = [['', 'Wine & Gold', 'Ghana national', ['#6b1226', '#FCD116', '#006B3F']], ['emerald', 'Emerald', 'Forest green', ['#0c5137', '#e9b921', '#0a7d4a']], ['royal', 'Royal Blue', 'Navy & gold', ['#17356e', '#e8c34a', '#1c5fa8']], ['bronze', 'Kente Bronze', 'Earth & brass', ['#6b3a12', '#e2a93b', '#7a5a1e']], ['plum', 'Plum', 'Purple & rose', ['#54186b', '#e0a3c8', '#8a2168']], ['slate', 'Slate', 'Graphite & teal', ['#2b3640', '#c6ced6', '#0d7f86']], ['sunset', 'Harmattan', 'Terracotta', ['#8a2412', '#f0b429', '#b4611a']]];
?>
<div id="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle"><div class="box slim">
  <div class="mh"><b id="mTitle">Appearance</b><span class="sp"></span><button class="btn ghost" type="button" data-close aria-label="Close">✕</button></div>
  <div class="mb"><div class="thwrap">
    <div class="throw"><span class="thlab">Brightness</span>
      <div class="tabs seg thmode"><?php foreach ($modes as [$id, $ico, $l]): ?><button type="button" data-thm="<?= $id ?>"><?= $ico ?> <?= $l ?></button><?php endforeach; ?></div>
      <small class="thhint" id="thHint" hidden></small></div>
    <div class="throw"><span class="thlab">Colour</span>
      <div class="thskins"><?php foreach ($skins as [$id, $n, $note, $dots]): ?><button type="button" class="thskin" data-ths="<?= $id ?>" title="<?= e($n) ?>"><span class="thdots"><?php foreach ($dots as $d): ?><i style="background:<?= $d ?>"></i><?php endforeach; ?></span><b><?= e($n) ?></b><small><?= e($note) ?></small></button><?php endforeach; ?></div></div>
    <p class="sub thfoot">Saved on this device and applied straight away. Printed report cards and ID cards always keep the national colours.</p>
  </div></div>
  <div class="mf"><button class="btn pri" type="button" data-close>Done</button><button class="btn" type="button" data-th-reset>↺ Reset</button></div>
</div></div>
