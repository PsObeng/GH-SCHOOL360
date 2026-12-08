<div class="page-h"><div><h1>Website & enquiries</h1><p>News posts for the public site, and messages sent through the contact form.<?= $apps ? ' <a href="' . url('app/admissions') . '">' . $apps . ' new online application(s) →</a>' : '' ?></p></div>
<div class="row"><a class="btn" href="<?= url('') ?>" target="_blank" rel="noopener">View website ↗</a><?php if (!$edit): ?><a class="btn pri" href="?new=1">＋ New post</a><?php endif; ?></div></div>
<nav class="tabs"><a href="?tab=posts"<?= $tab === 'posts' ? ' aria-current="page"' : '' ?>>News posts</a><a href="?tab=enquiries"<?= $tab === 'enquiries' ? ' aria-current="page"' : '' ?>>Enquiries (<?= count(array_filter($enquiries, fn($q) => $q['status'] === 'New')) ?> new)</a></nav>

<?php if ($edit): ?>
<form class="card stack" method="post" action="<?= url('app/website' . ($post ? '/' . $post['id'] : '')) ?>" style="margin-bottom:16px"><?= csrf_field() ?><input type="hidden" name="do" value="post">
  <div class="grid g4"><div class="field" style="grid-column:span 2"><label class="req">Title</label><input name="title" required value="<?= e($post['title'] ?? '') ?>"></div>
  <div class="field"><label>Category</label><select name="category"><?= opt(['News', 'Achievement', 'Admissions', 'Event', 'Notice'], $post['category'] ?? 'News') ?></select></div>
  <div class="field"><label>Status</label><select name="status"><?= opt(['Draft', 'Published'], $post['status'] ?? 'Draft') ?></select></div></div>
  <div class="field"><label>Summary <span class="hint">shown on the news list</span></label><input name="summary" maxlength="300" value="<?= e($post['summary'] ?? '') ?>"></div>
  <div class="field"><label class="req">Body</label><textarea name="body" rows="10" required><?= e($post['body'] ?? '') ?></textarea><span class="hint">Plain text. Blank lines start new paragraphs. Do not publish pupils’ full names or photos without parental consent (Data Protection Act, 2012 — Act 843).</span></div>
  <div class="row"><button class="btn pri">Save post</button><a class="btn" href="<?= url('app/website') ?>">Cancel</a></div>
</form>
<?php if ($post): ?><form method="post" action="<?= url('app/website/' . $post['id']) ?>" data-confirm="Delete this post?" style="margin:-8px 0 16px"><?= csrf_field() ?><input type="hidden" name="do" value="delete_post"><button class="btn sm bad">Delete post</button></form><?php endif; ?>
<?php endif; ?>

<?php if ($tab === 'posts'): ?>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Title</th><th>Category</th><th>Published</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($posts as $p): ?><tr><td><a href="<?= url('app/website/' . $p['id']) ?>"><?= e($p['title']) ?></a></td><td class="small"><?= e($p['category']) ?></td><td class="small"><?= $p['published_at'] ? fdate($p['published_at']) : '—' ?></td><td><?= pill($p['status']) ?></td><td><?php if ($p['status'] === 'Published'): ?><a class="btn sm" href="<?= url('news/' . $p['slug']) ?>" target="_blank" rel="noopener">View ↗</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$posts): ?><tr><td colspan="5" class="empty">No posts yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php else: ?>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>From</th><th>Topic</th><th>Message</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($enquiries as $q): ?><tr><td class="nowrap small"><?= fdt($q['created_at']) ?></td><td><?= e($q['name']) ?><br><span class="small"><?= e(phone_fmt($q['phone'] ?? '')) ?> <?= e($q['email'] ?? '') ?></span></td><td class="small"><?= e($q['topic']) ?></td><td class="small" style="max-width:420px"><?= nl2br(e($q['message'])) ?></td><td><?= pill($q['status']) ?></td>
<td><form method="post" action="<?= url('app/website/' . $q['id'] . '?tab=enquiries') ?>" class="row" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="do" value="enquiry"><select name="status" style="width:auto" aria-label="Status"><?= opt(['New', 'Answered', 'Closed'], $q['status']) ?></select><button class="btn sm">Save</button></form></td></tr><?php endforeach; ?>
<?php if (!$enquiries): ?><tr><td colspan="6" class="empty">No enquiries.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; ?>
