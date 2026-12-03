<div class="ph"><div><h1><?= _t('الاعتمادات الإلكترونية', 'Electronic approvals') ?></h1><div class="sub"><?= _t('اعتمادات متسلسلة ومتوازية مع التفويض والإعادة للتعديل والتصعيد التلقائي', 'Sequential & parallel approvals with delegation, return and escalation') ?></div></div></div>
<div class="tabs">
  <a href="<?= url('approvals/index', ['tab' => 'mine']) ?>" class="<?= $tab === 'mine' ? 'on' : '' ?>"><?= _t('بانتظار قراري', 'Awaiting me') ?></a>
  <a href="<?= url('approvals/index', ['tab' => 'submitted']) ?>" class="<?= $tab === 'submitted' ? 'on' : '' ?>"><?= _t('طلباتي المقدمة', 'My submissions') ?></a>
  <a href="<?= url('approvals/index', ['tab' => 'done']) ?>" class="<?= $tab === 'done' ? 'on' : '' ?>"><?= _t('قرارات اتخذتها', 'Decided by me') ?></a>
  <?php if (can('approvals.override')): ?><a href="<?= url('approvals/index', ['tab' => 'all']) ?>" class="<?= $tab === 'all' ? 'on' : '' ?>"><?= _t('جميع الاعتمادات', 'All approvals') ?></a><?php endif; ?>
</div>
<div class="card"><div class="card-b p0 tbl-wrap"><table class="tbl">
<thead><tr><th><?= _t('الموضوع', 'Subject') ?></th><th><?= _t('النوع', 'Type') ?></th><th><?= _t('مقدم الطلب', 'Submitted by') ?></th><th><?= _t('التاريخ', 'Date') ?></th><th><?= _t('الخطوة الحالية', 'Current step') ?></th><th><?= _t('الحالة', 'Status') ?></th></tr></thead><tbody>
<?php foreach ($rows as $a): $cur = $a['status'] === 'pending' ? DB::row("SELECT step_name, MIN(due_at) due FROM approval_actions WHERE approval_id = ? AND status = 'pending' GROUP BY step_name", [$a['id']]) : null; ?>
<tr><td><a href="<?= url('approvals/view', ['id' => $a['id']]) ?>"><b><?= h($a['title']) ?></b></a></td><td><span class="tag"><?= st('entity_type', $a['entity_type']) ?></span></td><td><small><?= h(user_name((int) $a['submitted_by'])) ?></small></td><td><small><?= fmt_dt($a['submitted_at']) ?></small></td>
<td><small><?= h($cur['step_name'] ?? '—') ?></small><?= $cur && $cur['due'] && $cur['due'] < DB::now() ? ' <span class="badge b-red">' . _t('تجاوز المهلة', 'Overdue') . '</span>' : '' ?></td><td><?= badge('approval_status', $a['status']) ?></td></tr>
<?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6" class="empty"><?= _t('لا توجد عناصر', 'Nothing here') ?></td></tr><?php endif; ?>
</tbody></table></div></div>
