<?php
/* ---------- Small core services ---------- */

class Lang
{
    public static string $code = 'ar';
    private static array $enums = [];

    public static function init(): void
    {
        self::$enums = require APP . '/lang/enums.php';
        $l = $_SESSION['lang'] ?? (Auth::user()['lang'] ?? Settings::get('default_lang', 'ar'));
        self::$code = in_array($l, ['ar', 'en'], true) ? $l : 'ar';
    }

    public static function enum(string $g, string $c): string
    {
        $e = self::$enums[$g][$c] ?? null;
        if (!$e) return $c;
        return self::$code === 'en' ? $e[1] : $e[0];
    }

    public static function enumColor(string $g, string $c): string { return self::$enums[$g][$c][2] ?? 'gray'; }

    public static function enumOptions(string $g): array
    {
        $o = [];
        foreach (self::$enums[$g] ?? [] as $k => $e) { $o[$k] = self::$code === 'en' ? $e[1] : $e[0]; }
        return $o;
    }

    public static function enumKeys(string $g): array { return array_keys(self::$enums[$g] ?? []); }
}

class Settings
{
    private static ?array $all = null;

    public static function load(): void
    {
        self::$all = [];
        try {
            foreach (DB::all('SELECT k, v FROM settings') as $r) { self::$all[$r['k']] = $r['v']; }
        } catch (PDOException $e) { self::$all = null; return; }
    }

    public static function get(string $k, $d = null)
    {
        if (self::$all === null) self::load();
        if (self::$all === null) return $d;
        return array_key_exists($k, self::$all) && self::$all[$k] !== '' ? self::$all[$k] : $d;
    }

    public static function set(string $k, $v): void
    {
        if (DB::val('SELECT COUNT(*) FROM settings WHERE k = ?', [$k])) {
            DB::update('settings', ['v' => (string) $v], 'k = ?', [$k]);
        } else {
            DB::insert('settings', ['k' => $k, 'v' => (string) $v]);
        }
        if (self::$all === null) self::$all = [];
        self::$all[$k] = (string) $v;
    }
}

/** Request-level caches for frequently looked-up rows */
class Cache
{
    private static ?array $users = null;
    private static ?array $units = null;
    private static ?array $children = null;
    private static array $lookups = [];

    public static function users(): array
    {
        if (self::$users === null) self::$users = DB::map('SELECT id, username, full_name_ar, full_name_en, email, unit_id, manager_id, job_title, is_active FROM users ORDER BY full_name_ar');
        return self::$users;
    }
    public static function user(int $id): ?array { return self::users()[$id] ?? null; }

    public static function units(): array
    {
        if (self::$units === null) self::$units = DB::map('SELECT * FROM org_units ORDER BY sort, id');
        return self::$units;
    }
    public static function unit(int $id): ?array { return self::units()[$id] ?? null; }

    public static function unitChildren(int $parent): array
    {
        if (self::$children === null) {
            self::$children = [];
            foreach (self::units() as $u) { self::$children[(int) $u['parent_id']][] = $u; }
        }
        return self::$children[$parent] ?? [];
    }

    /** ids of the unit and all its descendants */
    public static function unitSubtree(int $id): array
    {
        $out = [$id];
        foreach (self::unitChildren($id) as $c) { $out = array_merge($out, self::unitSubtree((int) $c['id'])); }
        return $out;
    }

    public static function lookup(int $id): ?array
    {
        if (!array_key_exists($id, self::$lookups)) self::$lookups[$id] = DB::row('SELECT * FROM lookups WHERE id = ?', [$id]);
        return self::$lookups[$id];
    }

    public static function reset(): void { self::$users = self::$units = self::$children = null; self::$lookups = []; }
}

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }

    public static function check(): void
    {
        $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($t) || !hash_equals(self::token(), $t)) {
            http_response_code(419);
            exit(_t('انتهت صلاحية الصفحة، يرجى إعادة المحاولة.', 'Page expired, please retry.'));
        }
    }
}

class Audit
{
    public static function log(string $action, ?string $type = null, $id = null, $details = null): void
    {
        DB::insert('audit_log', [
            'user_id' => Auth::user()['id'] ?? null,
            'action' => $action,
            'entity_type' => $type,
            'entity_id' => $id ? (int) $id : null,
            'details' => is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : $details,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'created_at' => DB::now(),
        ]);
    }
}

class Notifier
{
    /** Send in-app notification (+ optional email). $dedupe prevents repeats of same alert per day. */
    public static function send(int $userId, string $type, string $title, string $body = '', string $link = '', ?string $dedupe = null): void
    {
        if ($userId <= 0) return;
        if ($dedupe) {
            $exists = DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND dedupe_key = ? AND created_at >= ?', [$userId, $dedupe, date('Y-m-d 00:00:00')]);
            if ($exists) return;
        }
        DB::insert('notifications', [
            'user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 250), 'body' => $body,
            'link' => $link, 'is_read' => 0, 'dedupe_key' => $dedupe, 'created_at' => DB::now(),
        ]);
        if (Settings::get('mail_enabled') === '1') {
            $u = DB::row('SELECT email FROM users WHERE id = ?', [$userId]);
            if ($u && filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
                $from = Settings::get('mail_from', 'no-reply@localhost');
                $headers = "From: $from\r\nContent-Type: text/plain; charset=UTF-8";
                @mail($u['email'], '=?UTF-8?B?' . base64_encode($title) . '?=', $body . "\n\n" . self::absUrl($link), $headers);
            }
        }
    }

    public static function absUrl(string $link): string
    {
        $base = rtrim((string) Settings::get('base_url', ''), '/');
        return $base ? $base . '/' . ltrim($link, '/') : $link;
    }
}

class Crypto
{
    private static function key(): string { return hash('sha256', (string) (CONFIG['app_key'] ?? 'pgms'), true); }

    public static function enc(string $plain): string
    {
        if ($plain === '') return '';
        $iv = random_bytes(16);
        $c = openssl_encrypt($plain, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $c);
    }

    public static function dec(?string $enc): string
    {
        if (!$enc) return '';
        $raw = base64_decode($enc, true);
        if ($raw === false || strlen($raw) < 17) return '';
        return (string) openssl_decrypt(substr($raw, 16), 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));
    }
}

class Upload
{
    const ALLOWED = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt', 'csv', 'zip', 'msg', 'eml', 'vsdx', 'mpp'];

    /** Returns [stored_name, original, mime, size] or throws */
    public static function store(array $f, string $subdir = 'docs', ?array $allowed = null): array
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(_t('فشل رفع الملف', 'Upload failed'));
        $max = (int) Settings::get('upload_max_mb', 20) * 1024 * 1024;
        if ($f['size'] > $max) throw new RuntimeException(_t('حجم الملف يتجاوز الحد المسموح', 'File too large'));
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed ?? self::ALLOWED, true)) throw new RuntimeException(_t('نوع الملف غير مسموح', 'File type not allowed'));
        $dir = STORAGE . '/uploads/' . $subdir . '/' . date('Y/m');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name) && !rename($f['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException(_t('تعذر حفظ الملف', 'Could not save file'));
        }
        $mime = function_exists('mime_content_type') ? (mime_content_type($dir . '/' . $name) ?: 'application/octet-stream') : 'application/octet-stream';
        return [$subdir . '/' . date('Y/m') . '/' . $name, mb_substr(basename($f['name']), 0, 250), $mime, (int) $f['size']];
    }

    public static function path(string $stored): string
    {
        $p = realpath(STORAGE . '/uploads/' . $stored);
        $root = realpath(STORAGE . '/uploads');
        if (!$p || !$root || !str_starts_with($p, $root)) throw new RuntimeException('Not found');
        return $p;
    }

    public static function send(string $stored, string $name, string $mime = 'application/octet-stream', bool $inline = false): void
    {
        $p = self::path($stored);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($p));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($name));
        readfile($p);
        exit;
    }
}
