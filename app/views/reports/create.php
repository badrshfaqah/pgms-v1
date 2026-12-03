<?php if ($p) { $tab = 'reports'; include APP . '/views/partials/project_header.php'; } ?>
<div class="ph"><div><h1><?= _t('إصدار تقرير', 'Issue a report') ?></h1><div class="sub"><?= _t('يتم احتساب المؤشرات من البيانات الفعلية لحظة الإصدار وتجميدها داخل التقرير.', 'Indicators are computed from live data and frozen in the report.') ?></div></div></div>
<form method="get" class="filters card card-b"><input type="hidden" name="r" value="reports/create"><?php if ($p): ?><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>"><?php endif; ?>
  <div class="fg"><label><?= _t('الدورية', 'Periodicity') ?></label><select name="period_type"><?= select_options(enum_options('period_type'), $ptype, false) ?></select></div>
  <div class="fg"><label><?= _t('تاريخ مرجعي', 'Reference date') ?></label><input type="date" name="ref" value="<?= h($ref) ?>"></div>
  <div class="fg"><label>&nbsp;</label><button class="btn"><?= _t('تحديث الفترة والمسودة', 'Refresh period & draft') ?></button></div>
</form>
<form method="post" action="<?= url('reports/generate') ?>"><?= csrf_field() ?>
<div class="card"><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('نوع التقرير', 'Report type') ?></label>
    <?php if ($p): ?><input type="hidden" name="report_type" value="project"><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>"><div><b><?= st('report_type', 'project') ?></b> – <?= h(ln($p)) ?></div>
    <?php else: ?><select name="report_type"><?= select_options(array_diff_key(enum_options('report_type'), ['project' => 1]), req('type', 'milestones'), false) ?></select><div class="help"><?= _t('لتقرير مشروع منفرد افتح المشروع ثم "إصدار تقرير دوري".', 'For a single-project report, open the project.') ?></div><?php endif; ?>
  </div>
  <div class="fg"><label><?= _t('الدورية', 'Periodicity') ?></label><select name="period_type"><?= select_options(enum_options('period_type'), $ptype, false) ?></select></div>
  <div class="fg"><label><?= _t('من', 'From') ?></label><input type="date" name="period_start" value="<?= h($from) ?>" required></div>
  <div class="fg"><label><?= _t('إلى', 'To') ?></label><input type="date" name="period_end" value="<?= h($to) ?>" required></div>
  <?php if (!$p): ?>
    <div class="fg"><label><?= _t('حصر بمحفظة (اختياري)', 'Limit to portfolio') ?></label><select name="portfolio_id"><?= select_options(CrudDefs::options('portfolios'), null, true, _t('جميع المحافظ', 'All')) ?></select></div>
    <div class="fg"><label><?= _t('حصر بقطاع/إدارة (اختياري)', 'Limit to unit') ?></label><select name="unit_id"><?= select_options(units_options(), null, true, _t('جميع الجهات', 'All')) ?></select></div>
    <div class="fg full"><label class="chk"><input type="checkbox" name="include_demo" value="1"> <?= _t('تضمين البيانات الافتراضية (يُوسم التقرير كتجريبي ولا يُحتسب في الامتثال)', 'Include demo data (report is flagged as demo)') ?></label></div>
  <?php else: ?>
    <div class="fg full"><label><?= _t('الإنجازات خلال الفترة', 'Achievements this period') ?></label><textarea name="achievements" rows="5"><?= h($narr['achievements']) ?></textarea></div>
    <div class="fg full"><label><?= _t('الأعمال المخطط لها خلال الفترة القادمة', 'Planned for next period') ?></label><textarea name="next_period" rows="5"><?= h($narr['next_period']) ?></textarea></div>
    <div class="fg full"><label><?= _t('القرارات المطلوبة', 'Decisions required') ?></label><textarea name="decisions_required"><?= h($narr['decisions_required']) ?></textarea></div>
  <?php endif; ?>
  <div class="fg full"><label><?= _t('ملاحظات', 'Notes') ?></label><textarea name="notes"></textarea></div>
</div>
<div class="form-actions"><button class="btn"><?= _t('إصدار كمسودة', 'Issue as draft') ?></button><button class="btn primary" name="submit_now" value="1"><?= icon('check') ?><?= _t('إصدار وإرسال للاعتماد', 'Issue & submit') ?></button></div>
</div></div></form>
