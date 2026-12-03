<?php $owner = (int) $r['requested_by'] === uid(); $reviewer = can('requests.review'); ?>
<div class="ph"><div><div class="crumbs"><a href="<?= url('requests/index') ?>"><?= _t('طلبات المشاريع', 'Requests') ?></a></div><h1><?= h($r['title']) ?> <?= badge('request_status', $r['status']) ?></h1><div class="sub"><?= h($r['ref_no']) ?> · <?= h(user_name((int) $r['requested_by'])) ?> · <?= h(unit_name($r['unit_id'])) ?></div></div>
<div class="ph-actions">
  <?php if ($owner && in_array($r['status'], ['draft', 'returned'], true)): ?>
    <a class="btn" href="<?= url('requests/form', ['id' => $r['id']]) ?>"><?= icon('edit') ?><?= _t('تعديل', 'Edit') ?></a>
    <form method="post" action="<?= url('requests/submit', ['id' => $r['id']]) ?>" class="inline"><?= csrf_field() ?><button class="btn primary"><?= icon('check') ?><?= _t('تقديم للاعتماد', 'Submit') ?></button></form>
    <?php if ($r['status'] === 'draft'): ?><form method="post" action="<?= url('requests/delete', ['id' => $r['id']]) ?>" class="inline" data-confirm="<?= h(_t('حذف المسودة؟', 'Delete draft?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= icon('trash') ?></button></form><?php endif; ?>
  <?php endif; ?>
  <?php if ($r['project_id']): ?><a class="btn gold" href="<?= url('projects/view', ['id' => $r['project_id']]) ?>"><?= icon('folder') ?><?= _t('فتح المشروع', 'Open project') ?></a><?php endif; ?>
</div></div>
<div class="grid g21"><div>
  <div class="card"><div class="card-b"><dl class="dl">
    <dt><?= _t('نوع المشروع', 'Type') ?></dt><dd><?= h(lookup_name($r['category_id'])) ?></dd>
    <dt><?= _t('الهدف الاستراتيجي', 'Strategic objective') ?></dt><dd><?= h(CrudDefs::options('objectives')[$r['objective_id']] ?? '—') ?></dd>
    <dt><?= _t('الجهة المستفيدة', 'Beneficiary') ?></dt><dd><?= h($r['beneficiary'] ?: '—') ?></dd>
    <dt><?= _t('الأهداف', 'Objectives') ?></dt><dd><?= h($r['objectives']) ?></dd>
    <dt><?= _t('المبررات', 'Justification') ?></dt><dd><?= h($r['justification']) ?></dd>
    <dt><?= _t('النطاق', 'Scope') ?></dt><dd><?= h($r['scope'] ?: '—') ?></dd>
    <dt><?= _t('الميزانية التقديرية', 'Est. budget') ?></dt><dd><?= fmt_money($r['est_budget']) ?></dd>
    <dt><?= _t('المدة المتوقعة', 'Duration') ?></dt><dd><?= (int) $r['est_duration_months'] ?> <?= _t('شهر', 'months') ?></dd>
    <dt><?= _t('الأثر المؤسسي', 'Impact') ?></dt><dd><?= h($r['impact'] ?: '—') ?></dd>
  </dl></div></div>
  <?php if ($reviewer && $criteria): ?>
  <div class="card"><div class="card-h"><h3><?= icon('chart') ?> <?= _t('تقييم الطلب وترتيب الأولوية', 'Evaluation & prioritisation') ?></h3><span class="badge b-teal"><?= _t('الدرجة', 'Score') ?>: <?= fmt_num($r['priority_score'], 1) ?> / 100</span></div><div class="card-b">
    <?php if (in_array($r['status'], ['under_review', 'submitted', 'approved'], true)): ?>
    <form method="post" action="<?= url('requests/score', ['id' => $r['id']]) ?>"><?= csrf_field() ?>
      <table class="tbl compact mb"><thead><tr><th><?= _t('المعيار', 'Criterion') ?></th><th class="num"><?= _t('الوزن', 'Weight') ?></th><th><?= _t('تقييمي (0-5)', 'My score (0-5)') ?></th></tr></thead>
      <?php foreach ($criteria as $c): ?><tr><td><?= h(ln($c)) ?></td><td class="num"><?= fmt_num($c['weight']) ?>%</td><td><select name="score[<?= $c['id'] ?>]" style="max-width:90px"><?= select_options([0 => 0, 1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5], $mine[$c['id']] ?? 3, false) ?></select></td></tr><?php endforeach; ?></table>
      <button class="btn primary"><?= _t('حفظ التقييم', 'Save evaluation') ?></button>
    </form>
    <?php endif; ?>
    <?php if ($scores): $by = []; foreach ($scores as $s) $by[$s['user_id']][] = $s; ?><div class="mt"><small class="muted"><?= _t('تقييمات المراجعين', 'Reviewer scores') ?>:</small><?php foreach ($by as $u => $ss): ?><div><b><?= h(user_name((int) $u)) ?></b>: <?php foreach ($ss as $s): ?><span class="tag"><?= h(ln($s)) ?> = <?= (int) $s['score'] ?></span><?php endforeach; ?></div><?php endforeach; ?></div><?php endif; ?>
  </div></div>
  <?php endif; ?>
</div><div>
  <?php include APP . '/views/partials/approval_box.php'; ?>
  <?php if ($reviewer && $r['status'] === 'approved'): ?>
  <div class="card"><div class="card-h"><h3><?= _t('تحويل إلى مشروع رسمي', 'Convert to project') ?></h3></div><div class="card-b">
    <p class="muted" style="font-size:13px"><?= _t('يتم إنشاء المشروع وميثاقه المبدئي تلقائيًا من بيانات الطلب دون إعادة إدخال.', 'Project and draft charter are created from the request data.') ?></p>
    <form method="post" action="<?= url('requests/convert', ['id' => $r['id']]) ?>"><?= csrf_field() ?>
      <div class="fg mb"><label><?= _t('مدير المشروع', 'Project manager') ?></label><select name="manager_id" required><?= select_options(users_options(), uid(), false) ?></select></div>
      <div class="fg mb"><label><?= _t('راعي المشروع', 'Sponsor') ?></label><select name="sponsor_id"><?= select_options(users_options(), null) ?></select></div>
      <button class="btn primary" style="width:100%;justify-content:center"><?= icon('folder') ?><?= _t('إنشاء المشروع', 'Create project') ?></button>
    </form>
  </div></div>
  <?php endif; ?>
</div></div>
