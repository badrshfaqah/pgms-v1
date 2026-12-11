<?php
/** @var array $p  @var string $tab */
$tabs = [
    'overview' => [_t('نظرة عامة', 'Overview'), url('projects/view', ['id' => $p['id']])],
    'charter' => [_t('الميثاق', 'Charter'), url('projects/charter', ['id' => $p['id']])],
    'plan' => [_t('الخطة و Gantt', 'Plan & Gantt'), url('projects/plan', ['id' => $p['id']])],
    'milestones' => [_t('المعالم والمخرجات', 'Milestones & deliverables'), url('projects/milestones', ['id' => $p['id']])],
    'tasks' => [_t('المهام', 'Tasks'), url('tasks/board', ['project_id' => $p['id']])],
    'team' => [_t('الفريق والصلاحيات', 'Team & permissions'), url('projects/team', ['id' => $p['id']])],
    'risks' => [_t('المخاطر والمشكلات', 'Risks & issues'), url('crud/index', ['e' => 'risks', 'project_id' => $p['id']])],
    'changes' => [_t('طلبات التغيير', 'Changes'), url('crud/index', ['e' => 'changes', 'project_id' => $p['id']])],
    'finance' => [_t('المالية', 'Finance'), url('projects/finance', ['id' => $p['id']]), 'finance.view'],
    'meetings' => [_t('الاجتماعات', 'Meetings'), url('meetings/index', ['project_id' => $p['id']])],
    'documents' => [_t('المستندات', 'Documents'), url('documents/index', ['project_id' => $p['id']]), 'documents.view'],
    'reports' => [_t('التقارير', 'Reports'), url('reports/index', ['project_id' => $p['id']]), 'reports.view'],
    'closure' => [_t('الإغلاق والمنافع', 'Closure & benefits'), url('projects/closure', ['id' => $p['id']])],
    'history' => [_t('السجل', 'History'), url('projects/history', ['id' => $p['id']])],
];
$phases = Lifecycle::phases($p);
$curIdx = -1;
foreach ($phases as $i => $ph) if ((int) $ph['id'] === (int) $p['phase_id']) $curIdx = $i;
?>
<div class="crumbs"><a href="<?= url('projects/index') ?>"><?= _t('المشاريع', 'Projects') ?></a>
<?php if ($p['program_id']): $pg = DB::row('SELECT * FROM programs WHERE id = ?', [$p['program_id']]); ?> / <a href="<?= url('portfolios/program', ['id' => $p['program_id']]) ?>"><?= h(ln($pg)) ?></a><?php endif; ?>
<?php if ($p['parent_id']): $pp = DB::row('SELECT id, name_ar, name_en FROM projects WHERE id = ?', [$p['parent_id']]); ?> / <a href="<?= url('projects/view', ['id' => $pp['id']]) ?>"><?= h(ln($pp)) ?></a><?php endif; ?>
</div>
<div class="proj-head">
  <div class="row">
    <div style="flex:1;min-width:280px">
      <h1 style="margin-bottom:4px"><?= health_dot($p['health']) ?> <?= h(ln($p)) ?></h1>
      <div><span class="tag"><?= h($p['code']) ?></span> <?= badge('project_status', $p['status']) ?> <?= badge('priority', $p['priority']) ?> <span class="tag"><?= h(lookup_name($p['category_id'])) ?></span> <?php if ($p['is_demo']): ?><span class="badge b-amber"><?= _t('بيانات افتراضية', 'Demo') ?></span><?php endif; ?></div>
      <div class="meta">
        <span><?= _t('مدير المشروع', 'PM') ?>: <b><?= h(user_name((int) $p['manager_id'])) ?></b></span>
        <span><?= _t('الراعي', 'Sponsor') ?>: <b><?= h(user_name((int) $p['sponsor_id'])) ?></b></span>
        <span><?= _t('الإدارة المالكة', 'Owning unit') ?>: <b><?= h(unit_name($p['owner_unit_id'])) ?></b></span>
        <span><?= _t('المدة', 'Duration') ?>: <b><?= fmt_date($p['start_date']) ?> → <?= fmt_date($p['end_date']) ?></b></span>
        <span><?= _t('الاكتمال المتوقع', 'Forecast') ?>: <b style="color:<?= $p['forecast_end'] && $p['end_date'] && $p['forecast_end'] > $p['end_date'] ? 'var(--red)' : 'inherit' ?>"><?= fmt_date($p['forecast_end']) ?></b></span>
      </div>
    </div>
    <div class="trio">
      <div><b><?= fmt_pct($p['progress_planned']) ?></b><small><?= _t('مخطط', 'Planned') ?></small></div>
      <div><b style="color:var(--brand)"><?= fmt_pct($p['progress_actual']) ?></b><small><?= _t('فعلي', 'Actual') ?></small></div>
      <div><b style="color:var(--green)"><?= fmt_pct($p['progress_approved']) ?></b><small><?= _t('معتمد', 'Approved') ?></small></div>
      <div><b style="color:<?= $p['spi'] !== null && $p['spi'] < 0.9 ? 'var(--red)' : 'inherit' ?>"><?= $p['spi'] !== null ? fmt_num($p['spi'], 2) : '—' ?></b><small>SPI</small></div>
    </div>
  </div>
  <?php if ($phases): ?>
  <div class="phases">
    <?php foreach ($phases as $i => $ph): ?><div class="phase <?= $i < $curIdx ? 'done' : ($i === $curIdx ? 'cur' : '') ?>" title="<?= h(st('gate_rule', $ph['gate_rule'])) ?>"><?= h(ln($ph)) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<div class="tabs">
  <?php foreach ($tabs as $tabKey => $tabDef): if (isset($tabDef[2]) && !can($tabDef[2], (int) $p['id'])) continue; ?>
    <a href="<?= $tabDef[1] ?>" class="<?= $tabKey === $tab ? 'on' : '' ?>"><?= h($tabDef[0]) ?></a>
  <?php endforeach; ?>
</div>
