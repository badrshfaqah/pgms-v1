<form class="filters card card-b no-print" method="get"><input type="hidden" name="r" value="<?= h($_GET['r']) ?>">
  <div class="fg"><label><?= _t('من', 'From') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
  <div class="fg"><label><?= _t('إلى', 'To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
  <div class="fg"><label><?= _t('القطاع / الإدارة', 'Sector / unit') ?></label><select name="unit_id"><?= select_options(units_options(), req('unit_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('المحفظة', 'Portfolio') ?></label><select name="portfolio_id"><?= select_options(CrudDefs::options('portfolios'), req('portfolio_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('التصنيف', 'Category') ?></label><select name="category_id"><?= select_options(lookup_options('project_category'), req('category_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label>&nbsp;</label><label class="chk"><input type="checkbox" name="demo" value="1" <?= req('demo') ? 'checked' : '' ?>> <?= _t('تضمين الافتراضية', 'Include demo') ?></label></div>
  <div class="fg"><label>&nbsp;</label><button class="btn primary"><?= _t('تطبيق', 'Apply') ?></button></div>
</form>
