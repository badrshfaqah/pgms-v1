<?php if ($p) { $tab = 'reports'; include APP . '/views/partials/project_header.php'; }
$editable = in_array($r['status'], ['draft', 'returned'], true) && can('reports.generate', $r['project_id'] ? (int) $r['project_id'] : null); ?>
<div class="ph"><div><h1><?= h($r['title']) ?> <?= badge('report_status', $r['status']) ?></h1><div class="sub"><span class="frozen"><?= icon('shield') ?> <?= _t('لقطة مجمدة بتاريخ', 'Frozen snapshot') ?> <?= fmt_dt($r['generated_at']) ?></span></div></div>
<div class="ph-actions">
  <?php if ($editable): ?><a class="btn" href="#" data-toggle="#narr"><?= icon('edit') ?><?= _t('تحرير النص', 'Edit narrative') ?></a>
    <form method="post" action="<?= url('reports/submit', ['id' => $r['id']]) ?>" class="inline"><?= csrf_field() ?><button class="btn primary"><?= icon('check') ?><?= _t('إرسال للاعتماد', 'Submit') ?></button></form>
    <?php if ($r['status'] === 'draft'): ?><form method="post" action="<?= url('reports/delete', ['id' => $r['id']]) ?>" class="inline" data-confirm="<?= h(_t('حذف المسودة؟', 'Delete draft?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?></button></form><?php endif; ?>
  <?php endif; ?>
  <a class="btn" href="<?= url('reports/print', ['id' => $r['id']]) ?>" target="_blank"><?= icon('print') ?><?= _t('طباعة / PDF', 'Print / PDF') ?></a>
  <a class="btn" href="<?= url('reports/csv', ['id' => $r['id']]) ?>"><?= icon('download') ?>CSV / Excel</a>
</div></div>
<?php if ($editable): ?><div class="card" id="narr" style="display:none"><div class="card-b"><form method="post" action="<?= url('reports/narrative', ['id' => $r['id']]) ?>"><?= csrf_field() ?><div class="form-grid">
  <div class="fg full"><label><?= _t('الإنجازات خلال الفترة', 'Achievements') ?></label><textarea name="achievements" rows="5"><?= h($r['achievements']) ?></textarea></div>
  <div class="fg full"><label><?= _t('الأعمال المخططة للفترة القادمة', 'Next period') ?></label><textarea name="next_period" rows="5"><?= h($r['next_period']) ?></textarea></div>
  <div class="fg full"><label><?= _t('القرارات المطلوبة', 'Decisions required') ?></label><textarea name="decisions_required"><?= h($r['decisions_required']) ?></textarea></div>
  <div class="fg full"><label><?= _t('ملاحظات', 'Notes') ?></label><textarea name="notes"><?= h($r['notes']) ?></textarea></div></div>
  <div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button></div></form></div></div><?php endif; ?>
<div class="grid g21"><div class="report-doc"><?php include APP . '/views/reports/render.php'; ?></div><div><?php include APP . '/views/partials/approval_box.php'; ?></div></div>
