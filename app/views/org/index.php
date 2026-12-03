<div class="ph"><div><h1><?= _t('الهيكل التنظيمي', 'Organisation structure') ?></h1><div class="sub"><?= _t('القطاعات والوكالات والإدارات والأقسام واللجان وفرق العمل ومكتب إدارة المشاريع – هيكل مرن قابل للتوسع', 'Flexible, extensible organisational tree') ?></div></div>
<div class="ph-actions"><a class="btn" href="<?= url('crud/index', ['e' => 'unit_types']) ?>"><?= _t('أنواع الوحدات', 'Unit types') ?></a><a class="btn primary" href="<?= url('org/form') ?>"><?= icon('plus') ?><?= _t('وحدة جديدة', 'New unit') ?></a></div></div>
<div class="card"><div class="card-b tree">
<?php
$render = function ($parent) use (&$render, $types, $counts, $pcounts) {
    $kids = Cache::unitChildren($parent);
    if (!$kids) return;
    echo '<ul>';
    foreach ($kids as $u) {
        echo '<li><span class="node" style="' . ($u['is_active'] ? '' : 'opacity:.5') . '">' . ($u['is_pmo'] ? icon('layers') : icon('tree')) . ' <b>' . h(ln($u)) . '</b> <small>' . h(ln($types[$u['type_id']] ?? null)) . ($u['code'] ? ' · ' . h($u['code']) : '') . '</small>';
        echo ' <small>· ' . icon('users') . ' ' . ($counts[$u['id']] ?? 0) . ' · ' . icon('folder') . ' ' . ($pcounts[$u['id']] ?? 0) . '</small>';
        if ($u['manager_id']) echo ' <small>· ' . _t('المدير', 'Head') . ': ' . h(user_name((int) $u['manager_id'])) . '</small>';
        echo ' <a class="btn sm" href="' . url('org/form', ['id' => $u['id']]) . '">' . icon('edit') . '</a><a class="btn sm" href="' . url('org/form', ['parent_id' => $u['id']]) . '">' . icon('plus') . '</a></span>';
        $render((int) $u['id']);
        echo '</li>';
    }
    echo '</ul>';
};
$render(0);
?>
</div></div>
