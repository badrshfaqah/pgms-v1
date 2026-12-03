<?php
$u = Auth::user();
$sysName = ln(['name_ar' => setting('system_name_ar', 'منصة إدارة وحوكمة المشاريع'), 'name_en' => setting('system_name_en', 'Project Governance Platform')]);
$orgName = ln(['name_ar' => setting('org_name_ar', 'هيئة الإذاعة والتلفزيون'), 'name_en' => setting('org_name_en', 'Saudi Broadcasting Authority')]);
$route = $_GET['r'] ?? '';
$unread = $u ? (int) DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
$pendingAppr = $u ? (int) DB::val("SELECT COUNT(*) FROM approval_actions WHERE approver_id = ? AND status = 'pending'", [$u['id']]) : 0;
$isDemoData = (int) DB::val('SELECT COUNT(*) FROM projects WHERE is_demo = 1') > 0;

$nav = [
    [null, 'my/index', 'home', _t('صفحتي', 'My workspace'), true],
    [_t('لوحات القيادة', 'Dashboards'), null, null, null, can('dashboard.executive') || can('dashboard.pmo') || can('dashboard.unit') || can('dashboard.governance')],
    [null, 'dashboard/executive', 'chart', _t('لوحة الإدارة العليا', 'Executive'), can('dashboard.executive')],
    [null, 'dashboard/pmo', 'layers', _t('لوحة مكتب المشاريع', 'PMO'), can('dashboard.pmo')],
    [null, 'dashboard/unit', 'tree', _t('لوحة القطاع / الإدارة', 'Sector / unit'), can('dashboard.unit')],
    [null, 'dashboard/governance', 'shield', _t('لوحة الحوكمة والرقابة', 'Governance'), can('dashboard.governance')],
    [_t('إدارة المشاريع', 'Project management'), null, null, null, true],
    [null, 'requests/index', 'inbox', _t('بوابة طلب المشاريع', 'Project requests'), true],
    [null, 'portfolios/index', 'layers', _t('المحافظ والبرامج', 'Portfolios & programs'), can('portfolios.view')],
    [null, 'projects/index', 'folder', _t('المشاريع', 'Projects'), can('projects.view')],
    [null, 'approvals/index', 'check', _t('الاعتمادات', 'Approvals') . ($pendingAppr ? " <b class='nav-count'>$pendingAppr</b>" : ''), true],
    [null, 'my/tasks', 'flag', _t('مهامي', 'My tasks'), true],
    [null, 'meetings/index', 'calendar', _t('الاجتماعات والقرارات', 'Meetings & decisions'), can('meetings.manage') || can('projects.view')],
    [null, 'reports/index', 'file', _t('التقارير', 'Reports'), can('reports.view')],
    [null, 'strategy/index', 'target', _t('الأهداف الاستراتيجية', 'Strategic objectives'), can('portfolios.view') || can('strategy.manage')],
    [_t('الحوكمة والتكامل', 'Governance & integration'), null, null, null, can('compliance.view') || can('integrations.manage') || can('audit.view')],
    [null, 'compliance/index', 'award', _t('مركز الامتثال 5.11.2', 'Compliance 5.11.2'), can('compliance.view')],
    [null, 'integrations/index', 'link', _t('مركز التكامل', 'Integration center'), can('integrations.manage')],
    [null, 'admin/audit', 'eye', _t('سجل التدقيق', 'Audit log'), can('audit.view')],
    [_t('إدارة النظام', 'Administration'), null, null, null, can('org.manage') || can('users.manage') || can('roles.manage') || can('settings.manage') || can('workflows.manage')],
    [null, 'org/index', 'tree', _t('الهيكل التنظيمي', 'Org structure'), can('org.manage')],
    [null, 'users/index', 'users', _t('المستخدمون', 'Users'), can('users.manage')],
    [null, 'roles/index', 'shield', _t('الأدوار والصلاحيات', 'Roles & permissions'), can('roles.manage')],
    [null, 'workflows/index', 'check', _t('مسارات الاعتماد ودورات الحياة', 'Workflows & lifecycles'), can('workflows.manage')],
    [null, 'admin/settings', 'settings', _t('الإعدادات والهوية', 'Settings & branding'), can('settings.manage')],
];
$curCtl = explode('/', $route)[0] ?? '';
?><!doctype html>
<html lang="<?= lang() ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(($title ?? '') . ' | ' . $sysName) ?></title>
<link rel="stylesheet" href="assets/css/app.css?v=<?= PGMS_VERSION ?>">
<style>:root{--brand:<?= h(setting('color_primary', '#0b5c4b')) ?>;--brand-2:<?= h(setting('color_secondary', '#c59d5f')) ?>;--side:<?= h(setting('color_sidebar', '#0e2a2a')) ?>}</style>
<?php if (setting('favicon')): ?><link rel="icon" href="<?= url('branding/logo', ['k' => 'favicon']) ?>"><?php endif; ?>
</head>
<body>
<div class="app">
  <aside class="side" id="side">
    <div class="brand">
      <?php if (setting('logo_file')): ?>
        <img src="<?= url('branding/logo') ?>" alt="logo" class="brand-logo">
      <?php else: ?>
        <div class="brand-mark"><?= icon('layers') ?></div>
      <?php endif; ?>
      <div class="brand-txt"><b><?= h($sysName) ?></b><small><?= h($orgName) ?></small></div>
    </div>
    <nav class="nav">
      <?php foreach ($nav as [$section, $r, $ic, $label, $show]): if (!$show) continue; ?>
        <?php if ($section): ?><div class="nav-sec"><?= h($section) ?></div>
        <?php else: $active = $r === $route || ($curCtl && explode('/', $r)[0] === $curCtl && !in_array($curCtl, ['dashboard', 'my', 'admin'], true)); ?>
          <a href="<?= url($r) ?>" class="<?= $active ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $label ?></span></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">v<?= PGMS_VERSION ?></div>
  </aside>
  <div class="main">
    <header class="top">
      <button class="icon-btn only-m" onclick="document.getElementById('side').classList.toggle('open')"><?= icon('menu') ?></button>
      <form class="search" action="index.php" method="get">
        <input type="hidden" name="r" value="projects/index">
        <?= icon('search') ?><input name="q" placeholder="<?= h(_t('بحث في المشاريع...', 'Search projects...')) ?>" value="<?= h($_GET['q'] ?? '') ?>">
      </form>
      <div class="top-actions">
        <a class="icon-btn" href="<?= url('my/lang', ['l' => lang() === 'ar' ? 'en' : 'ar']) ?>" title="Language"><?= icon('globe') ?><span class="lang-lbl"><?= lang() === 'ar' ? 'EN' : 'ع' ?></span></a>
        <a class="icon-btn" href="<?= url('notifications/index') ?>" title="<?= h(_t('الإشعارات', 'Notifications')) ?>"><?= icon('bell') ?><?php if ($unread): ?><i class="dot-count"><?= $unread > 99 ? '99+' : $unread ?></i><?php endif; ?></a>
        <div class="user-menu">
          <button class="user-btn" onclick="this.parentNode.classList.toggle('open')"><span class="avatar"><?= h(mb_substr(user_name($u), 0, 1)) ?></span><span class="hide-m"><?= h(user_name($u)) ?></span></button>
          <div class="dropdown">
            <a href="<?= url('my/profile') ?>"><?= icon('users') ?><?= _t('ملفي الشخصي', 'My profile') ?></a>
            <a href="<?= url('my/password') ?>"><?= icon('shield') ?><?= _t('تغيير كلمة المرور', 'Change password') ?></a>
            <a href="<?= url('my/delegation') ?>"><?= icon('users') ?><?= _t('التفويض', 'Delegation') ?></a>
            <a href="<?= url('auth/logout') ?>"><?= icon('logout') ?><?= _t('تسجيل الخروج', 'Sign out') ?></a>
          </div>
        </div>
      </div>
    </header>
    <?php if ($isDemoData && setting('hide_demo_banner') !== '1'): ?>
      <div class="demo-banner"><?= icon('alert') ?> <?= _t('النظام يحتوي على بيانات افتراضية لأغراض العرض والاختبار — لا تُحتسب في مركز الامتثال. يمكن حذفها من الإعدادات.', 'Demo data present for testing — excluded from compliance evidence. Remove it from Settings.') ?></div>
    <?php endif; ?>
    <main class="content">
      <?php foreach (flashes() as [$t, $m]): ?><div class="alert a-<?= h($t) ?>"><?= h($m) ?></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script>window.PGMS={csrf:<?= json_encode(Csrf::token()) ?>,lang:<?= json_encode(lang()) ?>,rtl:<?= is_rtl() ? 'true' : 'false' ?>};</script>
<script src="assets/js/app.js?v=<?= PGMS_VERSION ?>"></script>
</body>
</html>
