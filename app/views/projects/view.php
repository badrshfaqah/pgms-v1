<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id'];
$line = ['type' => 'line', 'unit' => '%', 'max' => 100, 'labels' => array_map(fn($s) => substr($s['snap_date'], 5), $series),
  'series' => [['name' => _t('مخطط', 'Planned'), 'data' => array_map(fn($s) => (float) $s['planned'], $series), 'color' => '#64748b', 'dash' => 1], ['name' => _t('فعلي', 'Actual'), 'data' => array_map(fn($s) => (float) $s['actual'], $series), 'color' => '#0b5c4b'], ['name' => _t('معتمد', 'Approved'), 'data' => array_map(fn($s) => (float) $s['approved'], $series), 'color' => '#c59d5f']]];
?>
<div class="ph" style="margin-bottom:10px">
  <div></div>
  <div class="ph-actions">
    <?php if (can('projects.edit', $pid)): ?><a class="btn" href="<?= url('projects/form', ['id' => $pid]) ?>"><?= icon('edit') ?><?= _t('تعديل', 'Edit') ?></a><?php endif; ?>
    <?php if ($next && can('projects.edit', $pid)): ?>
      <form method="post" action="<?= url('projects/phase', ['id' => $pid]) ?>" class="inline"><?= csrf_field() ?><button class="btn" title="<?= h(st('gate_rule', $next['gate_rule'])) ?>"><?= _t('الانتقال إلى: ', 'Advance to: ') ?><?= h(ln($next)) ?></button></form>
    <?php endif; ?>
    <?php if (can('projects.create')): ?><a class="btn" href="<?= url('projects/form', ['parent_id' => $pid]) ?>"><?= icon('plus') ?><?= _t('مشروع فرعي', 'Sub-project') ?></a><?php endif; ?>
    <?php if (can('reports.generate', $pid)): ?><a class="btn gold" href="<?= url('reports/create', ['project_id' => $pid]) ?>"><?= icon('file') ?><?= _t('إصدار تقرير دوري', 'Issue periodic report') ?></a><?php endif; ?>
  </div>
</div>
<?php if ($pendingAppr): ?><div class="alert a-info"><?= icon('clock') ?> <?= _t('إجراءات قيد الاعتماد:', 'Pending approvals:') ?> <?php foreach ($pendingAppr as $a): ?><a href="<?= url('approvals/view', ['id' => $a['id']]) ?>"><?= st('entity_type', $a['entity_type']) ?></a> · <?php endforeach; ?></div><?php endif; ?>
<div class="grid g6 mb">
  <div class="kpi"><div class="lbl"><?= _t('المهام', 'Tasks') ?></div><div class="val"><?= (int) $taskStats['done'] ?>/<?= (int) $taskStats['n'] ?></div><div class="hint"><?= _t('منجزة', 'done') ?></div></div>
  <div class="kpi k-red"><div class="lbl"><?= _t('مهام متأخرة', 'Late tasks') ?></div><div class="val"><?= (int) $taskStats['late'] ?></div><div class="hint"><?= (int) $taskStats['blocked'] ?> <?= _t('متوقفة', 'blocked') ?></div></div>
  <div class="kpi k-purple"><div class="lbl"><?= _t('المعالم المتحققة', 'Milestones achieved') ?></div><div class="val"><?= count(array_filter($ms, fn($m) => $m['status'] === 'achieved')) ?>/<?= count($ms) ?></div></div>
  <div class="kpi k-amber"><div class="lbl"><?= _t('مخاطر مفتوحة', 'Open risks') ?></div><div class="val"><?= count($risks) ?></div></div>
  <div class="kpi k-blue"><div class="lbl"><?= _t('الميزانية المعتمدة', 'Budget') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['approved']) ?></div><div class="hint"><?= _t('مصروف', 'spent') ?> <?= $fin['burn'] ?>%</div></div>
  <div class="kpi k-green"><div class="lbl">CPI</div><div class="val"><?= $fin['cpi'] !== null ? fmt_num($fin['cpi'], 2) : '—' ?></div><div class="hint">EV <?= fmt_money($fin['ev']) ?></div></div>
</div>
<div class="grid g21">
  <div>
    <div class="card"><div class="card-h"><h3><?= _t('تطور الإنجاز عبر الزمن', 'Progress over time') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($line, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
    <div class="card"><div class="card-h"><h3><?= icon('flag') ?> <?= _t('المعالم الرئيسية', 'Milestones') ?></h3><a href="<?= url('projects/milestones', ['id' => $pid]) ?>"><?= _t('التفاصيل', 'Details') ?></a></div><div class="card-b p0"><table class="tbl">
      <thead><tr><th><?= _t('المعلم', 'Milestone') ?></th><th class="num"><?= _t('الوزن', 'Weight') ?></th><th><?= _t('التاريخ المخطط', 'Planned date') ?></th><th><?= _t('الحالة', 'Status') ?></th><th><?= _t('الفعلي / المخطط', 'Actual / planned') ?></th><th class="num"><?= _t('المعتمد', 'Approved') ?></th></tr></thead>
      <?php foreach ($ms as $m): ?><tr><td><?= h($m['name']) ?></td><td class="num"><?= fmt_num($m['weight']) ?></td><td><?= fmt_date($m['planned_date']) ?></td><td><?= badge('ms_status', $m['status']) ?></td><td style="min-width:160px"><?= progress_bar($m['progress_actual'], $m['progress_planned']) ?></td><td class="num"><?= fmt_pct($m['progress_approved']) ?></td></tr><?php endforeach; ?>
      <?php if (!$ms): ?><tr><td colspan="6" class="empty"><?= _t('لم تُعرَّف معالم بعد', 'No milestones yet') ?></td></tr><?php endif; ?>
    </table></div></div>
    <div class="card"><div class="card-h"><h3><?= _t('تحديثات حالة المشروع', 'Status updates') ?></h3></div><div class="card-b">
      <?php if (can('status.update', $pid)): ?>
      <form method="post" action="<?= url('projects/update', ['id' => $pid]) ?>" class="mb"><?= csrf_field() ?>
        <div class="form-grid"><div class="fg full"><textarea name="status_note" placeholder="<?= h(_t('ما الذي تم إنجازه؟ ما العوائق؟ ما المطلوب؟', 'What was achieved? Blockers? Needs?')) ?>" required></textarea></div>
        <div class="fg"><select name="health"><?= select_options(enum_options('health'), $p['health'], false) ?></select></div><div class="fg"><button class="btn primary"><?= _t('نشر التحديث', 'Post update') ?></button></div></div>
      </form>
      <?php endif; ?>
      <ul class="timeline"><?php foreach ($updates as $u): ?><li><div><?= health_dot($u['health']) ?> <b><?= h(user_name((int) $u['user_id'])) ?></b></div><div style="white-space:pre-wrap"><?= h($u['status_note']) ?></div><div class="t"><?= fmt_dt($u['created_at']) ?></div></li><?php endforeach; ?></ul>
      <?php if (!$updates): ?><div class="muted"><?= _t('لا توجد تحديثات', 'No updates') ?> · <?= _t('آخر تحديث للبيانات: ', 'Last data update: ') ?><?= fmt_dt($p['last_update_at']) ?></div><?php endif; ?>
    </div></div>
  </div>
  <div>
    <div class="card"><div class="card-h"><h3><?= _t('مؤشر الإنجاز', 'Progress gauge') ?></h3></div><div class="card-b" style="text-align:center"><div class="chart" style="min-height:120px" data-chart='<?= h(json_encode(['type' => 'gauge', 'value' => (float) $p['progress_actual'], 'marker' => (float) $p['progress_planned'], 'label' => _t('فعلي', 'Actual')], JSON_UNESCAPED_UNICODE)) ?>'></div>
      <div class="muted" style="font-size:12px"><?= _t('الانحراف', 'Variance') ?>: <b style="color:<?= $p['progress_actual'] < $p['progress_planned'] ? 'var(--red)' : 'var(--green)' ?>"><?= fmt_pct($p['progress_actual'] - $p['progress_planned']) ?></b> · <?= _t('التأخر المتوقع', 'Forecast slip') ?>: <b><?= max(0, days_between($p['end_date'], $p['forecast_end'])) ?> <?= _t('يوم', 'days') ?></b></div>
    </div></div>
    <div class="card"><div class="card-h"><h3><?= icon('award') ?> <?= _t('مخرجات قادمة / قيد القبول', 'Upcoming deliverables') ?></h3></div><div class="card-b p0"><table class="tbl compact">
      <?php foreach ($dl as $d): ?><tr><td><a href="<?= url('deliverables/view', ['id' => $d['id']]) ?>"><?= h($d['name']) ?></a><br><small><?= fmt_date($d['due_date']) ?></small></td><td><?= badge('dlv_status', $d['status']) ?></td><td class="num"><?= fmt_pct($d['progress_actual']) ?></td></tr><?php endforeach; ?>
      <?php if (!$dl): ?><tr><td class="empty">—</td></tr><?php endif; ?>
    </table></div></div>
    <div class="card"><div class="card-h"><h3><?= icon('alert') ?> <?= _t('أهم المخاطر والمشكلات', 'Top risks & issues') ?></h3></div><div class="card-b p0"><table class="tbl compact">
      <?php foreach ($risks as $r): ?><tr><td><a href="<?= url('crud/view', ['e' => 'risks', 'id' => $r['id']]) ?>"><?= h($r['title']) ?></a></td><td class="num"><span class="badge <?= $r['score'] >= 15 ? 'b-red' : ($r['score'] >= 8 ? 'b-amber' : 'b-green') ?>"><?= (int) $r['score'] ?></span></td></tr><?php endforeach; ?>
      <?php foreach ($issues as $r): ?><tr><td><a href="<?= url('crud/view', ['e' => 'issues', 'id' => $r['id']]) ?>"><?= h($r['title']) ?></a></td><td class="num"><?= badge('issue_status', $r['status']) ?></td></tr><?php endforeach; ?>
      <?php if (!$risks && !$issues): ?><tr><td class="empty">—</td></tr><?php endif; ?>
    </table></div></div>
    <div class="card"><div class="card-h"><h3><?= icon('target') ?> <?= _t('الارتباط الاستراتيجي', 'Strategic alignment') ?></h3></div><div class="card-b">
      <?php foreach ($objectives as $o): ?><div class="tag"><?= h($o['code'] . ' ' . ln($o)) ?></div><?php endforeach; ?><?php if (!$objectives): ?><span class="muted">—</span><?php endif; ?>
      <?php $pu = DB::col('SELECT unit_id FROM project_units WHERE project_id = ?', [$pid]); if ($pu): ?><div class="mt"><small class="muted"><?= _t('الإدارات المشاركة', 'Participating units') ?>:</small><br><?php foreach ($pu as $u): ?><span class="tag"><?= h(unit_name($u)) ?></span><?php endforeach; ?></div><?php endif; ?>
    </div></div>
    <?php if ($sub): ?><div class="card"><div class="card-h"><h3><?= _t('المشاريع الفرعية', 'Sub-projects') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($sub as $s): ?><tr><td><?= health_dot($s['health']) ?> <a href="<?= url('projects/view', ['id' => $s['id']]) ?>"><?= h(ln($s)) ?></a></td><td style="min-width:120px"><?= progress_bar($s['progress_actual']) ?></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
    <?php if (can('projects.delete', $pid)): ?><form method="post" action="<?= url('projects/delete', ['id' => $pid]) ?>" data-confirm="<?= h(_t('حذف المشروع وجميع بياناته نهائيًا؟', 'Delete project and all its data permanently?')) ?>"><?= csrf_field() ?><button class="btn danger sm"><?= icon('trash') ?><?= _t('حذف المشروع', 'Delete project') ?></button></form><?php endif; ?>
  </div>
</div>
