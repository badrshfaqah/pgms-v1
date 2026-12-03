<?php
/**
 * Thin PDO wrapper. All queries use prepared statements.
 * Driver "mysql" for production; "sqlite" is supported for local testing only.
 */
class DB
{
    public static ?PDO $pdo = null;
    public static string $driver = 'mysql';

    public static function connect(array $c): PDO
    {
        self::$driver = $c['driver'] ?? 'mysql';
        if (self::$driver === 'sqlite') {
            $pdo = new PDO('sqlite:' . $c['path']);
            $pdo->exec('PRAGMA foreign_keys = OFF');
        } else {
            $dsn = 'mysql:host=' . $c['host'] . ';port=' . ($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return self::$pdo = $pdo;
    }

    public static function q(string $sql, array $p = []): PDOStatement
    {
        $st = self::$pdo->prepare($sql);
        $st->execute(array_values($p) === $p ? $p : $p);
        return $st;
    }

    public static function all(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(); }
    public static function row(string $sql, array $p = []): ?array { $r = self::q($sql, $p)->fetch(); return $r ?: null; }
    public static function val(string $sql, array $p = []) { $r = self::q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
    public static function col(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(PDO::FETCH_COLUMN); }

    /** Returns [id => row] */
    public static function map(string $sql, array $p = [], string $key = 'id'): array
    {
        $out = [];
        foreach (self::all($sql, $p) as $r) { $out[$r[$key]] = $r; }
        return $out;
    }

    private static function ident(string $n): string
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $n)) { throw new InvalidArgumentException('Bad identifier'); }
        return $n;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_map([self::class, 'ident'], array_keys($data));
        $sql = 'INSERT INTO ' . self::ident($table) . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($data));
        return (int) self::$pdo->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $wp = []): int
    {
        if (!$data) return 0;
        $sets = [];
        foreach (array_keys($data) as $c) { $sets[] = self::ident($c) . ' = ?'; }
        $sql = 'UPDATE ' . self::ident($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return self::q($sql, array_merge(array_values($data), $wp))->rowCount();
    }

    public static function delete(string $table, string $where, array $wp = []): int
    {
        return self::q('DELETE FROM ' . self::ident($table) . ' WHERE ' . $where, $wp)->rowCount();
    }

    public static function in(array $ids): string
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        return $ids ? implode(',', $ids) : '0';
    }

    public static function now(): string { return date('Y-m-d H:i:s'); }
    public static function today(): string { return date('Y-m-d'); }

    public static function begin(): void { self::$pdo->beginTransaction(); }
    public static function commit(): void { if (self::$pdo->inTransaction()) self::$pdo->commit(); }
    public static function rollback(): void { if (self::$pdo->inTransaction()) self::$pdo->rollBack(); }

    /** Execute a schema file. Converts MySQL DDL to SQLite when needed. */
    public static function runSchema(string $sql): void
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
            $stmt = rtrim($stmt, ';');
            if ($stmt === '') continue;
            if (self::$driver === 'sqlite') {
                $stmt = str_replace('INT NOT NULL AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $stmt);
                $stmt = str_replace('LONGTEXT', 'TEXT', $stmt);
            } elseif (stripos($stmt, 'CREATE TABLE') === 0) {
                $stmt .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            }
            self::$pdo->exec($stmt);
        }
    }
}
