<?php include APP . '/views/partials/project_header.php'; $hasD = $m['id'] && DB::val('SELECT COUNT(*) FROM deliverables WHERE milestone_id = ?', [$m['id']]); ?>
<div class="ph"><h1><?= $m['id'] ? _t('تعديل معلم', 'Edit milestone') : _t('معلم جديد', 'New milestone') ?></h1>
<?php if ($m['id']): ?><form method="post" action="<?= url('milestones/delete', ['id' => $m['id']]) ?>" data-confirm="<?= h(_t('حذف المعلم؟ ستصبح مخرجاته غير مرتبطة.', 'Delete milestone?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?><?= _t('حذف', 'Delete') ?></button></form><?php endif; ?></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('milestones/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
<div class="form-grid">
  <div class="fg full"><label><?= _t('اسم المعلم', 'Milestone name') ?> <span class="req">*</span></label><input type="text" name="name" value="<?= h($m['name'] ?? '') ?>" required></div>
  <div class="fg full"><label><?= _t('الوصف', 'Description') ?></label><textarea name="description"><?= h($m['description'] ?? '') ?></textarea></div>
  <div class="fg"><label><?= _t('الوزن في المشروع', 'Weight in project') ?></label><input type="number" step="0.01" name="weight" value="<?= h($m['weight']) ?>"><div class="help"><?= _t('يُفضّل أن يكون مجموع أوزان المعالم 100', 'Milestone weights should total 100') ?></div></div>
  <div class="fg"><label><?= _t('المسؤول', 'Owner') ?></label><select name="owner_id"><?= select_options(users_options(), $m['owner_id']) ?></select></div>
  <div class="fg"><label><?= _t('تاريخ البداية', 'Start') ?></label><input type="date" name="start_date" value="<?= h($m['start_date'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('تاريخ الإنجاز المخطط', 'Planned date') ?> <span class="req">*</span></label><input type="date" name="planned_date" value="<?= h($m['planned_date'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('الترتيب', 'Order') ?></label><input type="number" name="sort" value="<?= (int) $m['sort'] ?>"></div>
  <?php if (!$hasD): ?><div class="fg"><label>&nbsp;</label><label class="chk"><input type="checkbox" name="achieved" value="1" <?= ($m['status'] ?? '') === 'achieved' ? 'checked' : '' ?>> <?= _t('تحقق المعلم (للمعالم بدون مخرجات فقط)', 'Achieved (only for milestones without deliverables)') ?></label></div><?php endif; ?>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><a class="btn" href="<?= url('projects/milestones', ['id' => $p['id']]) ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
</form></div></div>
