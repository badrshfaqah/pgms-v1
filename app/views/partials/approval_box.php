<?php /** @var ?array $appr */ if (!$appr) return;
$acts = DB::all('SELECT * FROM approval_actions WHERE approval_id = ? ORDER BY step_order, id', [$appr['id']]); ?>
<div class="card"><div class="card-h"><h3><?= icon('check') ?> <?= _t('مسار الاعتماد', 'Approval trail') ?></h3><?= badge('approval_status', $appr['status']) ?></div>
<div class="card-b">
  <ul class="timeline">
    <li><div><b><?= _t('تقديم', 'Submitted') ?></b> – <?= h(user_name((int) $appr['submitted_by'])) ?></div><div class="t"><?= fmt_dt($appr['submitted_at']) ?></div></li>
    <?php foreach ($acts as $a): ?>
      <li><div><b><?= h($a['step_name']) ?></b> – <?= h(user_name((int) $a['approver_id'])) ?> <?= badge('approval_status', $a['status']) ?><?php if ($a['acted_by'] && (int) $a['acted_by'] !== (int) $a['approver_id']): ?> <small>(<?= _t('بالتفويض عن طريق', 'by delegate') ?> <?= h(user_name((int) $a['acted_by'])) ?>)</small><?php endif; ?></div>
      <?php if ($a['comment']): ?><div class="muted">“<?= h($a['comment']) ?>”</div><?php endif; ?>
      <div class="t"><?= $a['acted_at'] ? fmt_dt($a['acted_at']) : ($a['due_at'] ? _t('المهلة: ', 'Due: ') . fmt_dt($a['due_at']) : '') ?></div></li>
    <?php endforeach; ?>
  </ul>
  <?php $mine = array_filter($acts, fn($a) => Workflow::canAct($a, uid())); if ($mine): $a = reset($mine); ?>
    <a class="btn primary" href="<?= url('approvals/view', ['id' => $appr['id']]) ?>"><?= _t('اتخاذ القرار', 'Decide') ?></a>
  <?php endif; ?>
</div></div>
