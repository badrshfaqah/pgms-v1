<?php include APP . '/views/partials/project_header.php'; $pid = (int) $p['id']; ?>
<div class="ph"><h1><?= $d['id'] ? _t('رفع إصدار جديد', 'Upload new version') . ': ' . h($d['title']) : _t('رفع مستند', 'Upload document') ?></h1></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('documents/upload') ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="project_id" value="<?= $pid ?>">
<div class="form-grid">
  <?php if (!$d['id']): ?>
  <div class="fg full"><label><?= _t('عنوان المستند', 'Title') ?></label><input type="text" name="title" placeholder="<?= h(_t('اسم الملف افتراضيًا', 'Defaults to file name')) ?>"></div>
  <div class="fg"><label><?= _t('التصنيف', 'Category') ?></label><select name="category_id"><?= select_options(lookup_options('doc_category'), null) ?></select></div>
  <div class="fg"><label><?= _t('مستوى السرية', 'Confidentiality') ?></label><select name="confidentiality"><?= select_options(enum_options('confidentiality'), $d['confidentiality'], false) ?></select></div>
  <div class="fg"><label><?= _t('ربط بـ', 'Link to') ?></label><select name="entity_type"><?= select_options(['deliverable' => _t('مخرج', 'Deliverable'), 'task' => _t('مهمة', 'Task')], $d['entity_type']) ?></select></div>
  <div class="fg"><label><?= _t('العنصر', 'Item') ?></label><select name="entity_id"><?php $o = []; foreach (DB::all('SELECT id, name FROM deliverables WHERE project_id = ?', [$pid]) as $x) $o[$x['id']] = '▸ ' . $x['name']; if ($d['entity_type'] === 'task') { $o = []; foreach (DB::all('SELECT id, name FROM tasks WHERE project_id = ?', [$pid]) as $x) $o[$x['id']] = $x['name']; } echo select_options($o, $d['entity_id']); ?></select></div>
  <?php endif; ?>
  <div class="fg full"><label><?= _t('الملف', 'File') ?> <span class="req">*</span></label><input type="file" name="file" required><div class="help"><?= _t('الحد الأقصى', 'Max') ?> <?= (int) setting('upload_max_mb', 20) ?>MB · <?= implode(', ', Upload::ALLOWED) ?></div></div>
  <div class="fg full"><label><?= _t('ملاحظات الإصدار', 'Version notes') ?></label><input type="text" name="notes"></div>
</div><div class="form-actions"><button class="btn primary"><?= icon('download') ?><?= _t('رفع', 'Upload') ?></button></div></form></div></div>
