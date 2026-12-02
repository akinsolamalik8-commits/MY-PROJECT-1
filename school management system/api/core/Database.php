<?php
declare(strict_types=1);

/** Wrapper that marks a value as binary data (photos) when binding. */
final class Lob
{
    public function __construct(public string $data) {}
}

/**
 * Database access layer (PDO).
 * Every query uses prepared statements, so user input can never change the SQL.
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $c = Config::get('db');
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (($c['driver'] ?? 'mysql') === 'sqlite') {
            $path = $c['sqlite_path'] ?: (NIMS_ROOT . '/../database/app_test.sqlite');
            self::$pdo = new PDO('sqlite:' . $path, null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['host'], (int) $c['port'], $c['name'], $c['charset']
            );
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
            self::$pdo->exec("SET NAMES utf8mb4");
        }
        return self::$pdo;
    }

    private static function bind(PDOStatement $st, array $params): void
    {
        $i = 1;
        foreach ($params as $v) {
            if ($v instanceof Lob) {
                $st->bindValue($i, $v->data, PDO::PARAM_LOB);
            } elseif (is_int($v)) {
                $st->bindValue($i, $v, PDO::PARAM_INT);
            } elseif (is_bool($v)) {
                $st->bindValue($i, $v ? 1 : 0, PDO::PARAM_INT);
            } elseif ($v === null) {
                $st->bindValue($i, null, PDO::PARAM_NULL);
            } else {
                $st->bindValue($i, (string) $v, PDO::PARAM_STR);
            }
            $i++;
        }
    }

    private static function stmt(string $sql, array $params): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        self::bind($st, array_values($params));
        $st->execute();
        return $st;
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        return self::stmt($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::stmt($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $row = self::stmt($sql, $params)->fetch(PDO::FETCH_NUM);
        return $row === false ? null : $row[0];
    }

    public static function count(string $sql, array $params = []): int
    {
        return (int) self::val($sql, $params);
    }

    /** Runs INSERT/UPDATE/DELETE and returns the number of affected rows. */
    public static function run(string $sql, array $params = []): int
    {
        return self::stmt($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql  = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        self::stmt($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = implode(', ', array_map(static fn($c) => $c . ' = ?', array_keys($data)));
        return self::run('UPDATE ' . $table . ' SET ' . $set . ' WHERE ' . $where, array_merge(array_values($data), $whereParams));
    }

    public static function begin(): void   { if (!self::pdo()->inTransaction()) { self::pdo()->beginTransaction(); } }
    public static function commit(): void  { if (self::pdo()->inTransaction()) { self::pdo()->commit(); } }
    public static function rollback(): void { if (self::pdo()->inTransaction()) { self::pdo()->rollBack(); } }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
