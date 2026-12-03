<?php include APP . '/views/partials/project_header.php'; ?>
<div class="ph"><h1><?= _t('سجل التدقيق للمشروع', 'Project audit trail') ?></h1></div>
<div class="card"><div class="card-b p0 tbl-wrap"><table class="tbl compact">
<thead><tr><th><?= _t('الوقت', 'Time') ?></th><th><?= _t('المستخدم', 'User') ?></th><th><?= _t('الإجراء', 'Action') ?></th><th><?= _t('العنصر', 'Entity') ?></th><th><?= _t('التفاصيل', 'Details') ?></th></tr></thead>
<?php foreach ($logs as $l): ?><tr><td><small><?= fmt_dt($l['created_at']) ?></small></td><td><?= h(user_name((int) $l['user_id'])) ?></td><td><code><?= h($l['action']) ?></code></td><td><small><?= h($l['entity_type']) ?> #<?= (int) $l['entity_id'] ?></small></td><td><small class="ltr" style="display:block;max-width:520px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($l['details']) ?></small></td></tr><?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="5" class="empty">—</td></tr><?php endif; ?>
</table></div></div>
