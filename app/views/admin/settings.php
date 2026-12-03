<div class="ph"><div><h1><?= _t('الإعدادات العامة والهوية البصرية', 'General settings & branding') ?></h1><div class="sub"><?= _t('التحكم المركزي في المنصة دون الحاجة لإعادة البرمجة', 'Central configuration without code changes') ?></div></div>
<div class="ph-actions"><a class="btn" href="<?= url('crud/index', ['e' => 'lookups']) ?>"><?= _t('التصنيفات والقوائم', 'Classifications') ?></a><a class="btn" href="<?= url('workflows/index') ?>"><?= _t('مسارات الاعتماد', 'Workflows') ?></a></div></div>
<form method="post" action="<?= url('admin/save') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid g2">
<div class="card"><div class="card-h"><h3><?= _t('الهوية البصرية', 'Branding') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('اسم النظام بالعربية', 'System name (AR)') ?></label><input type="text" name="system_name_ar" value="<?= h($s['system_name_ar']) ?>"></div>
  <div class="fg"><label><?= _t('اسم النظام بالإنجليزية', 'System name (EN)') ?></label><input type="text" name="system_name_en" value="<?= h($s['system_name_en']) ?>"></div>
  <div class="fg"><label><?= _t('اسم الجهة بالعربية', 'Organisation (AR)') ?></label><input type="text" name="org_name_ar" value="<?= h($s['org_name_ar']) ?>"></div>
  <div class="fg"><label><?= _t('اسم الجهة بالإنجليزية', 'Organisation (EN)') ?></label><input type="text" name="org_name_en" value="<?= h($s['org_name_en']) ?>"></div>
  <div class="fg"><label><?= _t('اللون الرئيسي', 'Primary colour') ?></label><input type="text" name="color_primary" value="<?= h($s['color_primary']) ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('اللون الثانوي', 'Secondary colour') ?></label><input type="text" name="color_secondary" value="<?= h($s['color_secondary']) ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('لون القائمة الجانبية', 'Sidebar colour') ?></label><input type="text" name="color_sidebar" value="<?= h($s['color_sidebar']) ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('اللغة الافتراضية', 'Default language') ?></label><select name="default_lang"><?= select_options(['ar' => 'العربية', 'en' => 'English'], $s['default_lang'], false) ?></select></div>
  <div class="fg"><label><?= _t('الشعار', 'Logo') ?></label><input type="file" name="logo" accept="image/*"><?php if (setting('logo_file')): ?><div class="help"><img src="<?= url('branding/logo') ?>" style="max-height:40px;vertical-align:middle"> <label class="chk"><input type="checkbox" name="remove_logo" value="1"> <?= _t('إزالة', 'Remove') ?></label></div><?php endif; ?></div>
  <div class="fg"><label><?= _t('أيقونة المتصفح', 'Favicon') ?></label><input type="file" name="favicon" accept="image/*"></div>
  <div class="fg full"><label><?= _t('عنوان النظام (للروابط في البريد)', 'Base URL') ?></label><input type="url" name="base_url" value="<?= h($s['base_url']) ?>" dir="ltr"></div>
</div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('أمن المعلومات', 'Security') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('مهلة الجلسة (دقيقة)', 'Session timeout (min)') ?></label><input type="number" name="session_timeout_min" value="<?= h($s['session_timeout_min']) ?>"></div>
  <div class="fg"><label><?= _t('الحد الأدنى لطول كلمة المرور', 'Min password length') ?></label><input type="number" name="password_min_length" value="<?= h($s['password_min_length']) ?>"></div>
  <div class="fg"><label><?= _t('محاولات الدخول قبل القفل', 'Attempts before lock') ?></label><input type="number" name="max_login_attempts" value="<?= h($s['max_login_attempts']) ?>"></div>
  <div class="fg"><label><?= _t('الحد الأقصى للمرفق (MB)', 'Max upload (MB)') ?></label><input type="number" name="upload_max_mb" value="<?= h($s['upload_max_mb']) ?>"></div>
  <div class="fg full"><label><?= _t('نطاق CORS المسموح لواجهات API (اختياري)', 'API CORS origin (optional)') ?></label><input type="text" name="api_cors_origin" value="<?= h($s['api_cors_origin']) ?>" dir="ltr"></div>
</div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('قواعد الاحتساب والتنبيهات', 'Calculation & alert rules') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label><?= _t('انحراف "يحتاج انتباه" (%)', 'At-risk gap (%)') ?></label><input type="number" name="health_amber_gap" value="<?= h($s['health_amber_gap']) ?>"></div>
  <div class="fg"><label><?= _t('انحراف "متعثر" (%)', 'Off-track gap (%)') ?></label><input type="number" name="health_red_gap" value="<?= h($s['health_red_gap']) ?>"></div>
  <div class="fg"><label><?= _t('أيام عدم التحديث قبل التنبيه', 'Stale days') ?></label><input type="number" name="stale_days" value="<?= h($s['stale_days']) ?>"></div>
  <div class="fg"><label><?= _t('يوم التذكير بالتقرير الشهري', 'Monthly report reminder day') ?></label><input type="number" name="report_reminder_day" value="<?= h($s['report_reminder_day']) ?>"></div>
  <div class="fg"><label><?= _t('مهلة الاعتماد الافتراضية (أيام)', 'Default approval SLA (days)') ?></label><input type="number" name="default_sla_days" value="<?= h($s['default_sla_days']) ?>"></div>
  <div class="fg"><label><?= _t('تجميع البرامج والمحافظ حسب', 'Roll-up weighting') ?></label><select name="rollup_weight"><?= select_options(['weight' => _t('وزن المشروع', 'Project weight'), 'budget' => _t('الميزانية المعتمدة', 'Approved budget')], $s['rollup_weight'], false) ?></select></div>
</div></div></div>
<div class="card"><div class="card-h"><h3><?= _t('البريد والمهام المجدولة', 'Email & scheduler') ?></h3></div><div class="card-b"><div class="form-grid">
  <div class="fg"><label class="chk"><input type="checkbox" name="mail_enabled" value="1" <?= $s['mail_enabled'] === '1' ? 'checked' : '' ?>> <?= _t('إرسال الإشعارات بالبريد (mail())', 'Send notifications by email') ?></label></div>
  <div class="fg"><label><?= _t('بريد المرسل', 'From address') ?></label><input type="email" name="mail_from" value="<?= h($s['mail_from']) ?>" dir="ltr"></div>
  <div class="fg full"><label class="chk"><input type="checkbox" name="cron_on_visit" value="1" <?= $s['cron_on_visit'] !== '0' ? 'checked' : '' ?>> <?= _t('تشغيل المهام المجدولة تلقائيًا مع الزيارات (للاستضافات بدون Cron) – مرة كل ساعة', 'Run scheduler on page visits (hosts without cron) – hourly') ?></label></div>
  <div class="fg full"><label><?= _t('أمر Cron اليومي', 'Daily cron command') ?></label><code style="display:block;padding:6px">php <?= h(ROOT) ?>/cron.php</code><label class="mt"><?= _t('أو رابط', 'or URL') ?></label><code style="display:block;padding:6px;word-break:break-all">cron.php?key=<?= h($cronKey) ?></code><div class="help"><?= _t('آخر تشغيل كامل', 'Last full run') ?>: <?= h(setting('cron_last_full_run', '—')) ?></div></div>
</div></div></div>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ الإعدادات', 'Save settings') ?></button></div></form>
<div class="grid g2 mt">
<div class="card"><div class="card-h"><h3><?= _t('المهام المجدولة', 'Scheduler') ?></h3></div><div class="card-b"><form method="post" action="<?= url('admin/cron') ?>"><?= csrf_field() ?><p class="muted"><?= _t('إعادة احتساب الإنجاز، حفظ اللقطات التاريخية، إرسال التنبيهات والتصعيد.', 'Recalculate progress, snapshots, alerts & escalations.') ?></p><button class="btn"><?= _t('تشغيل الآن', 'Run now') ?></button></form></div></div>
<div class="card"><div class="card-h"><h3><?= _t('البيانات الافتراضية', 'Demo data') ?></h3></div><div class="card-b"><p><?= _t('مشاريع افتراضية', 'Demo projects') ?>: <b><?= $stats['demo'] ?></b> · <?= _t('مشاريع فعلية', 'Real projects') ?>: <b><?= $stats['real'] ?></b></p>
<?php if ($stats['demo']): ?><form method="post" action="<?= url('admin/purge') ?>" class="filters" style="margin:0"><?= csrf_field() ?><div class="fg"><input type="text" name="confirm" placeholder="DELETE" dir="ltr"></div><button class="btn danger"><?= _t('حذف جميع البيانات الافتراضية', 'Delete all demo data') ?></button></form><div class="help"><?= _t('يحذف المشاريع والمستخدمين والمحافظ والتقارير الافتراضية والوحدات التي يبدأ رمزها بـ D-', 'Removes demo projects, users, portfolios, reports and units coded D-*') ?></div><?php endif; ?>
<form method="post" action="<?= url('admin/save') ?>" class="mt"><?= csrf_field() ?><?php foreach (AdminController::KEYS as $k) if ($k !== 'hide_demo_banner' && !in_array($k, ['mail_enabled', 'cron_on_visit'], true)) echo '<input type="hidden" name="' . h($k) . '" value="' . h($s[$k]) . '">'; ?><input type="hidden" name="mail_enabled" value="<?= h($s['mail_enabled']) ?>"><input type="hidden" name="cron_on_visit" value="<?= h($s['cron_on_visit'] ?: '1') ?>"><label class="chk"><input type="checkbox" name="hide_demo_banner" value="1" <?= $s['hide_demo_banner'] === '1' ? 'checked' : '' ?> class="autosubmit"> <?= _t('إخفاء شريط تنبيه البيانات الافتراضية', 'Hide demo-data banner') ?></label></form></div></div>
</div>
