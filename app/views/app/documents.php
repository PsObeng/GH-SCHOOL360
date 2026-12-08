<?php /* Documents — the specification's Pages.documents: one register of admission documents, policies, certificates and staff files. */ ?>
<div class="phead"><h1>Document management</h1><p class="sub">Admission documents, policies, certificates and staff files. Versioned; access to downloads is logged.</p></div>
<form class="filters" method="get">
  <div class="field"><label for="dq">Search</label><input id="dq" type="search" name="q" value="<?= e($q) ?>" placeholder="Document, reference or person"></div>
  <div class="field"><label for="dc">Category</label><select id="dc" name="category" data-autosubmit><?= opt(DOC_CATEGORIES, $cat, 'id', 'name', 'All categories') ?></select></div>
  <button class="btn">Search</button>
</form>
<?= doc_table($docs) ?>
<?php if (can('doc.edit')) echo edit_dialog('dlg-doc', 'Add document', doc_dialog('', null, ['staff' => rows("SELECT id, CONCAT(title, ' ', first_name, ' ', last_name) name FROM staff WHERE status='Active' ORDER BY first_name")]), url('app/documents'), 'Save document', '', 'enctype="multipart/form-data"', '＋ Add document'); ?>
