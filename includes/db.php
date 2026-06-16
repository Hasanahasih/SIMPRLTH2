<?php
require_once __DIR__ . '/config.php';

class DB {
    private static ?PDO $pdo = null;

    public static function conn(): PDO {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Jalankan query, kembalikan PDOStatement */
    public static function q(string $sql, array $p = []): PDOStatement {
        $s = self::conn()->prepare($sql);
        $s->execute($p);
        return $s;
    }

    /** Ambil satu baris */
    public static function row(string $sql, array $p = []): ?array {
        $r = self::q($sql, $p)->fetch();
        return $r ?: null;
    }

    /** Ambil semua baris */
    public static function all(string $sql, array $p = []): array {
        return self::q($sql, $p)->fetchAll();
    }

    /** Insert, kembalikan last insert ID */
    public static function insert(string $sql, array $p = []): int {
        self::q($sql, $p);
        return (int)self::conn()->lastInsertId();
    }

    /** Update/Delete, kembalikan rowCount */
    public static function exec(string $sql, array $p = []): int {
        return self::q($sql, $p)->rowCount();
    }

    /** Ambil nilai kolom pertama baris pertama */
    public static function val(string $sql, array $p = []): mixed {
        $r = self::q($sql, $p)->fetch(PDO::FETCH_NUM);
        return $r ? $r[0] : null;
    }
}
