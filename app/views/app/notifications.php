<?php
/* Notifications — a pill heading with the unread count, then four columns of tiles. Each tile reads top to bottom:
   new/read chip and the date pill, what kind of alert it is, the message (references and amounts picked out),
   and where it leads. Unread tiles are deep red, read tiles deep green. */
$unread = count(array_filter($list, fn($n) => !$n['is_read']));

/** What kind of alert this is, and the page it opens: [icon, heading, page name]. */
$kind = function (array $n): array {
    $l = (string) $n['link']; $t = $n['text'];
    if (str_contains($l, 'inventory')) return ['📦', 'Low stock', 'Inventory & Assets'];
    if (str_contains($l, 'tab=closing')) return ['🧾', str_contains($t, 'approved') ? 'Till closing approved' : 'Till closing submitted', 'Cashier closing'];
    if (str_contains($l, 'tab=expenses')) return ['📑', str_contains($t, 'awaiting') ? 'Expense awaiting approval' : 'Expense voucher decided', 'Expenses'];
    if (str_contains($l, 'tab=scholarships')) return ['🎓', 'Scholarship / discount', 'Scholarships & discounts'];
    if (str_contains($l, 'tab=payments')) {
        if (str_contains($t, 'awaiting')) return ['⏳', 'Payment to verify', 'Payments & receipts'];
        if (str_contains($t, 'reversed')) return ['↩️', 'Receipt reversed', 'Payments & receipts'];
        if (str_contains($t, 'Online')) return ['📲', 'Online payment received', 'Payments & receipts'];
        return ['💳', str_contains($t, 'failed') ? 'Payment failed' : 'Payment verified', 'Payments & receipts'];
    }
    if (str_contains($l, 'admissions')) return ['📝', 'New application', 'Admissions'];
    if (str_contains($l, 'welfare')) return ['🛡️', 'Welfare concern', 'Welfare'];
    if (str_contains($l, 'attendance')) return ['🗓️', 'Attendance', 'Attendance'];
    if (str_contains($l, 'health')) return ['🩺', 'Health reminder', 'Health'];
    if (str_contains($l, 'staff')) return ['👥', 'Staff', 'Staff'];
    if (str_contains($l, 'birthdays')) return ['🎂', 'Birthday', 'Birthdays'];
    if (str_contains($l, 'timetable')) return ['⏰', 'Cover lesson', 'Timetable'];
    if (str_contains($l, 'website')) return ['🌐', 'Website enquiry', 'Website'];
    if (str_contains($l, 'portal')) return ['📣', 'Portal update', 'Portal'];
    return ['🔔', 'Notice', $l ? 'Open' : ''];
};
/** The message, escaped, with reference numbers and cedi amounts picked out. */
$msg = fn(string $t) => preg_replace(['~\b([A-Z]{2,4}/\d{4}/\d{2,6})\b~u', '~(GH₵\s?-?[\d,]+\.\d{2})~u'], ['<span class="nref">$1</span>', '<span class="namt">$1</span>'], e($t));
?>
<div class="page-h"><div><h1>Notifications</h1><p>In-app alerts for your role</p></div>
  <form method="post" class="row noprint"><?= csrf_field() ?><button class="btn"<?= $unread ? '' : ' disabled' ?>>Mark all read</button></form></div>
<div class="card">
  <div class="cardh"><h3>📣 <?= $unread ? $unread . ' unread' : 'All read' ?></h3><small class="muted" style="margin-left:auto"><?= count($list) ?> in all</small></div>
  <?php if (!$list): ?><p class="empty">No notifications.</p><?php else: ?>
  <div class="mtiles notif4">
    <?php foreach ($list as $n):
      $tag = $n['link'] ? 'a' : 'div'; [$ic, $head, $dest] = $kind($n); $ts = strtotime($n['created_at']); ?>
      <<?= $tag ?> class="mtile <?= $n['is_read'] ? 'n-read' : 'n-new' ?>"<?= $n['link'] ? ' href="' . e(url($n['link'])) . '"' : '' ?>>
        <div class="ntop">
          <span class="mchip"><?= $n['is_read'] ? 'read' : 'new' ?></span>
          <small class="ndt" title="<?= e(date('d M Y H:i', $ts) . ' · ' . ago($n['created_at'])) ?>"><span class="nd"><?= date('d M', $ts) ?></span><span class="ny"> <?= date('Y', $ts) ?></span> <span class="nt"><?= date('H:i', $ts) ?></span></small>
        </div>
        <div class="nhead"><span class="nic" aria-hidden="true"><?= $ic ?></span><b><?= e($head) ?></b></div>
        <p class="nmsg"><?= $msg($n['text']) ?></p>
        <?php if ($n['link']): ?><div class="nfoot"><span><?= e($dest) ?></span><span class="ngo">Open ›</span></div><?php endif; ?>
      </<?= $tag ?>>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
