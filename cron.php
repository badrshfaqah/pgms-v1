<?php
/**
 * Daily scheduler: progress recalculation, snapshots, alerts, escalations.
 * Cron example (daily 05:00):  0 5 * * * php /path/to/pgms/cron.php
 * Or via URL with key:        https://host/pgms/cron.php?key=CRON_KEY  (key shown in Settings)
 */
require __DIR__ . '/app/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    $key = (string) ($_GET['key'] ?? '');
    if (!$key || !hash_equals(hash_hmac('sha256', 'cron', CONFIG['app_key']), $key)) { http_response_code(403); exit('Forbidden'); }
}
$stats = Scheduler::run();
Settings::set('cron_last_run', (string) time());
echo json_encode($stats), PHP_EOL;
