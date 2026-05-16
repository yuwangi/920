<?php

/**
 * 电话号码控制器
 * 处理公共用户的电话查询功能
 */
class PhoneController
{
    /**
     * 获取15条随机电话记录 (排除已被排除的记录)
     */
    public function getRandomPhones(): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            SELECT p.id, p.name, p.phone, p.company, p.address, p.note, p.created_at
            FROM phones p
            LEFT JOIN excluded_phones ep ON p.id = ep.phone_id
            WHERE ep.id IS NULL
                AND p.name IS NOT NULL 
                AND p.phone IS NOT NULL
            ORDER BY RANDOM()
            LIMIT 15
        ");
        
        $stmt->execute();
        $phones = $stmt->fetchAll();
        
        Logger::log('view_random_phones', ['count' => count($phones)]);
        
        return $phones;
    }

    /**
     * 根据关键词搜索电话记录
     * 搜索字段: 姓名、电话、公司
     */
    public function searchPhones(string $keyword): array
    {
        $db = Database::getConnection();
        
        // 记录搜索关键词
        $this->recordSearchKeyword($keyword);
        
        $stmt = $db->prepare("
            SELECT p.id, p.name, p.phone, p.company, p.address, p.note, p.created_at
            FROM phones p
            LEFT JOIN excluded_phones ep ON p.id = ep.phone_id
            WHERE ep.id IS NULL
                AND (
                    p.name LIKE :keyword
                    OR p.phone LIKE :keyword
                    OR p.company LIKE :keyword
                )
            ORDER BY p.created_at DESC
            LIMIT 100
        ");
        
        $keywordParam = '%' . $keyword . '%';
        $stmt->execute(['keyword' => $keywordParam]);
        $phones = $stmt->fetchAll();
        
        Logger::log('search_phones', [
            'keyword' => $keyword,
            'results' => count($phones)
        ]);
        
        return $phones;
    }

    /**
     * 记录搜索关键词并更新搜索次数
     */
    private function recordSearchKeyword(string $keyword): void
    {
        $db = Database::getConnection();
        
        try {
            // 尝试插入新关键词
            $stmt = $db->prepare("
                INSERT INTO search_keywords (keyword, search_count, last_searched_at)
                VALUES (:keyword, 1, CURRENT_TIMESTAMP)
            ");
            $stmt->execute(['keyword' => $keyword]);
        } catch (PDOException $e) {
            // 如果关键词已存在，更新搜索次数
            $stmt = $db->prepare("
                UPDATE search_keywords
                SET search_count = search_count + 1,
                    last_searched_at = CURRENT_TIMESTAMP
                WHERE keyword = :keyword
            ");
            $stmt->execute(['keyword' => $keyword]);
        }
    }

    /**
     * 获取热门搜索关键词 (TOP 10)
     */
    public function getHotKeywords(): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            SELECT keyword, search_count, last_searched_at
            FROM search_keywords
            ORDER BY search_count DESC, last_searched_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
