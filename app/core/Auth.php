<?php
class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int) ($_SESSION['uid'] ?? 0);
            if ($id) {
                $timeout = (int) Settings::get('session_timeout_min', 60) * 60;
                if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > $timeout) {
                    self::logout();
                    return null;
                }
                $_SESSION['last_seen'] = time();
                $u = DB::row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]);
                self::$user = $u ?: null;
                if (!$u) unset($_SESSION['uid']);
            }
        }
        return self::$user;
    }

    public static function reset(): void { self::$loaded = false; self::$user = null; Perm::reset(); }

    public static function attempt(string $username, string $password): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        // IP throttling: max 20 failures per 15 minutes
        $fails = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 900)]);
        if ($fails >= 20) return 'throttled';

        $u = DB::row('SELECT * FROM users WHERE username = ? OR (email = ? AND email <> \'\')', [$username, $username]);
        $ok = false;
        if ($u) {
            if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
                self::logAttempt($username, $ip, false);
                return 'locked';
            }
            $ok = $u['is_active'] && password_verify($password, $u['password_hash']);
        } else {
            password_verify($password, '$2y$10$abcdefghijklmnopqrstuuJ0z5lm1Zh7mU8FvJ2dWlFZ9hR6k2Gm'); // timing equalisation
        }
        self::logAttempt($username, $ip, $ok);
        if (!$ok) {
            if ($u) {
                $n = (int) $u['failed_attempts'] + 1;
                $max = (int) Settings::get('max_login_attempts', 5);
                DB::update('users', ['failed_attempts' => $n, 'locked_until' => $n >= $max ? date('Y-m-d H:i:s', time() + 900) : null], 'id = ?', [$u['id']]);
            }
            return 'invalid';
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['last_seen'] = time();
        $_SESSION['lang'] = $u['lang'] ?: 'ar';
        DB::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => DB::now()], 'id = ?', [$u['id']]);
        self::$loaded = false;
        Audit::log('login', 'user', $u['id']);
        return 'ok';
    }

    private static function logAttempt(string $username, string $ip, bool $ok): void
    {
        DB::insert('login_attempts', ['username' => mb_substr($username, 0, 100), 'ip' => $ip, 'success' => $ok ? 1 : 0, 'created_at' => DB::now()]);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
    }

    public static function validatePassword(string $p): ?string
    {
        $min = (int) Settings::get('password_min_length', 10);
        if (mb_strlen($p) < $min) return _t("كلمة المرور يجب ألا تقل عن $min أحرف", "Password must be at least $min characters");
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return _t('كلمة المرور يجب أن تحتوي على أحرف وأرقام', 'Password must contain letters and digits');
        return null;
    }
}
