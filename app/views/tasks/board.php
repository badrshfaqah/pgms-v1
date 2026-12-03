<?php
if ($p) include APP . '/views/partials/project_header.php';
$base = $mine ? ['r' => 'my/tasks'] : ['r' => 'tasks/board', 'project_id' => $p['id']];
$q = fn($extra) => 'index.php?' . http_build_query(array_merge($base, array_filter(['status' => req('status'), 'assignee_id' => req('assignee_id'), 'late' => req('late'), 'view' => $view]), $extra));
$today = DB::today();
?>
<div class="ph"><div><h1><?= $mine ? _t('مهامي', 'My tasks') : _t('المهام', 'Tasks') ?></h1><div class="sub"><?= count($tasks) ?> <?= _t('مهمة', 'tasks') ?></div></div>
<div class="ph-actions">
  <a class="btn <?= $view === 'list' ? 'primary' : '' ?>" href="<?= $q(['view' => 'list']) ?>"><?= _t('قائمة', 'List') ?></a>
  <a class="btn <?= $view === 'kanban' ? 'primary' : '' ?>" href="<?= $q(['view' => 'kanban']) ?>">Kanban</a>
  <a class="btn <?= $view === 'calendar' ? 'primary' : '' ?>" href="<?= $q(['view' => 'calendar']) ?>"><?= _t('تقويم', 'Calendar') ?></a>
  <?php if ($p && can('plan.edit', (int) $p['id'])): ?><a class="btn gold" href="<?= url('tasks/form', ['project_id' => $p['id']]) ?>"><?= icon('plus') ?><?= _t('مهمة', 'Task') ?></a><?php endif; ?>
</div></div>
<form class="filters" method="get"><?php foreach ($base as $k => $v): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>"><?php endforeach; ?><input type="hidden" name="view" value="<?= h($view) ?>">
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status" class="autosubmit"><?= select_options(enum_options('task_status'), req('status'), true, _t('الكل', 'All')) ?></select></div>
  <?php if (!$mine): ?><div class="fg"><label><?= _t('المكلَّف', 'Assignee') ?></label><select name="assignee_id" class="autosubmit"><?= select_options(users_options(), req('assignee_id'), true, _t('الكل', 'All')) ?></select></div><?php endif; ?>
  <div class="fg"><label>&nbsp;</label><label class="chk"><input type="checkbox" name="late" value="1" class="autosubmit" <?= req('late') ? 'checked' : '' ?>> <?= _t('المتأخرة فقط', 'Overdue only') ?></label></div>
</form>
<?php if ($view === 'kanban'): $cols = enum_options('task_status'); ?>
<div class="kanban" data-url="<?= url('tasks/move') ?>">
  <?php foreach ($cols as $s => $label): $items = array_filter($tasks, fn($t) => $t['status'] === $s); ?>
  <div class="kcol" data-status="<?= h($s) ?>"><h4><?= h($label) ?> <span class="badge b-<?= Lang::enumColor('task_status', $s) ?> n"><?= count($items) ?></span></h4>
    <?php foreach ($items as $t): ?><div class="kcard" draggable="<?= TasksController::canUpdate($t) ? 'true' : 'false' ?>" data-id="<?= $t['id'] ?>"><a href="<?= url('tasks/view', ['id' => $t['id']]) ?>"><?= h($t['name']) ?></a>
      <?php if ($mine): ?><div class="muted" style="font-size:11px"><?= h($t['pcode']) ?></div><?php endif; ?>
      <div style="margin-top:6px"><?= progress_bar($t['progress']) ?></div>
      <div class="m"><span><?= h(user_name((int) $t['assignee_id'])) ?></span><span style="<?= $t['end_date'] && $t['end_date'] < $today && $t['status'] !== 'done' ? 'color:var(--red);font-weight:700' : '' ?>"><?= fmt_date($t['end_date']) ?></span></div></div><?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php elseif ($view === 'calendar'):
  $first = strtotime($month . '-01'); $startDow = (int) date('w', $first); $days = (int) date('t', $first);
  $byDay = []; foreach ($tasks as $t) if ($t['end_date'] && substr($t['end_date'], 0, 7) === $month) $byDay[(int) substr($t['end_date'], 8, 2)][] = $t;
  $prev = date('Y-m', strtotime('-1 month', $first)); $next = date('Y-m', strtotime('+1 month', $first));
  $dn = lang() === 'ar' ? ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'] : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
?>
<div class="card"><div class="card-h"><a class="btn sm" href="<?= $q(['month' => $prev]) ?>">‹ <?= $prev ?></a><h3><?= $month ?> – <?= _t('مواعيد استحقاق المهام', 'Task due dates') ?></h3><a class="btn sm" href="<?= $q(['month' => $next]) ?>"><?= $next ?> ›</a></div><div class="card-b">
<div class="cal"><?php foreach ($dn as $d): ?><div class="hd"><?= $d ?></div><?php endforeach; ?>
<?php for ($i = 0; $i < $startDow; $i++): ?><div class="d other"></div><?php endfor; ?>
<?php for ($d = 1; $d <= $days; $d++): $date = sprintf('%s-%02d', $month, $d); ?><div class="d <?= $date === $today ? 'today' : '' ?>"><div class="dn"><?= $d ?></div>
<?php foreach ($byDay[$d] ?? [] as $t): ?><a class="ev <?= $t['status'] !== 'done' && $date < $today ? 'late' : '' ?>" href="<?= url('tasks/view', ['id' => $t['id']]) ?>" title="<?= h($t['name']) ?>"><?= h($t['name']) ?></a><?php endforeach; ?></div><?php endfor; ?>
</div></div></div>
<?php else: ?>
<div class="card"><div class="card-b p0 tbl-wrap"><table class="tbl">
<thead><tr><th><?= _t('المهمة', 'Task') ?></th><?php if ($mine): ?><th><?= _t('المشروع', 'Project') ?></th><?php else: ?><th><?= _t('المكلَّف', 'Assignee') ?></th><?php endif; ?><th><?= _t('الأولوية', 'Priority') ?></th><th><?= _t('الحالة', 'Status') ?></th><th><?= _t('الإنجاز', 'Progress') ?></th><th><?= _t('البداية', 'Start') ?></th><th><?= _t('الاستحقاق', 'Due') ?></th></tr></thead><tbody>
<?php foreach ($tasks as $t): ?><tr><td><a href="<?= url('tasks/view', ['id' => $t['id']]) ?>"><?= h($t['name']) ?></a></td><td><small><?= $mine ? h($t['pcode'] . ' – ' . (lang() === 'en' && $t['pname_en'] ? $t['pname_en'] : $t['pname'])) : h(user_name((int) $t['assignee_id'])) ?></small></td><td><?= badge('priority', $t['priority']) ?></td><td><?= badge('task_status', $t['status']) ?></td><td style="min-width:130px"><?= progress_bar($t['progress']) ?></td><td><?= fmt_date($t['start_date']) ?></td><td style="<?= $t['end_date'] && $t['end_date'] < $today && $t['status'] !== 'done' ? 'color:var(--red);font-weight:700' : '' ?>"><?= fmt_date($t['end_date']) ?></td></tr><?php endforeach; ?>
<?php if (!$tasks): ?><tr><td colspan="7" class="empty"><?= _t('لا توجد مهام', 'No tasks') ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php endif; ?>
