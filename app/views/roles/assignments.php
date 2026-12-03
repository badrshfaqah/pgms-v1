<div class="report-doc" style="max-width:none">
<div class="rh"><div><h1 style="margin:0;color:var(--brand)"><?= _t('ضبط صلاحيات فرق المشاريع والإدارات', 'Project team & unit permission control') ?></h1><div class="muted"><?= date('Y-m-d H:i') ?> · <?= _t('دليل إثبات المتطلب 5.11.2-3', 'Evidence for 5.11.2-3') ?></div></div><?php if (setting('logo_file')): ?><img src="<?= url('branding/logo') ?>" alt=""><?php endif; ?></div>
<?php if (!req('print')): ?><p class="no-print"><a class="btn" target="_blank" href="<?= url('roles/assignments', ['print' => 1]) ?>"><?= icon('print') ?><?= _t('نسخة للطباعة', 'Printable') ?></a></p><?php endif; ?>
<h2><?= _t('الأدوار التنظيمية حسب النطاق', 'Organisational roles by scope') ?></h2>
<table class="tbl compact"><thead><tr><th><?= _t('الموظف', 'Employee') ?></th><th><?= _t('إدارته', 'Home unit') ?></th><th><?= _t('الدور', 'Role') ?></th><th><?= _t('النطاق', 'Scope') ?></th></tr></thead>
<?php foreach ($grants as $g): ?><tr><td><?= h(lang() === 'en' && $g['full_name_en'] ? $g['full_name_en'] : $g['full_name_ar']) ?></td><td><?= h(unit_name($g['unit_id'])) ?></td><td><?= h(ln($g)) ?></td><td><?= st('scope_type', $g['scope_type']) ?><?= $g['scope_type'] === 'unit' ? ': ' . h(unit_name($g['scope_id'])) : '' ?></td></tr><?php endforeach; ?></table>
<h2><?= _t('أدوار أعضاء فرق المشاريع وإداراتهم', 'Project team roles and their home units') ?></h2>
<table class="tbl compact"><thead><tr><th><?= _t('المشروع', 'Project') ?></th><th><?= _t('الإدارة المالكة', 'Owning unit') ?></th><th><?= _t('العضو', 'Member') ?></th><th><?= _t('إدارة العضو', 'Member unit') ?></th><th><?= _t('الدور في المشروع', 'Project role') ?></th></tr></thead>
<?php foreach ($members as $m): ?><tr><td><?= h($m['code'] . ' – ' . $m['pname']) ?></td><td><?= h(unit_name($m['owner_unit_id'])) ?></td><td><?= h(user_name((int) $m['user_id'])) ?></td><td><?= h(unit_name($m['unit_id'])) ?></td><td><?= h(ln($m)) ?></td></tr><?php endforeach; ?></table>
</div>
