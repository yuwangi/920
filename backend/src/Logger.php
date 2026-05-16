<?php

/**
 * 日志记录类
 * 记录用户操作到 activity_logs 表
 */
class Logger
{
    /**
     * 记录日志
     */
    public static function log(string $action, array $details = [], ?string $ipAddress = null): void
    {
        try {
            $db = Database::getConnection();
            
            // 获取客户端 IP
            if ($ipAddress === null) {
                $ipAddress = self::getClientIP();
            }

            $stmt = $db->prepare("
                INSERT INTO activity_logs (action, details, ip_address)
                VALUES (:action, :details, :ip_address)
            ");

            $stmt->execute([
                'action' => $action,
                'details' => json_encode($details, JSON_UNESCAPED_UNICODE),
                'ip_address' => $ipAddress
            ]);
        } catch (Exception $e) {
            error_log("Failed to log action: " . $e->getMessage());
        }
    }

    /**
     * 获取客户端 IP 地址
     */
    private static function getClientIP(): string
    {
        $ipAddress = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ipAddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
        
        return $ipAddress;
    }

    /**
     * 获取最近的日志
     */
    public static function getRecentLogs(int $limit = 50): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            SELECT id, action, details, ip_address, created_at
            FROM activity_logs
            ORDER BY created_at DESC
            LIMIT :limit
        ");
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
