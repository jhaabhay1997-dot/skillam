<?php
/**
 * Database Connection Manager (PDO)
 *
 * Manages named PDO connections ('admission' and 'exam') using prepared
 * statements, emulated-prepares disabled, and associative fetch mode.
 */

declare(strict_types=1);

class Database
{
    /** @var array<string, PDO> */
    private static array $instances = [];

    private function __construct()
    {
    }

    /**
     * Get a shared PDO instance for the given connection key ('admission' or 'exam').
     *
     * @throws InvalidArgumentException If connection name is not configured.
     * @throws PDOException If connection fails.
     */
    public static function connection(string $name = 'admission'): PDO
    {
        if (isset(self::$instances[$name])) {
            return self::$instances[$name];
        }

        if (!defined('DB_CONNECTIONS') || !isset(DB_CONNECTIONS[$name])) {
            throw new InvalidArgumentException("Unknown database connection: {$name}");
        }

        $cfg = DB_CONNECTIONS[$name];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'] ?? 3306,
            $cfg['dbname'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        // Reuse an existing PDO instance when connection keys point to the same database
        $poolKey = $dsn . '|' . $cfg['username'];
        if (isset(self::$instances[$poolKey])) {
            self::$instances[$name] = self::$instances[$poolKey];
            return self::$instances[$name];
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
        self::$instances[$poolKey] = $pdo;
        self::$instances[$name] = $pdo;

        return $pdo;
    }

    /**
     * Execute a SELECT query and return all rows.
     *
     * @param array<int|string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = [], string $conn = 'admission'): array
    {
        $stmt = self::connection($conn)->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a SELECT query and return a single row or null.
     *
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetchOne(string $sql, array $params = [], string $conn = 'admission'): ?array
    {
        $stmt = self::connection($conn)->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Execute an INSERT, UPDATE, or DELETE statement and return affected row count.
     *
     * @param array<int|string, mixed> $params
     */
    public static function execute(string $sql, array $params = [], string $conn = 'admission'): int
    {
        $stmt = self::connection($conn)->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Insert a row and return the last inserted ID.
     *
     * @param array<int|string, mixed> $params
     */
    public static function insert(string $sql, array $params = [], string $conn = 'admission'): string
    {
        $pdo = self::connection($conn);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $pdo->lastInsertId();
    }

    /**
     * Run a callback inside a database transaction.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback, string $conn = 'admission')
    {
        $pdo = self::connection($conn);
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
