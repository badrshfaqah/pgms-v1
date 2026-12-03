<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id']; $canSubmit = can('deliverables.submit', $pid) && in_array($d['status'], ['not_started', 'in_progress', 'returned', 'rejected'], true);
?>
<div class="ph"><div><div class="crumbs"><a href="<?= url('projects/milestones', ['id' => $pid]) ?>"><?= _t('المعالم والمخرجات', 'Milestones & deliverables') ?></a><?= $ms ? ' / ◆ ' . h($ms['name']) : '' ?></div><h1><?= h($d['name']) ?> <?= badge('dlv_status', $d['status']) ?></h1></div>
<div class="ph-actions"><?php if (can('plan.edit', $pid)): ?><a class="btn" href="<?= url('deliverables/form', ['id' => $d['id']]) ?>"><?= icon('edit') ?><?= _t('تعديل', 'Edit') ?></a><?php endif; ?>
<?php if (can('documents.manage', $pid)): ?><a class="btn" href="<?= url('documents/form', ['project_id' => $pid, 'entity_type' => 'deliverable', 'entity_id' => $d['id']]) ?>"><?= icon('file') ?><?= _t('إرفاق مستند تسليم', 'Attach handover document') ?></a><?php endif; ?>
<?php if (can('plan.edit', $pid) && !in_array($d['status'], ['submitted', 'accepted'], true)): ?><form method="post" action="<?= url('deliverables/delete', ['id' => $d['id']]) ?>" class="inline" data-confirm="<?= h(_t('حذف المخرج؟', 'Delete?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?></button></form><?php endif; ?></div></div>
<div class="grid g21">
<div>
  <div class="card"><div class="card-b"><div class="grid g3 mb">
    <div class="kpi"><div class="lbl"><?= _t('الإنجاز الفعلي', 'Actual') ?></div><div class="val"><?= fmt_pct($d['progress_actual']) ?></div></div>
    <div class="kpi k-blue"><div class="lbl"><?= _t('المخطط حتى اليوم', 'Planned to date') ?></div><div class="val"><?= fmt_pct($d['progress_planned']) ?></div></div>
    <div class="kpi k-green"><div class="lbl"><?= _t('المعتمد (القبول)', 'Approved (accepted)') ?></div><div class="val"><?= $d['status'] === 'accepted' ? '100%' : '0%' ?></div></div>
  </div>
  <dl class="dl">
    <dt><?= _t('المعلم', 'Milestone') ?></dt><dd><?= $ms ? h($ms['name']) : '—' ?></dd>
    <dt><?= _t('الوزن', 'Weight') ?></dt><dd><?= fmt_num($d['weight'], 1) ?></dd>
    <dt><?= _t('المسؤول', 'Owner') ?></dt><dd><?= h(user_name((int) $d['owner_id'])) ?></dd>
    <dt><?= _t('الجهة المستفيدة', 'Beneficiary') ?></dt><dd><?= h(unit_name($d['beneficiary_unit_id'])) ?></dd>
    <dt><?= _t('الفترة', 'Period') ?></dt><dd><?= fmt_date($d['start_date']) ?> → <?= fmt_date($d['due_date']) ?></dd>
    <dt><?= _t('تاريخ التسليم', 'Delivered') ?></dt><dd><?= fmt_dt($d['delivered_at']) ?></dd>
    <dt><?= _t('تاريخ القبول', 'Accepted') ?></dt><dd><?= fmt_dt($d['accepted_at']) ?></dd>
    <dt><?= _t('معايير القبول', 'Acceptance criteria') ?></dt><dd><?= h($d['acceptance_criteria'] ?: '—') ?></dd>
    <dt><?= _t('الوصف', 'Description') ?></dt><dd><?= h($d['description'] ?: '—') ?></dd>
  </dl></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('المهام المرتبطة (يُحتسب منها الإنجاز)', 'Linked tasks (drive progress)') ?></h3><?php if (can('plan.edit', $pid)): ?><a class="btn sm" href="<?= url('tasks/form', ['project_id' => $pid, 'deliverable_id' => $d['id']]) ?>"><?= icon('plus') ?><?= _t('مهمة', 'Task') ?></a><?php endif; ?></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach ($tasks as $t): ?><tr><td><a href="<?= url('tasks/view', ['id' => $t['id']]) ?>"><?= h($t['name']) ?></a></td><td><?= h(user_name((int) $t['assignee_id'])) ?></td><td><?= badge('task_status', $t['status']) ?></td><td style="min-width:120px"><?= progress_bar($t['progress']) ?></td><td><?= fmt_date($t['end_date']) ?></td></tr><?php endforeach; ?>
    <?php if (!$tasks): ?><tr><td class="empty"><?= _t('لا توجد مهام مرتبطة – يُستخدم الإنجاز اليدوي.', 'No linked tasks – manual progress is used.') ?>
      <?php if (can('deliverables.submit', $pid) && $d['status'] !== 'accepted'): ?><form method="post" action="<?= url('deliverables/progress', ['id' => $d['id']]) ?>" class="filters" style="justify-content:center;margin-top:10px"><?= csrf_field() ?><input type="number" name="progress_manual" min="0" max="100" value="<?= (float) $d['progress_manual'] ?>" style="max-width:100px"><button class="btn sm"><?= _t('تحديث النسبة', 'Update') ?></button></form><?php endif; ?></td></tr><?php endif; ?>
  </table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('مستندات التسليم والإثبات', 'Handover & evidence documents') ?></h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach ($docs as $doc): ?><tr><td><a href="<?= url('documents/download', ['id' => $doc['id']]) ?>"><?= icon('file') ?> <?= h($doc['title']) ?></a></td><td>v<?= (int) $doc['current_version'] ?></td><td><?= fmt_dt($doc['created_at']) ?></td></tr><?php endforeach; ?>
    <?php if (!$docs): ?><tr><td class="empty">—</td></tr><?php endif; ?>
  </table></div></div>
</div>
<div>
  <?php if ($canSubmit): ?><div class="card"><div class="card-h"><h3><?= _t('تسليم المخرج للجهة المستفيدة', 'Hand over to beneficiary') ?></h3></div><div class="card-b">
    <p class="muted" style="font-size:13px"><?= _t('عند التسليم يبدأ مسار القبول الإلكتروني. لن يُعتبر المخرج مقبولًا إلا باعتماد الجهة المستفيدة.', 'Submitting starts the acceptance workflow.') ?></p>
    <form method="post" action="<?= url('deliverables/submit', ['id' => $d['id']]) ?>"><?= csrf_field() ?><div class="fg mb"><textarea name="note" placeholder="<?= h(_t('ملاحظات التسليم', 'Handover notes')) ?>"></textarea></div>
    <?php if (!$docs): ?><label class="chk mb"><input type="checkbox" name="no_docs" value="1"> <?= _t('لا يتطلب مستند تسليم', 'No document required') ?></label><?php endif; ?>
    <button class="btn primary" style="width:100%;justify-content:center"><?= icon('check') ?><?= _t('تسليم وطلب القبول', 'Submit for acceptance') ?></button></form>
  </div></div><?php endif; ?>
  <?php include APP . '/views/partials/approval_box.php'; ?>
  <?php if (count($history) > 1): ?><div class="card"><div class="card-h"><h3><?= _t('محاولات التسليم السابقة', 'Previous submissions') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach (array_slice($history, 1) as $hh): ?><tr><td><?= fmt_dt($hh['submitted_at']) ?></td><td><?= badge('approval_status', $hh['status']) ?></td><td><a href="<?= url('approvals/view', ['id' => $hh['id']]) ?>"><?= _t('عرض', 'View') ?></a></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
</div>
</div>
