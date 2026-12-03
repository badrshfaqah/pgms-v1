<?php $today = DB::today(); $late = array_filter($tasks, fn($t) => $t['end_date'] && $t['end_date'] < $today); $week = array_filter($tasks, fn($t) => $t['end_date'] && $t['end_date'] >= $today && $t['end_date'] <= date('Y-m-d', strtotime('+7 days'))); ?>
<div class="ph"><div><h1><?= _t('مرحبًا', 'Welcome') ?>، <?= h(user_name(user())) ?></h1><div class="sub"><?= h(user()['job_title'] ?? '') ?> · <?= h(unit_name(user()['unit_id'])) ?> · <?= date('Y-m-d') ?></div></div>
<div class="ph-actions"><a class="btn primary" href="<?= url('requests/form') ?>"><?= icon('plus') ?><?= _t('تقديم طلب مشروع', 'New project request') ?></a></div></div>
<div class="grid g4 mb">
  <a class="kpi" href="<?= url('projects/index', ['mine' => 1]) ?>"><div class="lbl"><?= _t('مشاريعي النشطة', 'My active projects') ?></div><div class="val"><?= count($myProjects) ?></div></a>
  <a class="kpi k-blue" href="<?= url('my/tasks') ?>"><div class="lbl"><?= _t('مهامي المفتوحة', 'My open tasks') ?></div><div class="val"><?= count($tasks) ?></div><div class="hint"><?= count($week) ?> <?= _t('مستحقة هذا الأسبوع', 'due this week') ?></div></a>
  <a class="kpi k-red" href="<?= url('my/tasks', ['late' => 1]) ?>"><div class="lbl"><?= _t('مهام متأخرة', 'Overdue tasks') ?></div><div class="val"><?= count($late) ?></div></a>
  <a class="kpi k-purple" href="<?= url('approvals/index') ?>"><div class="lbl"><?= _t('اعتمادات مطلوبة مني', 'Approvals awaiting me') ?></div><div class="val"><?= count($approvals) ?></div></a>
</div>
<div class="grid g21">
  <div>
    <?php if ($approvals): ?>
    <div class="card"><div class="card-h"><h3><?= icon('check') ?> <?= _t('اعتمادات بانتظار قرارك', 'Awaiting your decision') ?></h3></div><div class="card-b p0"><table class="tbl">
      <?php foreach ($approvals as $a): ?><tr><td><a href="<?= url('approvals/view', ['id' => $a['aid']]) ?>"><?= h($a['title']) ?></a><br><small><?= st('entity_type', $a['entity_type']) ?> · <?= h($a['step_name']) ?></small></td><td class="num"><?= $a['due_at'] && $a['due_at'] < DB::now() ? '<span class="badge b-red">' . _t('متأخر', 'Overdue') . '</span>' : fmt_date($a['due_at']) ?></td></tr><?php endforeach; ?>
    </table></div></div>
    <?php endif; ?>
    <div class="card"><div class="card-h"><h3><?= icon('flag') ?> <?= _t('مهامي', 'My tasks') ?></h3><a href="<?= url('my/tasks') ?>"><?= _t('عرض الكل', 'View all') ?></a></div><div class="card-b p0 tbl-wrap">
      <?php if (!$tasks): ?><div class="empty"><?= _t('لا توجد مهام مفتوحة', 'No open tasks') ?></div><?php else: ?>
      <table class="tbl"><thead><tr><th><?= _t('المهمة', 'Task') ?></th><th><?= _t('المشروع', 'Project') ?></th><th><?= _t('الحالة', 'Status') ?></th><th><?= _t('الإنجاز', 'Progress') ?></th><th><?= _t('الاستحقاق', 'Due') ?></th></tr></thead><tbody>
      <?php foreach (array_slice($tasks, 0, 12) as $t): ?><tr><td><a href="<?= url('tasks/view', ['id' => $t['id']]) ?>"><?= h($t['name']) ?></a></td><td><small><?= h(lang() === 'en' && $t['pname_en'] ? $t['pname_en'] : $t['pname']) ?></small></td><td><?= badge('task_status', $t['status']) ?></td><td style="min-width:130px"><?= progress_bar($t['progress']) ?></td><td class="num" style="<?= $t['end_date'] && $t['end_date'] < $today ? 'color:var(--red);font-weight:700' : '' ?>"><?= fmt_date($t['end_date']) ?></td></tr><?php endforeach; ?>
      </tbody></table><?php endif; ?>
    </div></div>
    <div class="card"><div class="card-h"><h3><?= icon('folder') ?> <?= _t('مشاريعي', 'My projects') ?></h3></div><div class="card-b p0 tbl-wrap">
      <?php if (!$myProjects): ?><div class="empty"><?= _t('لست عضوًا في أي مشروع نشط', 'Not a member of any active project') ?></div><?php else: ?>
      <table class="tbl"><tbody><?php foreach ($myProjects as $p): ?><tr><td><?= health_dot($p['health']) ?> <a href="<?= url('projects/view', ['id' => $p['id']]) ?>"><?= h(ln($p)) ?></a><br><small><?= h($p['code']) ?></small></td><td><?= badge('project_status', $p['status']) ?></td><td style="min-width:170px"><?= progress_bar($p['progress_actual'], $p['progress_planned']) ?></td><td class="num"><?= fmt_date($p['end_date']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
    </div></div>
  </div>
  <div>
    <?php if ($deliverables): ?><div class="card"><div class="card-h"><h3><?= icon('award') ?> <?= _t('مخرجات أنا مسؤول عنها', 'My deliverables') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($deliverables as $d): ?><tr><td><a href="<?= url('deliverables/view', ['id' => $d['id']]) ?>"><?= h($d['name']) ?></a><br><small><?= h($d['pname']) ?></small></td><td><?= badge('dlv_status', $d['status']) ?><br><small><?= fmt_date($d['due_date']) ?></small></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
    <?php if ($actions): ?><div class="card"><div class="card-h"><h3><?= icon('calendar') ?> <?= _t('تكليفات الاجتماعات', 'Meeting action items') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($actions as $a): ?><tr><td><a href="<?= url('meetings/view', ['id' => $a['meeting_id']]) ?>"><?= h(excerpt($a['description'], 80)) ?></a><br><small><?= h($a['mtitle']) ?></small></td><td class="num"><?= fmt_date($a['due_date']) ?></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
    <div class="card"><div class="card-h"><h3><?= icon('bell') ?> <?= _t('آخر الإشعارات', 'Latest notifications') ?></h3><a href="<?= url('notifications/index') ?>"><?= _t('الكل', 'All') ?></a></div><div class="card-b p0">
      <?php if (!$notifs): ?><div class="empty"><?= _t('لا توجد إشعارات', 'No notifications') ?></div><?php endif; ?>
      <?php foreach ($notifs as $n): ?><div class="notif <?= $n['is_read'] ? '' : 'unread' ?>"><div><a class="t" href="<?= url('notifications/open', ['id' => $n['id']]) ?>"><?= h($n['title']) ?></a><div class="muted" style="font-size:12px"><?= h($n['body']) ?> · <?= fmt_dt($n['created_at']) ?></div></div></div><?php endforeach; ?>
    </div></div>
  </div>
</div>
