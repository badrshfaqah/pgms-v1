<?php $id = (int) $p['id']; ?>
<div class="ph"><h1><?= $id ? _t('تعديل المشروع', 'Edit project') : _t('مشروع جديد', 'New project') ?></h1></div>
<form method="post" action="<?= url('projects/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<div class="card"><div class="card-h"><h3><?= _t('البيانات الأساسية', 'Basic data') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('اسم المشروع بالعربية', 'Name (AR)') ?> <span class="req">*</span></label><input type="text" name="name_ar" value="<?= h($p['name_ar'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('اسم المشروع بالإنجليزية', 'Name (EN)') ?></label><input type="text" name="name_en" value="<?= h($p['name_en'] ?? '') ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('الرمز', 'Code') ?></label><input type="text" name="code" value="<?= h($p['code'] ?? '') ?>" placeholder="<?= _t('يُولَّد تلقائيًا', 'Auto') ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('التصنيف', 'Category') ?></label><select name="category_id"><?= select_options(lookup_options('project_category'), $p['category_id'] ?? null) ?></select></div>
  <div class="fg full"><label><?= _t('الوصف', 'Description') ?></label><textarea name="description"><?= h($p['description'] ?? '') ?></textarea></div>
  <div class="fg"><label><?= _t('المحفظة', 'Portfolio') ?></label><select name="portfolio_id"><?= select_options(CrudDefs::options('portfolios'), $p['portfolio_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('البرنامج', 'Program') ?></label><select name="program_id"><?= select_options(CrudDefs::options('programs'), $p['program_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('المشروع الرئيسي (لمشروع فرعي)', 'Parent project') ?></label><select name="parent_id"><?php $opts = []; foreach (DB::all('SELECT id, code, name_ar FROM projects WHERE id <> ? ORDER BY code', [$id]) as $x) $opts[$x['id']] = $x['code'] . ' – ' . $x['name_ar']; echo select_options($opts, $p['parent_id'] ?? null); ?></select></div>
  <div class="fg"><label><?= _t('دورة الحياة', 'Lifecycle') ?></label><select name="template_id"><?php $o = []; foreach (DB::all('SELECT * FROM lifecycle_templates') as $t) $o[$t['id']] = ln($t); echo select_options($o, $p['template_id'] ?? null, false); ?></select></div>
</div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('الحوكمة والمسؤوليات', 'Governance') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('الإدارة المالكة', 'Owning unit') ?></label><select name="owner_unit_id"><?= select_options(units_options(), $p['owner_unit_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الإدارات المشاركة (مشروع مشترك)', 'Participating units') ?></label><select name="units[]" multiple><?= select_options(units_options(), $units, false) ?></select></div>
  <?php $lockKey = $id && !can('members.manage', $id); ?>
  <div class="fg"><label><?= _t('مدير المشروع', 'Project manager') ?></label><select name="manager_id" <?= $lockKey ? 'disabled' : '' ?>><?= select_options(users_options(), $p['manager_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('راعي المشروع', 'Sponsor') ?></label><select name="sponsor_id" <?= $lockKey ? 'disabled' : '' ?>><?= select_options(users_options(), $p['sponsor_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('مالك المشروع (الجهة المستفيدة)', 'Owner (beneficiary)') ?></label><select name="owner_id" <?= $lockKey ? 'disabled' : '' ?>><?= select_options(users_options(), $p['owner_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الأهداف الاستراتيجية المرتبطة', 'Strategic objectives') ?></label><select name="objectives[]" multiple><?= select_options(CrudDefs::options('objectives'), $objs, false) ?></select></div>
</div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('الجدول والميزانية والقياس', 'Schedule, budget & measurement') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('تاريخ البداية', 'Start') ?> <span class="req">*</span></label><input type="date" name="start_date" value="<?= h($p['start_date'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('تاريخ النهاية', 'End') ?> <span class="req">*</span></label><input type="date" name="end_date" value="<?= h($p['end_date'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(array_diff_key(enum_options('project_status'), ['closed' => 1]), $p['status'] ?? 'planning', false) ?></select></div>
  <div class="fg"><label><?= _t('الأولوية', 'Priority') ?></label><select name="priority"><?= select_options(enum_options('priority'), $p['priority'] ?? 'medium', false) ?></select></div>
  <div class="fg"><label><?= _t('الميزانية التقديرية', 'Estimated budget') ?></label><input type="number" step="0.01" name="budget_estimated" value="<?= h($p['budget_estimated'] ?? 0) ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('الميزانية المعتمدة', 'Approved budget') ?></label><input type="number" step="0.01" name="budget_approved" value="<?= h($p['budget_approved'] ?? 0) ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('طريقة احتساب الإنجاز', 'Progress method') ?></label><select name="progress_method"><?= select_options(enum_options('progress_method'), $p['progress_method'] ?? 'milestones', false) ?></select><div class="help"><?= _t('بالمعالم: تُحتسب المهام عبر المخرجات المرتبطة بها فقط لمنع الازدواجية.', 'By milestones: tasks count only through linked deliverables (no double counting).') ?></div></div>
  <div class="fg"><label><?= _t('وزن المشروع في البرنامج/المحفظة', 'Weight in program/portfolio') ?></label><input type="number" step="0.01" name="weight" value="<?= h($p['weight'] ?? 1) ?>" dir="ltr"></div>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><a class="btn" href="<?= $id ? url('projects/view', ['id' => $id]) : url('projects/index') ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
</div></div>
</form>
