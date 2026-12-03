<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id'];
$bi = Baseline::index($bl);
$kids = []; foreach ($tasks as $t) $kids[(int) $t['parent_id']][] = $t;
$depMap = []; foreach ($deps as $d) $depMap[$d['task_id']][] = 't' . $d['depends_on_id'];
$ordered = [];
$walk = function ($parent, $lvl) use (&$walk, &$ordered, $kids) { foreach ($kids[$parent] ?? [] as $t) { $t['_lvl'] = $lvl; $t['_sum'] = !empty($kids[$t['id']]); $ordered[] = $t; $walk((int) $t['id'], $lvl + 1); } };
$walk(0, 0);
$today = DB::today();
$rows = []; $min = $p['start_date']; $max = $p['end_date'];
foreach ($ms as $m) { $rows[] = ['id' => 'm' . $m['id'], 'name' => '◆ ' . $m['name'], 'level' => 0, 'type' => 'milestone', 'start' => $m['planned_date'], 'end' => $m['planned_date'], 'done' => $m['status'] === 'achieved', 'late' => $m['status'] === 'delayed', 'href' => url('projects/milestones', ['id' => $pid])]; }
foreach ($ordered as $t) {
  $b = $bi['task'][$t['id']] ?? null;
  $rows[] = ['id' => 't' . $t['id'], 'name' => trim(($t['wbs_code'] ? $t['wbs_code'] . ' ' : '') . $t['name']), 'level' => $t['_lvl'], 'type' => $t['_sum'] ? 'summary' : 'task', 'start' => $t['start_date'], 'end' => $t['end_date'], 'progress' => (float) $t['progress'], 'late' => $t['status'] !== 'done' && $t['end_date'] && $t['end_date'] < $today, 'bstart' => $b['start'] ?? null, 'bend' => $b['end'] ?? null, 'deps' => $depMap[$t['id']] ?? [], 'href' => url('tasks/view', ['id' => $t['id']])];
  if ($t['start_date'] && $t['start_date'] < $min) $min = $t['start_date'];
  if ($t['end_date'] && $t['end_date'] > $max) $max = $t['end_date'];
}
$gantt = ['start' => $min ?: $today, 'end' => $max ?: $today, 'rows' => $rows];
$canPlan = can('plan.edit', $pid);
?>
<div class="ph"><div><h1><?= _t('خطة المشروع وهيكل تجزئة العمل', 'Plan & WBS') ?> <?= badge('plan_status', $p['plan_status']) ?></h1><div class="sub"><?= _t('الخط الأساسي الحالي', 'Current baseline') ?>: <?= $bl ? h($bl['name']) . ' (v' . (int) $bl['version'] . ' – ' . fmt_date($bl['created_at']) . ')' : _t('لا يوجد', 'none') ?></div></div>
<div class="ph-actions">
  <?php if ($canPlan): ?>
    <a class="btn" href="<?= url('milestones/form', ['project_id' => $pid]) ?>"><?= icon('flag') ?><?= _t('معلم', 'Milestone') ?></a>
    <a class="btn" href="<?= url('tasks/form', ['project_id' => $pid]) ?>"><?= icon('plus') ?><?= _t('مهمة', 'Task') ?></a>
    <a class="btn" href="<?= url('tasks/import', ['project_id' => $pid]) ?>"><?= icon('download') ?><?= _t('استيراد CSV', 'Import CSV') ?></a>
    <?php if (in_array($p['plan_status'], ['draft', 'returned', 'rejected', 'approved'], true)): ?><form method="post" action="<?= url('projects/plan_submit', ['id' => $pid]) ?>" class="inline" data-confirm="<?= h(_t('إرسال الخطة للاعتماد؟ سيتم حفظ خط أساسي عند الاعتماد.', 'Submit plan? A baseline is saved on approval.')) ?>"><?= csrf_field() ?><button class="btn primary"><?= icon('check') ?><?= _t('إرسال الخطة للاعتماد', 'Submit plan') ?></button></form><?php endif; ?>
  <?php endif; ?>
  <a class="btn" href="<?= url('tasks/export', ['project_id' => $pid]) ?>"><?= icon('download') ?>CSV</a>
</div></div>
<div class="card"><div class="card-h"><h3><?= _t('المخطط الزمني التفاعلي (Gantt)', 'Interactive Gantt chart') ?></h3>
  <div class="legend"><span><i style="background:#0b5c4b"></i><?= _t('مهمة (الجزء الداكن = المنجز)', 'Task (dark = done)') ?></span><span><i style="background:#334155"></i><?= _t('مهمة رئيسية', 'Summary') ?></span><span><i style="background:#94a3b8"></i><?= _t('الخط الأساسي', 'Baseline') ?></span><span><i style="background:#b91c1c"></i><?= _t('متأخرة / اليوم', 'Late / today') ?></span><span><i style="background:#c59d5f"></i><?= _t('معلم', 'Milestone') ?></span></div>
</div><div class="card-b"><div class="gantt" data-gantt='<?= h(json_encode($gantt, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('هيكل تجزئة العمل (WBS)', 'Work breakdown structure') ?></h3><input type="text" placeholder="<?= h(_t('تصفية...', 'Filter...')) ?>" data-filter-table="#wbs" style="max-width:220px"></div><div class="card-b p0 tbl-wrap">
<table class="tbl compact" id="wbs"><thead><tr><th>WBS</th><th><?= _t('المهمة', 'Task') ?></th><th><?= _t('المخرج المرتبط', 'Deliverable') ?></th><th><?= _t('المكلَّف', 'Assignee') ?></th><th><?= _t('البداية', 'Start') ?></th><th><?= _t('النهاية', 'End') ?></th><th class="num"><?= _t('الوزن', 'Wt') ?></th><th><?= _t('الإنجاز', 'Progress') ?></th><th><?= _t('الحالة', 'Status') ?></th><th class="num"><?= _t('انحراف عن الأساس', 'Baseline var.') ?></th></tr></thead><tbody>
<?php $dlNames = DB::map('SELECT id, name FROM deliverables WHERE project_id = ?', [$pid]); foreach ($ordered as $t): $b = $bi['task'][$t['id']] ?? null; $var = $b && $b['end'] && $t['end_date'] ? days_between($b['end'], $t['end_date']) : null; ?>
<tr><td><small><?= h($t['wbs_code']) ?></small></td><td style="padding-inline-start:<?= 10 + $t['_lvl'] * 20 ?>px"><?= $t['_sum'] ? '<b>' : '' ?><a href="<?= url('tasks/view', ['id' => $t['id']]) ?>"><?= h($t['name']) ?></a><?= $t['_sum'] ? '</b>' : '' ?></td>
<td><small><?= h($dlNames[$t['deliverable_id']]['name'] ?? '') ?></small></td><td><small><?= h(user_name((int) $t['assignee_id'])) ?></small></td><td><?= fmt_date($t['start_date']) ?></td><td style="<?= $t['status'] !== 'done' && $t['end_date'] && $t['end_date'] < $today ? 'color:var(--red)' : '' ?>"><?= fmt_date($t['end_date']) ?></td><td class="num"><?= fmt_num($t['weight'], 1) ?></td><td style="min-width:120px"><?= progress_bar($t['progress']) ?></td><td><?= badge('task_status', $t['status']) ?></td>
<td class="num"><?= $var === null ? '—' : '<span style="color:' . ($var > 0 ? 'var(--red)' : 'var(--green)') . '">' . ($var > 0 ? '+' : '') . $var . ' ' . _t('ي', 'd') . '</span>' ?></td></tr>
<?php endforeach; if (!$ordered): ?><tr><td colspan="10" class="empty"><?= _t('لا توجد مهام. ابدأ بإضافة المعالم والمخرجات ثم المهام.', 'No tasks yet.') ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('مقارنة الخطة المعتمدة بالفعلي (المعالم والمخرجات)', 'Baseline vs current (milestones & deliverables)') ?></h3></div><div class="card-b p0 tbl-wrap"><table class="tbl compact">
    <thead><tr><th><?= _t('العنصر', 'Item') ?></th><th><?= _t('الأساس', 'Baseline') ?></th><th><?= _t('الحالي', 'Current') ?></th><th class="num"><?= _t('الانحراف', 'Var.') ?></th></tr></thead>
    <?php foreach ($ms as $m): $b = $bi['milestone'][$m['id']] ?? null; $v = $b && $b['end'] ? days_between($b['end'], $m['planned_date']) : null; ?><tr><td>◆ <?= h($m['name']) ?></td><td><?= fmt_date($b['end'] ?? null) ?></td><td><?= fmt_date($m['planned_date']) ?></td><td class="num"><?= $v === null ? '<span class="badge b-blue">' . _t('جديد', 'New') . '</span>' : ($v ? '<b style="color:' . ($v > 0 ? 'var(--red)' : 'var(--green)') . '">' . ($v > 0 ? '+' : '') . $v . '</b>' : '0') ?></td></tr><?php endforeach; ?>
    <?php foreach (DB::all('SELECT * FROM deliverables WHERE project_id = ? ORDER BY milestone_id, sort', [$pid]) as $d): $b = $bi['deliverable'][$d['id']] ?? null; $v = $b && $b['end'] ? days_between($b['end'], $d['due_date']) : null; ?><tr><td>▸ <?= h($d['name']) ?></td><td><?= fmt_date($b['end'] ?? null) ?></td><td><?= fmt_date($d['due_date']) ?></td><td class="num"><?= $v === null ? '<span class="badge b-blue">' . _t('جديد', 'New') . '</span>' : ($v ? '<b style="color:' . ($v > 0 ? 'var(--red)' : 'var(--green)') . '">' . ($v > 0 ? '+' : '') . $v . '</b>' : '0') ?></td></tr><?php endforeach; ?>
    <?php if ($bl): ?><tr><td><b><?= _t('نهاية المشروع', 'Project end') ?></b></td><td><?= fmt_date($bl['data']['project']['end_date'] ?? null) ?></td><td><?= fmt_date($p['end_date']) ?></td><td class="num"><?= days_between($bl['data']['project']['end_date'] ?? $p['end_date'], $p['end_date']) ?></td></tr><?php endif; ?>
  </table></div></div>
  <div>
    <?php include APP . '/views/partials/approval_box.php'; ?>
    <div class="card"><div class="card-h"><h3><?= _t('الخطوط الأساسية', 'Baselines') ?></h3></div><div class="card-b">
      <table class="tbl compact mb"><?php foreach ($bls as $b): ?><tr><td>v<?= (int) $b['version'] ?> – <?= h($b['name']) ?></td><td><?= fmt_dt($b['created_at']) ?></td><td><?= h(user_name((int) $b['created_by'])) ?></td><td><?= $b['is_current'] ? '<span class="badge b-green">' . _t('الحالي', 'Current') . '</span>' : '' ?></td></tr><?php endforeach; ?></table>
      <?php if (can('plan.baseline', $pid)): ?><form method="post" action="<?= url('projects/baseline', ['id' => $pid]) ?>" class="filters" data-confirm="<?= h(_t('حفظ خط أساسي جديد؟ يُستخدم عادة بعد اعتماد طلب تغيير.', 'Save a new baseline?')) ?>"><?= csrf_field() ?><div class="fg"><input type="text" name="name" placeholder="<?= h(_t('اسم الخط الأساسي', 'Baseline name')) ?>"></div><button class="btn"><?= _t('حفظ خط أساسي', 'Save baseline') ?></button></form><?php endif; ?>
    </div></div>
  </div>
</div>
