<div class="ph"><h1><?= $u['id'] ? _t('تعديل وحدة', 'Edit unit') : _t('وحدة جديدة', 'New unit') ?></h1>
<?php if ($u['id']): ?><form method="post" action="<?= url('org/delete', ['id' => $u['id']]) ?>" data-confirm="<?= h(_t('حذف الوحدة؟', 'Delete unit?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?></button></form><?php endif; ?></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('org/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><div class="form-grid">
  <div class="fg"><label><?= _t('الاسم بالعربية', 'Name (AR)') ?> <span class="req">*</span></label><input type="text" name="name_ar" value="<?= h($u['name_ar'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('الاسم بالإنجليزية', 'Name (EN)') ?></label><input type="text" name="name_en" value="<?= h($u['name_en'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('النوع', 'Type') ?></label><select name="type_id"><?php $o = []; foreach (DB::all('SELECT * FROM org_unit_types ORDER BY sort') as $t) $o[$t['id']] = ln($t); echo select_options($o, $u['type_id'] ?? null); ?></select></div>
  <div class="fg"><label><?= _t('تتبع', 'Parent') ?></label><select name="parent_id"><?= select_options(array_diff_key(units_options(), $u['id'] ? array_flip(Cache::unitSubtree((int) $u['id'])) : []), $u['parent_id']) ?></select></div>
  <div class="fg"><label><?= _t('الرمز', 'Code') ?></label><input type="text" name="code" value="<?= h($u['code'] ?? '') ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('المدير', 'Head') ?></label><select name="manager_id"><?= select_options(users_options(), $u['manager_id'] ?? null) ?></select></div>
  <div class="fg"><label><?= _t('الترتيب', 'Order') ?></label><input type="number" name="sort" value="<?= (int) $u['sort'] ?>"></div>
  <div class="fg"><label>&nbsp;</label><label class="chk"><input type="checkbox" name="is_active" value="1" <?= $u['is_active'] ? 'checked' : '' ?>> <?= _t('فعّالة', 'Active') ?></label> &nbsp; <label class="chk"><input type="checkbox" name="is_pmo" value="1" <?= !empty($u['is_pmo']) ? 'checked' : '' ?>> <?= _t('مكتب إدارة مشاريع', 'PMO') ?></label></div>
</div><div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><a class="btn" href="<?= url('org/index') ?>"><?= _t('إلغاء', 'Cancel') ?></a></div></form></div></div>
