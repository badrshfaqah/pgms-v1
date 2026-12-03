<div class="ph"><div><h1><?= _t('المشاريع', 'Projects') ?></h1><div class="sub"><?= count($rows) ?> <?= _t('مشروع ضمن نطاق صلاحياتك', 'projects within your scope') ?></div></div>
<div class="ph-actions"><?php if (can('projects.create')): ?><a class="btn primary" href="<?= url('projects/form') ?>"><?= icon('plus') ?><?= _t('مشروع جديد', 'New project') ?></a><?php endif; ?></div></div>
<form class="filters card card-b" method="get"><input type="hidden" name="r" value="projects/index">
  <div class="fg"><label><?= _t('بحث', 'Search') ?></label><input type="text" name="q" value="<?= h(req('q')) ?>"></div>
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('project_status'), req('status'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('المؤشر', 'Health') ?></label><select name="health"><?= select_options(enum_options('health'), req('health'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('التصنيف', 'Category') ?></label><select name="category_id"><?= select_options(lookup_options('project_category'), req('category_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('الجهة', 'Unit') ?></label><select name="unit_id"><?= select_options(units_options(), req('unit_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label><?= _t('المحفظة', 'Portfolio') ?></label><select name="portfolio_id"><?= select_options(CrudDefs::options('portfolios'), req('portfolio_id'), true, _t('الكل', 'All')) ?></select></div>
  <div class="fg"><label>&nbsp;</label><label class="chk"><input type="checkbox" name="mine" value="1" <?= req('mine') ? 'checked' : '' ?>> <?= _t('مشاريعي', 'Mine') ?></label></div>
  <div class="fg"><label>&nbsp;</label><button class="btn"><?= icon('search') ?><?= _t('تصفية', 'Filter') ?></button></div>
</form>
<div class="grid g4 mb">
  <div class="kpi"><div class="lbl"><?= _t('الإنجاز الفعلي المرجّح', 'Weighted actual') ?></div><div class="val"><?= fmt_pct($agg['actual']) ?></div><div class="hint"><?= _t('المخطط', 'Planned') ?> <?= fmt_pct($agg['planned']) ?></div></div>
  <div class="kpi k-green"><div class="lbl"><?= _t('الإنجاز المعتمد', 'Approved') ?></div><div class="val"><?= fmt_pct($agg['approved']) ?></div></div>
  <div class="kpi k-red"><div class="lbl"><?= _t('متعثرة', 'Off track') ?></div><div class="val"><?= count(array_filter($rows, fn($p) => $p['health'] === 'red')) ?></div></div>
  <div class="kpi k-amber"><div class="lbl"><?= _t('تحتاج انتباه', 'At risk') ?></div><div class="val"><?= count(array_filter($rows, fn($p) => $p['health'] === 'amber')) ?></div></div>
</div>
<div class="card"><div class="card-b p0 tbl-wrap">
<?php if (!$rows): ?><div class="empty"><?= _t('لا توجد مشاريع', 'No projects') ?></div><?php else: ?>
<table class="tbl" id="ptbl"><thead><tr><th></th><th><?= _t('المشروع', 'Project') ?></th><th><?= _t('الجهة', 'Unit') ?></th><th><?= _t('مدير المشروع', 'PM') ?></th><th><?= _t('الحالة', 'Status') ?></th><th><?= _t('الإنجاز (فعلي/مخطط)', 'Progress (actual/plan)') ?></th><th class="num"><?= _t('المعتمد', 'Approved') ?></th><th class="num">SPI</th><th class="num"><?= _t('النهاية', 'End') ?></th><th class="num"><?= _t('المتوقع', 'Forecast') ?></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr>
  <td><?= health_dot($p['health']) ?></td>
  <td><a href="<?= url('projects/view', ['id' => $p['id']]) ?>"><b><?= h(ln($p)) ?></b></a><br><small><?= h($p['code']) ?> · <?= h(lookup_name($p['category_id'])) ?><?= $p['is_demo'] ? ' · <span class="badge b-amber">' . _t('افتراضي', 'Demo') . '</span>' : '' ?></small></td>
  <td><small><?= h(unit_name($p['owner_unit_id'])) ?></small></td>
  <td><small><?= h(user_name((int) $p['manager_id'])) ?></small></td>
  <td><?= badge('project_status', $p['status']) ?></td>
  <td style="min-width:170px"><?= progress_bar($p['progress_actual'], $p['progress_planned']) ?></td>
  <td class="num"><?= fmt_pct($p['progress_approved']) ?></td>
  <td class="num" style="color:<?= $p['spi'] !== null && $p['spi'] < 0.9 ? 'var(--red)' : 'inherit' ?>"><?= $p['spi'] !== null ? fmt_num($p['spi'], 2) : '—' ?></td>
  <td class="num"><?= fmt_date($p['end_date']) ?></td>
  <td class="num" style="color:<?= $p['forecast_end'] > $p['end_date'] ? 'var(--red)' : 'inherit' ?>"><?= fmt_date($p['forecast_end']) ?></td>
</tr><?php endforeach; ?></tbody></table><?php endif; ?>
</div></div>
