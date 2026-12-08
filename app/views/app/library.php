<?php $ed = can('lib.edit'); ?>
<div class="page-h"><div><h1>Library</h1><p>Loans last <?= (int) school('library_loan_days', 14) ?> days; each borrower may hold <?= (int) school('library_max_loans', 2) ?> item(s).</p></div>
<?php if ($ed && $tab === 'loans'): ?><form method="post" data-confirm="SMS parents of pupils with overdue books?"><?= csrf_field() ?><input type="hidden" name="do" value="remind"><button class="btn">✉ Overdue reminders</button></form><?php endif; ?></div>
<nav class="tabs"><?php foreach (['loans' => 'On loan', 'history' => 'Returned', 'catalogue' => 'Catalogue'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'catalogue'): ?>
<div class="grid g2">
<div><form class="filters" method="get"><input type="hidden" name="tab" value="catalogue"><div class="field"><label for="lq">Search</label><input id="lq" type="search" name="q" value="<?= e($q) ?>" placeholder="Title, author or ISBN"></div><button class="btn">Search</button></form>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Title</th><th>Category</th><th>Shelf</th><th class="num">Copies</th><th class="num">Out</th><th class="num">Available</th></tr></thead><tbody>
<?php foreach ($books as $b): $av = (int) $b['copies'] - (int) $b['lost_damaged'] - (int) $b['out_n']; ?><tr><td><b><?= e($b['title']) ?></b><br><span class="small muted"><?= e($b['author'] ?? '') ?><?= $b['isbn'] ? ' · ' . e($b['isbn']) : '' ?></span></td><td class="small"><?= e($b['category'] ?? '') ?></td><td><?= e($b['shelf'] ?? '') ?></td><td class="num"><?= (int) $b['copies'] ?><?= $b['lost_damaged'] ? '<br><span class="small" style="color:var(--bad)">−' . (int) $b['lost_damaged'] . ' lost</span>' : '' ?></td><td class="num"><?= (int) $b['out_n'] ?></td><td class="num"><b><?= $av ?></b></td></tr><?php endforeach; ?>
<?php if (!$books): ?><tr><td colspan="6" class="empty">No books found.</td></tr><?php endif; ?></tbody></table></div></div></div>
<?php if ($ed): ?><div class="dlg" id="dlg-book" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-book-t" data-add="＋ Add book"><form class="box slim" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-book-t">Add book</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="book">
  <div class="field"><label class="req">Title</label><input name="title" required></div><div class="grid g2"><div class="field"><label>Author</label><input name="author"></div><div class="field"><label>ISBN</label><input name="isbn"></div>
  <div class="field"><label>Category</label><select name="category"><?= opt(['Reader', 'Textbook', 'Storybook', 'Reference', 'Ghanaian Language', 'Science', 'Religious', 'Other'], 'Reader') ?></select></div><div class="field"><label>Shelf</label><input name="shelf"></div>
  <div class="field"><label class="req">Copies</label><input type="number" name="copies" min="1" value="1" required></div></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Add</button></div></form></div><?php endif; ?>
</div>
<?php else: ?>
<div class="grid g2">
<div class="card flush"<?= $ed && $tab === 'loans' ? '' : ' style="grid-column:1/-1"' ?>><div class="tablewrap"><table class="t"><thead><tr><th>Book</th><th>Borrower</th><th>Out</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($loans as $l): ?><tr><td><?= e($l['title']) ?></td><td class="small"><?= e($l['borrower'] ?? '—') ?></td><td class="nowrap small"><?= fdate($l['out_on'], 'j M') ?></td><td class="nowrap small"><?= fdate($l['returned_on'] ?: $l['due_on'], 'j M') ?></td><td><?= pill(Library::status($l)) ?><?= $l['return_condition'] && $l['return_condition'] !== 'Good' ? ' <span class="small">' . e($l['return_condition']) . '</span>' : '' ?></td>
<td><?php if ($ed && !$l['returned_on']): ?><form method="post" action="<?= url('app/library/' . $l['id']) ?>" class="row" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="do" value="return"><select name="condition" style="width:auto" aria-label="Condition"><?= opt(['Good', 'Damaged', 'Lost'], 'Good') ?></select><button class="btn sm">Return</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$loans): ?><tr><td colspan="6" class="empty">Nothing here.</td></tr><?php endif; ?></tbody></table></div></div>
<?php if ($ed && $tab === 'loans'): ?><div class="dlg" id="dlg-lend" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-lend-t" data-add="＋ Issue a book"><form class="box slim" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-lend-t">Issue a book</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="lend">
  <div class="field"><label class="req">Book</label><select name="book_id" required><?= opt($books, '', 'id', 'title', '— choose —') ?></select></div>
  <div class="field"><label>Borrower type</label><select name="borrower_type"><?= opt(['pupil' => 'Pupil', 'staff' => 'Staff'], 'pupil') ?></select></div>
  <div class="field"><label>Pupil</label><?= pupil_select('pupil_id', '', 'lp', false) ?></div>
  <div class="field"><label>or Staff</label><select name="staff_id"><?= opt($staff, '', 'id', 'name', '—') ?></select></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Issue</button></div></form></div><?php endif; ?>
</div>
<?php endif; ?>
