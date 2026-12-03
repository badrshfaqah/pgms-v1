<?php
/**
 * PGMS web installer. Delete or protect this folder after installation.
 */
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('PGMS_VERSION', '1.0.0');
session_start();

$cfgFile = ROOT . '/config/config.php';
$locked = is_file($cfgFile);

$checks = [
    ['PHP ≥ 8.0', version_compare(PHP_VERSION, '8.0.0', '>=')],
    ['PDO MySQL', extension_loaded('pdo_mysql')],
    ['mbstring', extension_loaded('mbstring')],
    ['openssl', extension_loaded('openssl')],
    ['json', extension_loaded('json')],
    ['zip (حزمة الأدلة – اختياري)', extension_loaded('zip')],
    ['curl (التكاملات الصادرة – اختياري)', extension_loaded('curl')],
    ['config/ قابل للكتابة', is_writable(ROOT . '/config')],
    ['storage/ قابل للكتابة', is_writable(STORAGE) && is_writable(STORAGE . '/uploads')],
];
$required = [0, 1, 2, 3, 4, 7, 8];
$ok = true;
foreach ($required as $i) $ok = $ok && $checks[$i][1];

$error = ''; $done = false;
if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST' && $ok) {
    if (!hash_equals($_SESSION['inst_csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        $error = 'انتهت صلاحية النموذج، أعد المحاولة.';
    } else {
        $db = ['driver' => 'mysql', 'host' => trim($_POST['db_host'] ?? 'localhost'), 'port' => (int) ($_POST['db_port'] ?? 3306), 'name' => trim($_POST['db_name'] ?? ''), 'user' => trim($_POST['db_user'] ?? ''), 'pass' => (string) ($_POST['db_pass'] ?? '')];
        $admin = ['username' => trim($_POST['admin_user'] ?? ''), 'password' => (string) ($_POST['admin_pass'] ?? ''), 'name' => trim($_POST['admin_name'] ?? 'مدير النظام'), 'email' => trim($_POST['admin_email'] ?? '')];
        if (!$db['name'] || !$db['user'] || !$admin['username'] || strlen($admin['password']) < 10 || !preg_match('/\d/', $admin['password']) || !preg_match('/[A-Za-z]/', $admin['password'])) {
            $error = 'يرجى تعبئة جميع الحقول. كلمة مرور المدير 10 أحرف على الأقل وتحتوي أحرفًا وأرقامًا.';
        } else {
            try {
                require APP . '/core/DB.php';
                DB::connect($db);
                if (DB::$pdo->query("SHOW TABLES LIKE 'settings'")->fetch()) throw new RuntimeException('قاعدة البيانات تحتوي على تثبيت سابق. استخدم قاعدة بيانات فارغة.');
                $config = ['db' => $db, 'app_key' => bin2hex(random_bytes(32)), 'timezone' => 'Asia/Riyadh', 'debug' => false];
                define('CONFIG', $config);
                require APP . '/core/helpers.php';
                require APP . '/core/Core.php';
                require APP . '/core/Auth.php';
                require APP . '/core/Perm.php';
                require APP . '/core/View.php';
                spl_autoload_register(function ($c) { $a = ['Baseline' => 'Lifecycle', 'Scheduler' => 'Integration']; $c = $a[$c] ?? $c; if (is_file(APP . "/services/$c.php")) require APP . "/services/$c.php"; });
                Lang::$code = 'ar';
                DB::runSchema(file_get_contents(ROOT . '/database/schema.sql'));
                DB::begin();
                Seeder::base($admin);
                if (!empty($_POST['base_url'])) Settings::set('base_url', rtrim(trim($_POST['base_url']), '/'));
                DB::commit();
                if (!empty($_POST['demo'])) Seeder::demo();
                file_put_contents($cfgFile, "<?php\nreturn " . var_export($config, true) . ";\n");
                @chmod($cfgFile, 0640);
                $done = true;
            } catch (Throwable $e) {
                if (class_exists('DB', false) && DB::$pdo) DB::rollback();
                $error = 'فشل التثبيت: ' . $e->getMessage();
            }
        }
    }
}
$_SESSION['inst_csrf'] = $_SESSION['inst_csrf'] ?? bin2hex(random_bytes(16));
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>تثبيت منصة إدارة وحوكمة المشاريع</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<div style="max-width:820px;margin:30px auto;padding:0 16px">
  <div class="card"><div class="card-h"><h3>تثبيت منصة إدارة وحوكمة المشاريع – الإصدار <?= PGMS_VERSION ?></h3></div>
  <div class="card-b">
  <?php if ($locked && !$done): ?>
    <div class="alert a-warning">النظام مُثبّت مسبقًا. لإعادة التثبيت احذف الملف <code>config/config.php</code> واستخدم قاعدة بيانات فارغة. يُنصح بحذف مجلد <code>install</code> بعد التثبيت.</div>
    <a class="btn primary" href="../index.php">الانتقال إلى النظام</a>
  <?php elseif ($done): ?>
    <div class="alert a-success">تم التثبيت بنجاح. <?= !empty($_POST['demo']) ? 'تم تحميل بيانات افتراضية (كلمة مرور مستخدمي العرض: Demo@12345).' : '' ?></div>
    <p><b>مهم:</b> احذف مجلد <code>install</code> من الخادم، واضبط مهمة مجدولة يومية: <code dir="ltr">php <?= e(ROOT) ?>/cron.php</code></p>
    <a class="btn primary" href="../index.php">تسجيل الدخول</a>
  <?php else: ?>
    <h3>متطلبات الخادم</h3>
    <table class="tbl compact mb"><?php foreach ($checks as $i => [$n, $v]): ?><tr><td><?= e($n) ?></td><td><?= $v ? '<span class="ok">✓</span>' : (in_array($i, $required, true) ? '<span style="color:#b91c1c">✗ مطلوب</span>' : '<span class="muted">غير متوفر</span>') ?></td></tr><?php endforeach; ?></table>
    <?php if ($error): ?><div class="alert a-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="_csrf" value="<?= e($_SESSION['inst_csrf']) ?>">
      <h3>قاعدة البيانات (MySQL / MariaDB)</h3>
      <div class="form-grid mb">
        <div class="fg"><label>الخادم</label><input type="text" name="db_host" value="<?= e($_POST['db_host'] ?? 'localhost') ?>" dir="ltr"></div>
        <div class="fg"><label>المنفذ</label><input type="number" name="db_port" value="<?= e($_POST['db_port'] ?? '3306') ?>" dir="ltr"></div>
        <div class="fg"><label>اسم قاعدة البيانات</label><input type="text" name="db_name" value="<?= e($_POST['db_name'] ?? '') ?>" dir="ltr" required></div>
        <div class="fg"><label>اسم المستخدم</label><input type="text" name="db_user" value="<?= e($_POST['db_user'] ?? '') ?>" dir="ltr" required></div>
        <div class="fg full"><label>كلمة المرور</label><input type="password" name="db_pass" dir="ltr"></div>
      </div>
      <h3>حساب مدير النظام</h3>
      <div class="form-grid mb">
        <div class="fg"><label>اسم المستخدم</label><input type="text" name="admin_user" value="<?= e($_POST['admin_user'] ?? 'admin') ?>" dir="ltr" required></div>
        <div class="fg"><label>كلمة المرور (10 أحرف على الأقل، أحرف وأرقام)</label><input type="password" name="admin_pass" dir="ltr" required></div>
        <div class="fg"><label>الاسم</label><input type="text" name="admin_name" value="<?= e($_POST['admin_name'] ?? 'مدير النظام') ?>"></div>
        <div class="fg"><label>البريد الإلكتروني</label><input type="email" name="admin_email" value="<?= e($_POST['admin_email'] ?? '') ?>" dir="ltr"></div>
        <div class="fg full"><label>عنوان النظام (اختياري – يستخدم في روابط البريد)</label><input type="url" name="base_url" placeholder="https://pgms.example.gov.sa" dir="ltr"></div>
        <div class="fg full"><label class="chk"><input type="checkbox" name="demo" value="1" <?= !isset($_POST['db_name']) || !empty($_POST['demo']) ? 'checked' : '' ?>> تحميل بيانات افتراضية للعرض والاختبار (موسومة ويمكن حذفها لاحقًا من الإعدادات)</label></div>
      </div>
      <button class="btn primary" <?= $ok ? '' : 'disabled' ?>>تثبيت النظام</button>
    </form>
  <?php endif; ?>
  </div></div>
</div></body></html>
