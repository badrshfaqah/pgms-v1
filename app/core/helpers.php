<?php
/* ---------- Global helper functions ---------- */

function h($s): string { return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function lang(): string { return Lang::$code; }
function is_rtl(): bool { return Lang::$code === 'ar'; }

/** Inline bilingual text: _t('عربي', 'English') */
function _t(string $ar, string $en = ''): string { return (Lang::$code === 'en' && $en !== '') ? $en : $ar; }

/** Enumerated label: st('task_status', 'done') */
function st(string $group, $code): string { return Lang::enum($group, (string) $code); }

/** Pick localized name from a row having name_ar / name_en */
function ln(?array $row, string $base = 'name'): string
{
    if (!$row) return '';
    if (Lang::$code === 'en' && !empty($row[$base . '_en'])) return $row[$base . '_en'];
    return $row[$base . '_ar'] ?? ($row[$base] ?? '');
}

function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return 'index.php' . ($q ? '?' . str_replace('%2F', '/', http_build_query($q)) : '');
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function back(): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && $host && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        header('Location: ' . $ref);
    } else {
        header('Location: index.php');
    }
    exit;
}

function req(string $k, $default = null) { return $_POST[$k] ?? $_GET[$k] ?? $default; }
function reqi(string $k, int $default = 0): int { $v = req($k); return is_numeric($v) ? (int) $v : $default; }
function post(string $k, $default = null) { return $_POST[$k] ?? $default; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function user(): ?array { return Auth::user(); }
function uid(): int { return (int) (Auth::user()['id'] ?? 0); }
function can(string $perm, ?int $projectId = null): bool { return Perm::can($perm, $projectId); }
function require_perm(string $perm, ?int $projectId = null): void
{
    if (!Perm::can($perm, $projectId)) {
        http_response_code(403);
        View::render('partials/forbidden', ['title' => _t('غير مصرح', 'Forbidden')]);
        exit;
    }
}

function setting(string $k, $default = null) { return Settings::get($k, $default); }

function fmt_date($d): string
{
    if (!$d || str_starts_with((string) $d, '0000')) return '—';
    $t = strtotime((string) $d);
    return $t ? date('Y-m-d', $t) : '—';
}
function fmt_dt($d): string { if (!$d) return '—'; $t = strtotime((string) $d); return $t ? date('Y-m-d H:i', $t) : '—'; }
function fmt_money($n): string { return number_format((float) $n, 0) . ' ' . _t('ر.س', 'SAR'); }
function fmt_num($n, int $dec = 0): string { return number_format((float) $n, $dec); }
function fmt_pct($n): string { return number_format((float) $n, 1) . '%'; }

function user_name($u): string
{
    if (is_numeric($u)) { $u = Cache::user((int) $u); }
    if (!$u) return '—';
    return (Lang::$code === 'en' && !empty($u['full_name_en'])) ? $u['full_name_en'] : $u['full_name_ar'];
}

function unit_name($id): string { $u = Cache::unit((int) $id); return $u ? ln($u) : '—'; }

function progress_bar($actual, $planned = null, bool $label = true): string
{
    $a = max(0, min(100, (float) $actual));
    $html = '<div class="pbar" title="' . h(_t('فعلي', 'Actual') . ': ' . fmt_pct($a) . ($planned !== null ? ' / ' . _t('مخطط', 'Planned') . ': ' . fmt_pct($planned) : '')) . '">';
    $html .= '<div class="pbar-fill" style="width:' . $a . '%"></div>';
    if ($planned !== null) {
        $p = max(0, min(100, (float) $planned));
        $html .= '<div class="pbar-plan" style="inset-inline-start:' . $p . '%"></div>';
    }
    $html .= '</div>';
    if ($label) $html = '<div class="pbar-wrap">' . $html . '<span class="pbar-lbl">' . fmt_pct($a) . '</span></div>';
    return $html;
}

function badge(string $group, $code): string
{
    $color = Lang::enumColor($group, (string) $code);
    return '<span class="badge b-' . h($color) . '">' . h(st($group, $code)) . '</span>';
}

function health_dot(?string $h): string
{
    $h = $h ?: 'green';
    return '<span class="hdot h-' . h($h) . '" title="' . h(st('health', $h)) . '"></span>';
}

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(Csrf::token()) . '">'; }

function select_options(array $opts, $selected, bool $empty = true, string $emptyLabel = ''): string
{
    $html = $empty ? '<option value="">' . h($emptyLabel ?: _t('— اختر —', '— Select —')) . '</option>' : '';
    $sel = is_array($selected) ? array_map('strval', $selected) : [(string) $selected];
    foreach ($opts as $v => $l) {
        $html .= '<option value="' . h($v) . '"' . (in_array((string) $v, $sel, true) ? ' selected' : '') . '>' . h($l) . '</option>';
    }
    return $html;
}

function users_options(): array
{
    $o = [];
    foreach (Cache::users() as $u) { if ($u['is_active']) $o[$u['id']] = user_name($u); }
    return $o;
}

function units_options(): array
{
    $o = [];
    $walk = function ($parent, $depth) use (&$walk, &$o) {
        foreach (Cache::unitChildren($parent) as $u) {
            $o[$u['id']] = str_repeat('— ', $depth) . ln($u);
            $walk($u['id'], $depth + 1);
        }
    };
    $walk(0, 0);
    return $o;
}

function lookup_options(string $type): array
{
    $o = [];
    foreach (DB::all('SELECT * FROM lookups WHERE type = ? AND is_active = 1 ORDER BY sort, id', [$type]) as $r) { $o[$r['id']] = ln($r); }
    return $o;
}

function lookup_name($id): string
{
    if (!$id) return '—';
    $r = Cache::lookup((int) $id);
    return $r ? ln($r) : '—';
}

function enum_options(string $group): array { return Lang::enumOptions($group); }

function days_between($a, $b): int
{
    if (!$a || !$b) return 0;
    return (int) round((strtotime($b) - strtotime($a)) / 86400);
}

function excerpt($s, int $n = 120): string
{
    $s = trim(strip_tags((string) $s));
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n) . '…' : $s;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function icon(string $name): string
{
    static $p = [
        'home' => 'M3 11l9-8 9 8v10a1 1 0 01-1 1h-5v-7H9v7H4a1 1 0 01-1-1z',
        'folder' => 'M3 6a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z',
        'layers' => 'M12 2l10 5-10 5L2 7zm-10 10l10 5 10-5M2 17l10 5 10-5',
        'inbox' => 'M3 13h5l2 3h4l2-3h5M5 4h14l2 9v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6z',
        'check' => 'M5 12l5 5L20 7',
        'flag' => 'M5 21V4h11l-2 4 2 4H5',
        'chart' => 'M4 20V10m6 10V4m6 16v-7m4 7H2',
        'file' => 'M6 2h9l5 5v15H6zM14 2v6h6',
        'users' => 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM3 21a9 9 0 0118 0',
        'shield' => 'M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6z',
        'link' => 'M10 14a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 10a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1',
        'settings' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z',
        'bell' => 'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0',
        'target' => 'M12 22a10 10 0 100-20 10 10 0 000 20zm0-4a6 6 0 100-12 6 6 0 000 12zm0-4a2 2 0 100-4 2 2 0 000 4z',
        'calendar' => 'M4 5h16v16H4zM4 10h16M9 3v4M15 3v4',
        'tree' => 'M12 3v6m0 0H6v4m6-4h6v4M4 13h4v4H4zm12 0h4v4h-4zm-6-10h4v0',
        'alert' => 'M12 9v4m0 4h.01M10.3 3.9L2 18a2 2 0 001.7 3h16.6a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
        'money' => 'M3 6h18v12H3zM12 15a3 3 0 100-6 3 3 0 000 6z',
        'plus' => 'M12 5v14M5 12h14',
        'search' => 'M11 19a8 8 0 100-16 8 8 0 000 16zm10 2l-4.3-4.3',
        'logout' => 'M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9',
        'globe' => 'M12 22a10 10 0 100-20 10 10 0 000 20zM2 12h20M12 2a15 15 0 010 20 15 15 0 010-20',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'print' => 'M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z',
        'download' => 'M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3',
        'edit' => 'M11 4H4v16h16v-7M18.5 2.5a2.1 2.1 0 013 3L12 15l-4 1 1-4z',
        'trash' => 'M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6',
        'eye' => 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12zm11 3a3 3 0 100-6 3 3 0 000 6z',
        'award' => 'M12 15a7 7 0 100-14 7 7 0 000 14zM8.2 13.9L7 23l5-3 5 3-1.2-9.1',
        'clock' => 'M12 22a10 10 0 100-20 10 10 0 000 20zM12 6v6l4 2',
    ];
    $d = $p[$name] ?? $p['file'];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
}

function money_input($v): string { return number_format((float) $v, 2, '.', ''); }

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = max(1, min($pages, $page));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
