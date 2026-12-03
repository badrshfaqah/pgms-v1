<?php
$sysName = ln(['name_ar' => setting('system_name_ar', 'منصة إدارة وحوكمة المشاريع'), 'name_en' => setting('system_name_en', 'Project Governance Platform')]);
$orgName = ln(['name_ar' => setting('org_name_ar', 'هيئة الإذاعة والتلفزيون'), 'name_en' => setting('org_name_en', 'Saudi Broadcasting Authority')]);
?><!doctype html>
<html lang="<?= lang() ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title . ' | ' . $sysName) ?></title><link rel="stylesheet" href="assets/css/app.css?v=<?= PGMS_VERSION ?>">
<style>:root{--brand:<?= h(setting('color_primary', '#0b5c4b')) ?>;--brand-2:<?= h(setting('color_secondary', '#c59d5f')) ?>;--side:<?= h(setting('color_sidebar', '#0e2a2a')) ?>}</style></head>
<body><div class="login-page">
  <div class="login-art">
    <?php if (setting('logo_file')): ?><img src="<?= url('branding/logo') ?>" alt="" style="max-width:120px;background:#fff;border-radius:12px;padding:8px;margin-bottom:24px"><?php endif; ?>
    <h1><?= h($sysName) ?></h1>
    <p><?= h($orgName) ?></p>
    <p style="margin-top:30px;font-size:14px"><?= _t('منصة مركزية موحدة لإدارة المحافظ والبرامج والمشاريع وحوكمتها، من طلب المشروع حتى قياس المنافع، داعمة لمتطلبات معيار التحول الرقمي 5.11.2.', 'A central platform for portfolio, program & project governance – from request to benefits realisation.') ?></p>
  </div>
  <div class="login-box">
    <form method="post" action="<?= url('auth/login') ?>">
      <?= csrf_field() ?>
      <h2><?= _t('تسجيل الدخول', 'Sign in') ?></h2>
      <p class="muted"><?= _t('أدخل بيانات حسابك للمتابعة', 'Enter your credentials') ?></p>
      <?php if ($error): ?><div class="alert a-error"><?= h($error) ?></div><?php endif; ?>
      <div class="fg mb"><label><?= _t('اسم المستخدم أو البريد', 'Username or email') ?></label><input type="text" name="username" autocomplete="username" required autofocus dir="ltr"></div>
      <div class="fg mb"><label><?= _t('كلمة المرور', 'Password') ?></label><input type="password" name="password" autocomplete="current-password" required dir="ltr"></div>
      <button class="btn primary" style="width:100%;justify-content:center;padding:10px"><?= _t('دخول', 'Sign in') ?></button>
      <p style="margin-top:18px;text-align:center"><a href="<?= url('my/lang', ['l' => lang() === 'ar' ? 'en' : 'ar']) ?>"><?= lang() === 'ar' ? 'English' : 'العربية' ?></a></p>
    </form>
  </div>
</div></body></html>
