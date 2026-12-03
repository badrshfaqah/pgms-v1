<?php
/** @var array $r (with 'd') */
$d = $r['d'];
$pctCell = fn($v) => '<td class="num">' . fmt_pct($v) . '</td>';
$msTable = function (array $milestones) {
    ob_start(); ?>
    <table class="tbl compact"><thead><tr><th><?= _t('المعلم / المخرج', 'Milestone / deliverable') ?></th><th class="num"><?= _t('الوزن', 'Wt') ?></th><th><?= _t('التاريخ المخطط', 'Planned date') ?></th><th><?= _t('الحالة', 'Status') ?></th><th class="num"><?= _t('المخطط', 'Planned') ?></th><th class="num"><?= _t('الفعلي', 'Actual') ?></th><th class="num"><?= _t('المعتمد', 'Approved') ?></th><th style="min-width:110px"><?= _t('الإنجاز', 'Progress') ?></th></tr></thead><tbody>
    <?php foreach ($milestones as $m): ?>
      <tr style="background:#f8fafc"><td><b>◆ <?= h($m['name']) ?></b></td><td class="num"><?= fmt_num($m['weight'], 1) ?></td><td><?= fmt_date($m['planned_date']) ?><?= $m['actual_date'] ? '<br><small>' . _t('تحقق', 'done') . ' ' . fmt_date($m['actual_date']) . '</small>' : '' ?></td><td><?= badge('ms_status', $m['status']) ?></td><td class="num"><?= fmt_pct($m['planned']) ?></td><td class="num"><b><?= fmt_pct($m['actual']) ?></b></td><td class="num"><?= fmt_pct($m['approved']) ?></td><td><?= progress_bar($m['actual'], $m['planned'], false) ?></td></tr>
      <?php foreach ($m['deliverables'] as $x): ?><tr><td style="padding-inline-start:26px">▸ <?= h($x['name']) ?></td><td class="num"><?= fmt_num($x['weight'], 1) ?></td><td><?= fmt_date($x['due']) ?></td><td><?= badge('dlv_status', $x['status']) ?></td><td class="num"><?= fmt_pct($x['planned']) ?></td><td class="num"><?= fmt_pct($x['actual']) ?></td><td class="num"><?= fmt_pct($x['approved']) ?></td><td><?= progress_bar($x['actual'], $x['planned'], false) ?></td></tr><?php endforeach; ?>
    <?php endforeach; ?>
    <?php if (!$milestones): ?><tr><td colspan="8" class="empty">—</td></tr><?php endif; ?>
    </tbody></table>
    <?php return ob_get_clean();
};
?>
<?php if (($d['kind'] ?? '') === 'project'): $pp = $d['project']; $pg = $d['progress']; $f = $d['finance']; ?>
  <div class="grid g4 mb">
    <div class="kpi k-blue"><div class="lbl"><?= _t('الإنجاز المخطط', 'Planned') ?></div><div class="val"><?= fmt_pct($pg['planned']) ?></div></div>
    <div class="kpi"><div class="lbl"><?= _t('الإنجاز الفعلي', 'Actual') ?></div><div class="val"><?= fmt_pct($pg['actual']) ?></div><div class="hint"><?= _t('خلال الفترة', 'This period') ?>: <?= $pg['gain'] >= 0 ? '+' : '' ?><?= fmt_pct($pg['gain']) ?></div></div>
    <div class="kpi k-green"><div class="lbl"><?= _t('الإنجاز المعتمد', 'Approved') ?></div><div class="val"><?= fmt_pct($pg['approved']) ?></div></div>
    <div class="kpi <?= $pg['variance'] < -5 ? 'k-red' : 'k-amber' ?>"><div class="lbl"><?= _t('الانحراف عن الخطة', 'Variance') ?></div><div class="val"><?= fmt_pct($pg['variance']) ?></div><div class="hint">SPI <?= $pg['spi'] !== null ? fmt_num($pg['spi'], 2) : '—' ?></div></div>
  </div>
  <table class="tbl compact mb"><tr><th><?= _t('المشروع', 'Project') ?></th><td><?= h($pp['name']) ?> (<?= h($pp['code']) ?>)</td><th><?= _t('المؤشر العام', 'Health') ?></th><td><?= badge('health', $pp['health']) ?></td></tr>
  <tr><th><?= _t('مدير المشروع', 'PM') ?></th><td><?= h($pp['manager']) ?></td><th><?= _t('الراعي', 'Sponsor') ?></th><td><?= h($pp['sponsor']) ?></td></tr>
  <tr><th><?= _t('المرحلة', 'Phase') ?></th><td><?= h($pp['phase'] ?? '—') ?></td><th><?= _t('الحالة', 'Status') ?></th><td><?= st('project_status', $pp['status']) ?></td></tr>
  <tr><th><?= _t('الفترة الزمنية', 'Timeline') ?></th><td><?= fmt_date($pp['start']) ?> → <?= fmt_date($pp['end']) ?></td><th><?= _t('التاريخ المتوقع للاكتمال', 'Forecast completion') ?></th><td><?= fmt_date($pp['forecast']) ?></td></tr></table>
  <h2><?= _t('نسبة إنجاز المعالم والمخرجات', 'Milestones & deliverables progress') ?></h2>
  <?= $msTable($d['milestones']) ?>
  <?php if ($d['unassigned']): ?><p class="muted"><?= _t('مخرجات غير مرتبطة بمعلم', 'Unassigned deliverables') ?>: <?= h(implode('، ', array_column($d['unassigned'], 'name'))) ?></p><?php endif; ?>
  <div class="grid g2 mt">
    <div><h2><?= _t('الإنجازات خلال الفترة', 'Achievements') ?></h2><div style="white-space:pre-wrap"><?= h($r['achievements'] ?: '—') ?></div></div>
    <div><h2><?= _t('الأعمال المخططة للفترة القادمة', 'Next period plan') ?></h2><div style="white-space:pre-wrap"><?= h($r['next_period'] ?: '—') ?></div></div>
  </div>
  <h2><?= _t('القرارات المطلوبة', 'Decisions required') ?></h2><div style="white-space:pre-wrap"><?= h($r['decisions_required'] ?: '—') ?></div>
  <h2><?= _t('المخاطر والمشكلات', 'Risks & issues') ?></h2>
  <table class="tbl compact"><thead><tr><th><?= _t('العنصر', 'Item') ?></th><th><?= _t('الدرجة/الأولوية', 'Score/priority') ?></th><th><?= _t('المسؤول', 'Owner') ?></th><th><?= _t('الحالة', 'Status') ?></th><th><?= _t('المعالجة', 'Response') ?></th></tr></thead>
  <?php foreach ($d['risks'] as $x): ?><tr><td><?= _t('خطر', 'Risk') ?>: <?= h($x['title']) ?></td><td><?= (int) $x['score'] ?></td><td><?= h($x['owner']) ?></td><td><?= st('risk_status', $x['status']) ?></td><td><small><?= h($x['plan']) ?></small></td></tr><?php endforeach; ?>
  <?php foreach ($d['issues'] as $x): ?><tr><td><?= _t('مشكلة', 'Issue') ?>: <?= h($x['title']) ?></td><td><?= st('priority', $x['priority']) ?></td><td><?= h($x['owner']) ?></td><td><?= st('issue_status', $x['status']) ?></td><td><?= fmt_date($x['due']) ?></td></tr><?php endforeach; ?>
  <?php if (!$d['risks'] && !$d['issues']): ?><tr><td colspan="5" class="empty">—</td></tr><?php endif; ?></table>
  <?php if ($d['overdue']): ?><h2><?= _t('المهام المتأخرة', 'Overdue tasks') ?></h2><table class="tbl compact"><?php foreach ($d['overdue'] as $x): ?><tr><td><?= h($x['name']) ?></td><td><?= h($x['owner']) ?></td><td><?= fmt_date($x['end']) ?></td><td class="num"><?= fmt_pct($x['progress']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <?php if ($d['changes']): ?><h2><?= _t('طلبات التغيير خلال الفترة', 'Change requests') ?></h2><table class="tbl compact"><?php foreach ($d['changes'] as $x): ?><tr><td><?= h($x['ref']) ?></td><td><?= h($x['title']) ?></td><td><?= st('change_type', (string) $x['type']) ?></td><td><?= st('change_status', $x['status']) ?></td><td><?= (int) $x['days'] ?> <?= _t('يوم', 'd') ?> / <?= fmt_money($x['cost']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <h2><?= _t('الأداء المالي', 'Financial performance') ?></h2>
  <table class="tbl compact"><tr><th><?= _t('المعتمدة', 'Approved') ?></th><th><?= _t('الالتزامات', 'Commitments') ?></th><th><?= _t('الفعلي', 'Actual') ?></th><th><?= _t('المتبقي', 'Remaining') ?></th><th><?= _t('الصرف', 'Burn') ?></th><th>CPI</th></tr>
  <tr><td><?= fmt_money($f['approved']) ?></td><td><?= fmt_money($f['committed']) ?></td><td><?= fmt_money($f['actual_cost']) ?></td><td><?= fmt_money($f['remaining']) ?></td><td><?= $f['burn'] ?>%</td><td><?= $f['cpi'] ?? '—' ?></td></tr></table>
<?php elseif (($d['kind'] ?? '') === 'milestones'): $s = $d['summary']; ?>
  <div class="grid g4 mb">
    <div class="kpi"><div class="lbl"><?= _t('المشاريع المشمولة', 'Projects') ?></div><div class="val"><?= count($d['projects']) ?></div></div>
    <div class="kpi k-green"><div class="lbl"><?= _t('المعالم المتحققة', 'Milestones achieved') ?></div><div class="val"><?= (int) $s['achMs'] ?>/<?= (int) $s['totMs'] ?></div></div>
    <div class="kpi k-blue"><div class="lbl"><?= _t('المخرجات المقبولة', 'Deliverables accepted') ?></div><div class="val"><?= (int) $s['accD'] ?>/<?= (int) $s['totD'] ?></div></div>
    <div class="kpi k-red"><div class="lbl"><?= _t('مخرجات متأخرة', 'Late deliverables') ?></div><div class="val"><?= (int) $s['lateD'] ?></div></div>
  </div>
  <?php foreach ($d['projects'] as $pp): ?>
    <h2><?= health_dot($pp['health']) ?> <?= h($pp['name']) ?> <small class="muted">(<?= h($pp['code']) ?> · <?= h($pp['unit']) ?> · <?= h($pp['manager']) ?>)</small></h2>
    <div class="muted mb" style="font-size:12.5px"><?= _t('المخطط', 'Planned') ?> <b><?= fmt_pct($pp['planned']) ?></b> · <?= _t('الفعلي', 'Actual') ?> <b><?= fmt_pct($pp['actual']) ?></b> · <?= _t('المعتمد', 'Approved') ?> <b><?= fmt_pct($pp['approved']) ?></b></div>
    <?= $msTable($pp['milestones']) ?>
  <?php endforeach; ?>
  <?php if (!$d['projects']): ?><div class="empty"><?= _t('لا توجد مشاريع ضمن النطاق', 'No projects in scope') ?></div><?php endif; ?>
<?php else: ?>
  <?php if (!empty($d['kpis'])): ?><div class="grid g4 mb"><?php foreach ($d['kpis'] as [$l, $v]): ?><div class="kpi"><div class="lbl"><?= h($l) ?></div><div class="val" style="font-size:20px"><?= h($v) ?></div></div><?php endforeach; ?></div><?php endif; ?>
  <?php foreach ($d['tables'] ?? [] as $t): ?><h2><?= h($t['title']) ?></h2><div class="tbl-wrap"><table class="tbl compact"><thead><tr><?php foreach ($t['columns'] as $c): ?><th><?= h($c) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($t['rows'] as $row): ?><tr><?php foreach ($row as $c): ?><td><?= h($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if (!$t['rows']): ?><tr><td colspan="<?= count($t['columns']) ?>" class="empty">—</td></tr><?php endif; ?></tbody></table></div><?php endforeach; ?>
<?php endif; ?>
<?php if ($r['notes']): ?><h2><?= _t('ملاحظات', 'Notes') ?></h2><div style="white-space:pre-wrap"><?= h($r['notes']) ?></div><?php endif; ?>
<div class="stamp"><?= _t('أُصدر بواسطة', 'Issued by') ?> <?= h($d['generated_by'] ?? user_name((int) $r['generated_by'])) ?> · <?= fmt_dt($r['generated_at']) ?> · <?= _t('رقم التقرير', 'Report no.') ?> <?= (int) $r['id'] ?> · <?= _t('الحالة', 'Status') ?>: <?= st('report_status', $r['status']) ?><?= $r['approved_at'] ? ' (' . fmt_dt($r['approved_at']) . ')' : '' ?> · <?= _t('بيانات مجمدة وقت الإصدار', 'Data frozen at issue time') ?><?= $r['is_demo'] ? ' · <b>' . _t('تقرير ببيانات افتراضية', 'DEMO DATA') . '</b>' : '' ?></div>
