<?php include APP . '/views/partials/project_header.php';
$popts = []; foreach ($parents as $x) $popts[$x['id']] = trim(($x['wbs_code'] ? $x['wbs_code'] . ' ' : '') . $x['name']);
$dopts = []; foreach (DB::all('SELECT id, name FROM deliverables WHERE project_id = ? ORDER BY milestone_id, sort', [$p['id']]) as $x) $dopts[$x['id']] = $x['name'];
$topts = array_column(DB::all('SELECT id, name FROM project_teams WHERE project_id = ?', [$p['id']]), 'name', 'id');
?>
<div class="ph"><h1><?= $t['id'] ? _t('تعديل مهمة', 'Edit task') : _t('مهمة جديدة', 'New task') ?></h1>
<?php if ($t['id']): ?><form method="post" action="<?= url('tasks/delete', ['id' => $t['id']]) ?>" data-confirm="<?= h(_t('حذف المهمة؟', 'Delete task?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?><?= _t('حذف', 'Delete') ?></button></form><?php endif; ?></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('tasks/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
<div class="form-grid">
  <div class="fg full"><label><?= _t('اسم المهمة', 'Task name') ?> <span class="req">*</span></label><input type="text" name="name" value="<?= h($t['name'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('المهمة الرئيسية (WBS)', 'Parent task') ?></label><select name="parent_id"><?= select_options($popts, $t['parent_id']) ?></select></div>
  <div class="fg"><label><?= _t('رمز WBS', 'WBS code') ?></label><input type="text" name="wbs_code" value="<?= h($t['wbs_code'] ?? '') ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('المخرج المرتبط', 'Linked deliverable') ?></label><select name="deliverable_id"><?= select_options($dopts, $t['deliverable_id']) ?></select><div class="help"><?= _t('ربط المهمة بمخرج يجعل إنجازها يُحتسب في المخرج', 'Linking makes the task drive the deliverable progress') ?></div></div>
  <div class="fg"><label><?= _t('المكلَّف', 'Assignee') ?></label><select name="assignee_id"><?= select_options(users_options(), $t['assignee_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('فريق العمل', 'Team') ?></label><select name="team_id"><?= select_options($topts, $t['team_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الأولوية', 'Priority') ?></label><select name="priority"><?= select_options(enum_options('priority'), $t['priority'], false) ?></select></div>
  <div class="fg"><label><?= _t('البداية', 'Start') ?></label><input type="date" name="start_date" value="<?= h($t['start_date'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('النهاية', 'End') ?></label><input type="date" name="end_date" value="<?= h($t['end_date'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('الوزن', 'Weight') ?></label><input type="number" step="0.01" name="weight" value="<?= h($t['weight']) ?>"></div>
  <div class="fg"><label><?= _t('نسبة الإنجاز', 'Progress %') ?></label><input type="number" min="0" max="100" name="progress" value="<?= h($t['progress']) ?>"></div>
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('task_status'), $t['status'], false) ?></select></div>
  <div class="fg"><label><?= _t('الجهد المقدّر (ساعات)', 'Estimated hours') ?></label><input type="number" step="0.5" name="est_hours" value="<?= h($t['est_hours'] ?? 0) ?>"></div>
  <div class="fg"><label><?= _t('الترتيب', 'Order') ?></label><input type="number" name="sort" value="<?= (int) ($t['sort'] ?? 0) ?>"></div>
  <div class="fg"><label><?= _t('تعتمد على (نهاية ← بداية)', 'Depends on (FS)') ?></label><select name="deps[]" multiple><?= select_options($popts, $deps, false) ?></select></div>
  <div class="fg full"><label><?= _t('الوصف', 'Description') ?></label><textarea name="description"><?= h($t['description'] ?? '') ?></textarea></div>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><button class="btn" name="back" value="plan"><?= _t('حفظ والعودة للخطة', 'Save & back to plan') ?></button><a class="btn" href="<?= url('projects/plan', ['id' => $p['id']]) ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
</form></div></div>
