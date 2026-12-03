<?php include APP . '/views/partials/project_header.php'; ?>
<div class="ph"><h1><?= _t('استيراد المهام من ملف CSV', 'Import tasks from CSV') ?></h1></div>
<div class="card"><div class="card-b">
<p><?= _t('الأعمدة المدعومة (السطر الأول عناوين):', 'Supported columns (header row):') ?> <code>wbs_code, name, parent_wbs, assignee_username, start_date, end_date, weight, progress, status</code></p>
<p class="muted"><?= _t('التواريخ بصيغة YYYY-MM-DD. يمكن تصدير الخطة من Microsoft Project أو Excel بصيغة CSV UTF-8.', 'Dates as YYYY-MM-DD. Export from MS Project/Excel as CSV UTF-8.') ?></p>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="fg mb"><input type="file" name="file" accept=".csv" required></div><button class="btn primary"><?= _t('استيراد', 'Import') ?></button> <a class="btn" href="<?= url('tasks/export', ['project_id' => $p['id']]) ?>"><?= _t('تنزيل نموذج من الخطة الحالية', 'Download current plan as template') ?></a></form>
</div></div>
