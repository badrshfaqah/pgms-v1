<?php include APP . '/views/partials/project_header.php'; $pid = (int) $p['id']; ?>
<div class="ph"><div><?php if ($parent): ?><div class="crumbs"><a href="<?= url('tasks/view', ['id' => $parent['id']]) ?>"><?= h($parent['name']) ?></a></div><?php endif; ?><h1><?= h($t['name']) ?> <?= badge('task_status', $t['status']) ?></h1></div>
<div class="ph-actions"><?php if (can('plan.edit', $pid)): ?><a class="btn" href="<?= url('tasks/form', ['id' => $t['id']]) ?>"><?= icon('edit') ?><?= _t('تعديل', 'Edit') ?></a><a class="btn" href="<?= url('tasks/form', ['project_id' => $pid, 'parent_id' => $t['id']]) ?>"><?= icon('plus') ?><?= _t('مهمة فرعية', 'Sub-task') ?></a><?php endif; ?>
<?php if (can('documents.manage', $pid)): ?><a class="btn" href="<?= url('documents/form', ['project_id' => $pid, 'entity_type' => 'task', 'entity_id' => $t['id']]) ?>"><?= icon('file') ?><?= _t('إرفاق', 'Attach') ?></a><?php endif; ?></div></div>
<div class="grid g21"><div>
  <div class="card"><div class="card-b">
    <div class="mb"><?= progress_bar($t['progress'], \Progress::timePct($t['start_date'], $t['end_date'])) ?></div>
    <dl class="dl">
      <dt><?= _t('المكلَّف', 'Assignee') ?></dt><dd><?= h(user_name((int) $t['assignee_id'])) ?></dd>
      <dt><?= _t('الفترة', 'Period') ?></dt><dd><?= fmt_date($t['start_date']) ?> → <?= fmt_date($t['end_date']) ?><?= $t['status'] !== 'done' && $t['end_date'] && $t['end_date'] < DB::today() ? ' <span class="badge b-red">' . _t('متأخرة', 'Overdue') . ' ' . days_between($t['end_date'], DB::today()) . ' ' . _t('يوم', 'd') . '</span>' : '' ?></dd>
      <dt><?= _t('الفعلي', 'Actual') ?></dt><dd><?= fmt_date($t['actual_start']) ?> → <?= fmt_date($t['actual_end']) ?></dd>
      <dt><?= _t('الأولوية / الوزن', 'Priority / weight') ?></dt><dd><?= badge('priority', $t['priority']) ?> · <?= fmt_num($t['weight'], 1) ?></dd>
      <dt><?= _t('المخرج المرتبط', 'Deliverable') ?></dt><dd><?= $dl ? '<a href="' . url('deliverables/view', ['id' => $dl['id']]) . '">' . h($dl['name']) . '</a>' : '—' ?></dd>
      <dt><?= _t('تعتمد على', 'Depends on') ?></dt><dd><?php foreach ($deps as $x): ?><a class="tag" href="<?= url('tasks/view', ['id' => $x['id']]) ?>"><?= h($x['name']) ?> (<?= st('task_status', $x['status']) ?>)</a><?php endforeach; ?><?= $deps ? '' : '—' ?></dd>
      <dt><?= _t('الوصف', 'Description') ?></dt><dd><?= h($t['description'] ?: '—') ?></dd>
    </dl>
  </div></div>
  <?php if ($subs): ?><div class="card"><div class="card-h"><h3><?= _t('المهام الفرعية', 'Sub-tasks') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($subs as $s): ?><tr><td><a href="<?= url('tasks/view', ['id' => $s['id']]) ?>"><?= h($s['name']) ?></a></td><td><?= h(user_name((int) $s['assignee_id'])) ?></td><td><?= badge('task_status', $s['status']) ?></td><td style="min-width:120px"><?= progress_bar($s['progress']) ?></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
  <div class="card"><div class="card-h"><h3><?= _t('التعليقات والملاحظات والعوائق', 'Comments, notes & blockers') ?></h3></div><div class="card-b">
    <ul class="timeline"><?php foreach ($comments as $c): ?><li><div><b><?= h(user_name((int) $c['user_id'])) ?></b> <?= $c['kind'] === 'blocker' ? '<span class="badge b-red">' . _t('عائق', 'Blocker') . '</span>' : '' ?></div><div style="white-space:pre-wrap"><?= h($c['body']) ?></div><div class="t"><?= fmt_dt($c['created_at']) ?></div></li><?php endforeach; ?></ul>
    <?php if (!$comments): ?><div class="muted">—</div><?php endif; ?>
  </div></div>
</div><div>
  <?php if ($canUpd && !$subs): ?><div class="card"><div class="card-h"><h3><?= _t('تحديث الإنجاز', 'Update progress') ?></h3></div><div class="card-b">
    <form method="post" action="<?= url('tasks/progress', ['id' => $t['id']]) ?>"><?= csrf_field() ?>
      <div class="fg mb"><label><?= _t('نسبة الإنجاز', 'Progress') ?>: <b id="pv"><?= (float) $t['progress'] ?>%</b></label><input type="range" name="progress" min="0" max="100" step="5" value="<?= (float) $t['progress'] ?>" style="width:100%" oninput="document.getElementById('pv').textContent=this.value+'%'"></div>
      <div class="fg mb"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('task_status'), $t['status'], false) ?></select></div>
      <div class="fg mb"><label><?= _t('تعليق', 'Comment') ?></label><textarea name="comment"></textarea></div>
      <div class="fg mb"><label class="chk"><input type="radio" name="kind" value="comment" checked> <?= _t('تعليق', 'Comment') ?></label> &nbsp; <label class="chk"><input type="radio" name="kind" value="blocker"> <?= _t('رفع عائق لمدير المشروع', 'Raise blocker to PM') ?></label></div>
      <button class="btn primary" style="width:100%;justify-content:center"><?= _t('تحديث', 'Update') ?></button>
    </form>
  </div></div><?php endif; ?>
  <div class="card"><div class="card-h"><h3><?= _t('المرفقات', 'Attachments') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($docs as $d): ?><tr><td><a href="<?= url('documents/download', ['id' => $d['id']]) ?>"><?= icon('file') ?> <?= h($d['title']) ?></a></td><td>v<?= (int) $d['current_version'] ?></td></tr><?php endforeach; ?><?php if (!$docs): ?><tr><td class="empty">—</td></tr><?php endif; ?></table></div></div>
</div></div>
