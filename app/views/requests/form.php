<div class="ph"><h1><?= $r['id'] ? _t('تعديل طلب مشروع', 'Edit request') : _t('طلب مشروع جديد', 'New project request') ?></h1></div>
<form method="post" action="<?= url('requests/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
<div class="card"><div class="card-h"><h3><?= _t('بيانات الطلب', 'Request data') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg full"><label><?= _t('عنوان المشروع المقترح', 'Proposed project title') ?> <span class="req">*</span></label><input type="text" name="title" value="<?= h($r['title'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('الجهة الطالبة', 'Requesting unit') ?></label><select name="unit_id"><?= select_options(units_options(), $r['unit_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('نوع المشروع', 'Project type') ?></label><select name="category_id"><?= select_options(lookup_options('project_category'), $r['category_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الهدف الاستراتيجي المرتبط', 'Strategic objective') ?></label><select name="objective_id"><?= select_options(CrudDefs::options('objectives'), $r['objective_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الجهة المستفيدة', 'Beneficiary') ?></label><input type="text" name="beneficiary" value="<?= h($r['beneficiary'] ?? '') ?>"></div>
  <div class="fg full"><label><?= _t('أهداف المشروع', 'Objectives') ?> <span class="req">*</span></label><textarea name="objectives" required><?= h($r['objectives'] ?? '') ?></textarea></div>
  <div class="fg full"><label><?= _t('المبررات والحاجة', 'Justification') ?> <span class="req">*</span></label><textarea name="justification" required><?= h($r['justification'] ?? '') ?></textarea></div>
  <div class="fg full"><label><?= _t('النطاق المبدئي', 'Initial scope') ?></label><textarea name="scope"><?= h($r['scope'] ?? '') ?></textarea></div>
  <div class="fg"><label><?= _t('الميزانية التقديرية (ر.س)', 'Estimated budget (SAR)') ?></label><input type="number" step="0.01" name="est_budget" value="<?= h($r['est_budget'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('المدة المتوقعة (أشهر)', 'Expected duration (months)') ?></label><input type="number" name="est_duration_months" value="<?= h($r['est_duration_months'] ?? '') ?>"></div>
  <div class="fg full"><label><?= _t('الأثر المؤسسي المتوقع', 'Expected impact') ?></label><textarea name="impact"><?= h($r['impact'] ?? '') ?></textarea></div>
</div>
<div class="form-actions"><button class="btn"><?= _t('حفظ كمسودة', 'Save draft') ?></button><button class="btn primary" name="submit_now" value="1"><?= icon('check') ?><?= _t('حفظ وتقديم للاعتماد', 'Save & submit') ?></button><a class="btn" href="<?= url('requests/index') ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
</div></div></form>
