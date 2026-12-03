<?php
/**
 * PGMS – Project Governance & Management System
 * Front controller: index.php?r=controller/action
 */
require __DIR__ . '/app/bootstrap.php';

$route = (string) ($_GET['r'] ?? '');

// REST API (token auth, no session/CSRF)
if (str_starts_with($route, 'api/')) {
    (new ApiController())->dispatch(substr($route, 4));
    exit;
}

$public = ['auth/login', 'auth/logout', 'branding/logo', 'my/lang'];

if (!Auth::user() && !in_array($route, $public, true)) {
    redirect('auth/login');
}
if ($route === '') {
    redirect('my/index');
}

if (!preg_match('#^([a-z_]+)/([a-z_]+)$#', $route, $m)) {
    http_response_code(404);
    View::render('partials/notfound', ['title' => '404']);
    exit;
}

$class = str_replace(' ', '', ucwords(str_replace('_', ' ', $m[1]))) . 'Controller';
$method = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $m[2]))));

if (!class_exists($class) || !method_exists($class, $method) || !(new ReflectionMethod($class, $method))->isPublic() || $method[0] === '_') {
    http_response_code(404);
    View::render('partials/notfound', ['title' => '404']);
    exit;
}

if (is_post()) {
    Csrf::check();
}

// Force password change when required
if (Auth::user() && (int) Auth::user()['must_change_password'] === 1 && !in_array($route, ['my/password', 'auth/logout', 'my/lang'], true)) {
    flash('warning', _t('يجب تغيير كلمة المرور قبل المتابعة', 'You must change your password before continuing'));
    redirect('my/password');
}

// Poor-man's scheduler for hosts without cron (runs at most once per hour)
if (Settings::get('cron_on_visit', '1') === '1' && (int) Settings::get('cron_last_run', 0) < time() - 3600) {
    Settings::set('cron_last_run', (string) time());
    try { Scheduler::run(); } catch (Throwable $e) { error_log('cron: ' . $e->getMessage()); }
}

(new $class())->$method();
