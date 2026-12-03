<div class="report-doc">
  <div class="rh">
    <div><h1 style="margin:0;color:var(--brand)"><?= h($r['title']) ?></h1><div class="muted"><?= h(ln(['name_ar' => setting('org_name_ar'), 'name_en' => setting('org_name_en')])) ?> – <?= h(ln(['name_ar' => setting('system_name_ar'), 'name_en' => setting('system_name_en')])) ?></div></div>
    <?php if (setting('logo_file')): ?><img src="<?= url('branding/logo') ?>" alt=""><?php endif; ?>
  </div>
  <?php include APP . '/views/reports/render.php'; ?>
</div>
