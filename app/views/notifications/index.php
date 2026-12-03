<div class="ph"><h1><?= _t('الإشعارات والتنبيهات', 'Notifications') ?></h1><div class="ph-actions"><form method="post" action="<?= url('notifications/read_all') ?>"><?= csrf_field() ?><button class="btn"><?= _t('تعليم الكل كمقروء', 'Mark all read') ?></button></form></div></div>
<div class="card"><div class="card-b p0">
<?php if (!$rows): ?><div class="empty"><?= _t('لا توجد إشعارات', 'No notifications') ?></div><?php endif; ?>
<?php foreach ($rows as $n): ?><div class="notif <?= $n['is_read'] ? '' : 'unread' ?>"><?= icon(in_array($n['type'], ['escalation', 'task_overdue', 'milestone_delayed', 'deliverable_delayed', 'budget', 'risk', 'stale'], true) ? 'alert' : 'bell') ?><div><a class="t" href="<?= url('notifications/open', ['id' => $n['id']]) ?>"><?= h($n['title']) ?></a><div class="muted" style="font-size:12px"><?= h($n['body']) ?> · <?= fmt_dt($n['created_at']) ?></div></div></div><?php endforeach; ?>
</div></div>
