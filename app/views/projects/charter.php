<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id'];
$fields = ['objectives' => _t('أهداف المشروع', 'Objectives'), 'scope' => _t('النطاق', 'Scope'), 'out_of_scope' => _t('خارج النطاق', 'Out of scope'), 'deliverables_summary' => _t('المخرجات الرئيسية', 'Key deliverables'), 'stakeholders' => _t('الأطراف المعنية والمسؤوليات', 'Stakeholders & responsibilities'), 'success_criteria' => _t('معايير النجاح', 'Success criteria'), 'assumptions' => _t('الافتراضات', 'Assumptions'), 'constraints_text' => _t('القيود', 'Constraints'), 'budget_note' => _t('الميزانية والمدة', 'Budget & duration notes')];
$canEdit = can('projects.edit', $pid) && $c['status'] !== 'submitted';
?>
<div class="ph"><div><h1><?= _t('ميثاق المشروع', 'Project charter') ?> <?= badge('charter_status', $c['status']) ?></h1><div class="sub"><?= _t('الإصدار', 'Version') ?> <?= (int) $c['version'] ?><?= $c['approved_at'] ? ' · ' . _t('اعتُمد في', 'approved') . ' ' . fmt_date($c['approved_at']) : '' ?></div></div>
<div class="ph-actions">
  <?php if ($canEdit && !$edit): ?><a class="btn" href="<?= url('projects/charter', ['id' => $pid, 'edit' => 1]) ?>"><?= icon('edit') ?><?= $c['status'] === 'approved' ? _t('تعديل (إصدار جديد)', 'Revise (new version)') : _t('تعديل', 'Edit') ?></a><?php endif; ?>
  <?php if ($canEdit && in_array($c['status'], ['draft', 'returned', 'rejected'], true) && !$edit): ?><form method="post" action="<?= url('projects/charter_submit', ['id' => $pid]) ?>" class="inline" data-confirm="<?= h(_t('إرسال الميثاق للاعتماد؟', 'Submit charter?')) ?>"><?= csrf_field() ?><button class="btn primary"><?= icon('check') ?><?= _t('إرسال للاعتماد', 'Submit for approval') ?></button></form><?php endif; ?>
  <a class="btn" href="#" data-print><?= icon('print') ?><?= _t('طباعة', 'Print') ?></a>
</div></div>
<div class="grid g21">
<div class="card"><div class="card-b">
<?php if ($edit): ?>
  <form method="post" action="<?= url('projects/charter_save', ['id' => $pid]) ?>"><?= csrf_field() ?>
    <?php foreach ($fields as $k => $l): ?><div class="fg mb"><label><?= h($l) ?></label><textarea name="<?= $k ?>"><?= h($c[$k]) ?></textarea></div><?php endforeach; ?>
    <div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><a class="btn" href="<?= url('projects/charter', ['id' => $pid]) ?>"><?= _t('إلغاء', 'Cancel') ?></a></div>
  </form>
<?php else: ?>
  <dl class="dl">
    <dt><?= _t('المشروع', 'Project') ?></dt><dd><?= h(ln($p)) ?> (<?= h($p['code']) ?>)</dd>
    <dt><?= _t('الراعي / المالك / المدير', 'Sponsor / owner / PM') ?></dt><dd><?= h(user_name((int) $p['sponsor_id'])) ?> / <?= h(user_name((int) $p['owner_id'])) ?> / <?= h(user_name((int) $p['manager_id'])) ?></dd>
    <dt><?= _t('المدة', 'Duration') ?></dt><dd><?= fmt_date($p['start_date']) ?> → <?= fmt_date($p['end_date']) ?></dd>
    <dt><?= _t('الميزانية المعتمدة', 'Approved budget') ?></dt><dd><?= fmt_money($p['budget_approved']) ?></dd>
    <?php foreach ($fields as $k => $l): ?><dt><?= h($l) ?></dt><dd><?= $c[$k] ? h($c[$k]) : '<span class="muted">—</span>' ?></dd><?php endforeach; ?>
  </dl>
<?php endif; ?>
</div></div>
<div><?php include APP . '/views/partials/approval_box.php'; ?></div>
</div>
