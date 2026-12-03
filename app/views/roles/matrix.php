<div class="report-doc" style="max-width:none">
<div class="rh"><div><h1 style="margin:0;color:var(--brand)"><?= _t('مصفوفة الأدوار والصلاحيات', 'Roles & permissions matrix') ?></h1><div class="muted"><?= h(setting('org_name_ar')) ?> · <?= date('Y-m-d H:i') ?> · <?= _t('دليل إثبات المتطلب 5.11.2-3', 'Evidence for 5.11.2-3') ?></div></div><?php if (setting('logo_file')): ?><img src="<?= url('branding/logo') ?>" alt=""><?php endif; ?></div>
<?php if (!req('print')): ?><p class="no-print"><a class="btn" target="_blank" href="<?= url('roles/matrix', ['print' => 1]) ?>"><?= icon('print') ?><?= _t('نسخة للطباعة', 'Printable') ?></a></p><?php endif; ?>
<div class="tbl-wrap"><table class="tbl compact matrix"><thead><tr><th style="writing-mode:initial;transform:none;height:auto;min-width:220px"><?= _t('الصلاحية', 'Permission') ?></th><?php foreach ($roles as $r): ?><th><?= h(ln($r)) ?><?= $r['scope_level'] === 'project' ? ' ▪' : '' ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach (Perm::catalog() as [$g, $list]): ?><tr><td class="g" colspan="<?= count($roles) + 1 ?>"><?= h($g) ?></td></tr><?php foreach ($list as $code => $l): ?><tr><td><?= h($l) ?></td><?php foreach ($roles as $r): ?><td><?= !empty($map[$r['id']][$code]) ? '<span class="ok">✓</span>' : '<span class="no">·</span>' ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php endforeach; ?>
</tbody></table></div>
<div class="stamp">▪ <?= _t('دور على مستوى المشروع (يُسند لكل عضو في كل مشروع بشكل مستقل)', 'Project-level role (assigned per member per project)') ?></div>
</div>
