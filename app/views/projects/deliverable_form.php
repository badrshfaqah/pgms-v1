<?php include APP . '/views/partials/project_header.php'; ?>
<div class="ph"><h1><?= $d['id'] ? _t('تعديل مخرج', 'Edit deliverable') : _t('مخرج جديد', 'New deliverable') ?></h1></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('deliverables/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
<div class="form-grid">
  <div class="fg full"><label><?= _t('اسم المخرج', 'Deliverable name') ?> <span class="req">*</span></label><input type="text" name="name" value="<?= h($d['name'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('المعلم', 'Milestone') ?></label><select name="milestone_id"><?= select_options(CrudDefs::options('milestones', (int) $p['id']), $d['milestone_id']) ?></select></div>
  <div class="fg"><label><?= _t('الوزن داخل المعلم', 'Weight within milestone') ?></label><input type="number" step="0.01" name="weight" value="<?= h($d['weight']) ?>"></div>
  <div class="fg"><label><?= _t('المسؤول عن الإنجاز', 'Owner') ?></label><select name="owner_id"><?= select_options(users_options(), $d['owner_id']) ?></select></div>
  <div class="fg"><label><?= _t('الجهة المستفيدة', 'Beneficiary unit') ?></label><select name="beneficiary_unit_id"><?= select_options(units_options(), $d['beneficiary_unit_id']) ?></select></div>
  <div class="fg"><label><?= _t('تاريخ البداية', 'Start') ?></label><input type="date" name="start_date" value="<?= h($d['start_date'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('تاريخ الاستحقاق', 'Due date') ?> <span class="req">*</span></label><input type="date" name="due_date" value="<?= h($d['due_date'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('نسبة الإنجاز اليدوية', 'Manual progress %') ?></label><input type="number" min="0" max="100" name="progress_manual" value="<?= h($d['progress_manual'] ?? 0) ?>"><div class="help"><?= _t('تُستخدم فقط إذا لم ترتبط بالمخرج مهام؛ وإلا تُحتسب من المهام.', 'Used only when no tasks are linked.') ?></div></div>
  <div class="fg"><label><?= _t('الترتيب', 'Order') ?></label><input type="number" name="sort" value="<?= (int) $d['sort'] ?>"></div>
  <div class="fg full"><label><?= _t('معايير القبول', 'Acceptance criteria') ?></label><textarea name="acceptance_criteria"><?= h($d['acceptance_criteria'] ?? '') ?></textarea></div>
  <div class="fg full"><label><?= _t('الوصف', 'Description') ?></label><textarea name="description"><?= h($d['description'] ?? '') ?></textarea></div>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><a class="btn" href="<?= url('projects/milestones', ['id' => $p['id']]) ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
</form></div></div>
