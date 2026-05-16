<?php

/**
 * 数据库连接管理类
 * 使用 PDO 连接 SQLite 数据库
 */
class Database
{
    private static ?PDO $pdo = null;
    private static string $dbPath;

    /**
     * 初始化数据库连接
     */
    public static function init(string $dbPath): void
    {
        self::$dbPath = $dbPath;
        
        // 确保数据库目录存在
        $dbDir = dirname($dbPath);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }

        // 检查数据库是否存在
        $isNewDb = !file_exists($dbPath);

        // 创建 PDO 连接
        self::$pdo = new PDO("sqlite:$dbPath");
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // 如果是新数据库，执行 schema 和 seed
        if ($isNewDb) {
            self::executeSchema();
            self::executeSeed();
            error_log("Database initialized with schema and seed data");
        }
    }

    /**
     * 获取 PDO 连接实例
     */
    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            throw new RuntimeException("Database not initialized. Call Database::init() first.");
        }
        return self::$pdo;
    }

    /**
     * 执行 schema.sql 创建表结构
     */
    private static function executeSchema(): void
    {
        $schemaPath = __DIR__ . '/../database/schema.sql';
        if (!file_exists($schemaPath)) {
            throw new RuntimeException("Schema file not found: $schemaPath");
        }

        $sql = file_get_contents($schemaPath);
        self::$pdo->exec($sql);
        error_log("Database schema created successfully");
    }

    /**
     * 执行 seed 数据填充
     */
    private static function executeSeed(): void
    {
        $seedPath = __DIR__ . '/../database/seed.php';
        if (file_exists($seedPath)) {
            require_once $seedPath;
            error_log("Seed data loaded successfully");
        }
    }

    /**
     * 开始事务
     */
    public static function beginTransaction(): void
    {
        self::getConnection()->beginTransaction();
    }

    /**
     * 提交事务
     */
    public static function commit(): void
    {
        self::getConnection()->commit();
    }

    /**
     * 回滚事务
     */
    public static function rollBack(): void
    {
        self::getConnection()->rollBack();
    }
}
