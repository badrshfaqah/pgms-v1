<?php
/** Developer helper: install on SQLite for local testing.  php tools/dev_install.php [--no-demo] */
$root = dirname(__DIR__);
$db = $root . '/storage/dev.sqlite';
@unlink($db);
$cfg = ['db' => ['driver' => 'sqlite', 'path' => $db], 'app_key' => bin2hex(random_bytes(32)), 'timezone' => 'Asia/Riyadh', 'debug' => true];
file_put_contents($root . '/config/config.php', "<?php\nreturn " . var_export($cfg, true) . ";\n");
require $root . '/app/bootstrap.php';
DB::runSchema(file_get_contents(ROOT . '/database/schema.sql'));
Seeder::base(['username' => 'admin', 'password' => 'Admin@12345', 'name' => 'مدير النظام', 'email' => 'admin@example.sa']);
if (!in_array('--no-demo', $argv, true)) Seeder::demo();
echo "OK\n";
