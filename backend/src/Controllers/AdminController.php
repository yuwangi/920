<?php

/**
 * 管理员控制器
 * 处理管理员的登录、编辑、导入、排除等功能
 */
class AdminController
{
    /**
     * 管理员登录
     */
    public function login(string $username, string $password): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            SELECT id, username, password_hash
            FROM users
            WHERE username = :username
        ");
        
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Logger::log('admin_login_failed', ['username' => $username]);
            return ['success' => false, 'message' => '用户名或密码错误'];
        }
        
        Logger::log('admin_login_success', ['user_id' => $user['id'], 'username' => $username]);
        
        // 生成简单的 session token (实际项目中应使用 JWT)
        $token = bin2hex(random_bytes(32));
        
        return [
            'success' => true,
            'token' => $token,
            'username' => $user['username']
        ];
    }

    /**
     * 获取所有电话记录 (含已排除的)
     */
    public function getAllPhones(int $page = 1, int $limit = 50): array
    {
        $db = Database::getConnection();
        $offset = ($page - 1) * $limit;
        
        $stmt = $db->prepare("
            SELECT p.*, 
                   ep.id as excluded_id,
                   ep.excluded_at,
                   ep.excluded_by
            FROM phones p
            LEFT JOIN excluded_phones ep ON p.id = ep.phone_id
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $phones = $stmt->fetchAll();
        
        // 获取总数
        $total = $db->query("SELECT COUNT(*) FROM phones")->fetchColumn();
        
        return [
            'phones' => $phones,
            'total' => (int)$total,
            'page' => $page,
            'limit' => $limit
        ];
    }

    /**
     * 更新电话记录
     */
    public function updatePhone(int $id, array $data): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            UPDATE phones
            SET name = :name,
                phone = :phone,
                company = :company,
                address = :address,
                note = :note
            WHERE id = :id
        ");
        
        $result = $stmt->execute([
            'id' => $id,
            'name' => $data['name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'address' => $data['address'] ?? null,
            'note' => $data['note'] ?? null
        ]);
        
        if ($result) {
            Logger::log('update_phone', ['phone_id' => $id, 'data' => $data]);
            return ['success' => true, 'message' => '更新成功'];
        }
        
        return ['success' => false, 'message' => '更新失败'];
    }

    /**
     * 导入 CSV 数据 (包含去重逻辑)
     * 去重规则: 保留姓名和电话均不为空的记录，如果都满足则保留最新的
     */
    public function importCSV(string $csvContent): array
    {
        $db = Database::getConnection();
        $lines = explode("\n", trim($csvContent));
        
        $imported = 0;
        $duplicates = 0;
        $errors = [];
        
        Database::beginTransaction();
        
        try {
            foreach ($lines as $index => $line) {
                $line = trim($line);
                if (empty($line)) continue;
                
                // 解析 CSV 行 (格式: 姓名,电话,公司,地址,备注)
                $fields = str_getcsv($line);
                
                if (count($fields) < 2) {
                    $errors[] = "第 " . ($index + 1) . " 行格式错误";
                    continue;
                }
                
                $name = trim($fields[0] ?? '');
                $phone = trim($fields[1] ?? '');
                $company = trim($fields[2] ?? '');
                $address = trim($fields[3] ?? '');
                $note = trim($fields[4] ?? '');
                
                // 检查是否重复 (电话号码相同)
                if (!empty($phone)) {
                    $checkStmt = $db->prepare("
                        SELECT id, name, phone FROM phones WHERE phone = :phone
                    ");
                    $checkStmt->execute(['phone' => $phone]);
                    $existing = $checkStmt->fetch();
                    
                    if ($existing) {
                        // 应用去重规则
                        $shouldReplace = false;
                        
                        // 新记录姓名和电话都不为空，旧记录有空值
                        if (!empty($name) && !empty($phone)) {
                            if (empty($existing['name']) || empty($existing['phone'])) {
                                $shouldReplace = true;
                            }
                        }
                        
                        if ($shouldReplace) {
                            // 删除旧记录
                            $deleteStmt = $db->prepare("DELETE FROM phones WHERE id = :id");
                            $deleteStmt->execute(['id' => $existing['id']]);
                            $duplicates++;
                        } else {
                            // 跳过此记录
                            $duplicates++;
                            continue;
                        }
                    }
                }
                
                // 插入新记录
                $insertStmt = $db->prepare("
                    INSERT INTO phones (name, phone, company, address, note)
                    VALUES (:name, :phone, :company, :address, :note)
                ");
                
                $insertStmt->execute([
                    'name' => !empty($name) ? $name : null,
                    'phone' => !empty($phone) ? $phone : null,
                    'company' => !empty($company) ? $company : null,
                    'address' => !empty($address) ? $address : null,
                    'note' => !empty($note) ? $note : null
                ]);
                
                $imported++;
            }
            
            Database::commit();
            
            Logger::log('import_csv', [
                'imported' => $imported,
                'duplicates' => $duplicates,
                'errors' => count($errors)
            ]);
            
            return [
                'success' => true,
                'imported' => $imported,
                'duplicates' => $duplicates,
                'errors' => $errors
            ];
            
        } catch (Exception $e) {
            Database::rollBack();
            return [
                'success' => false,
                'message' => '导入失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 将记录添加到排除列表
     */
    public function excludePhone(int $phoneId, string $excludedBy): array
    {
        $db = Database::getConnection();
        
        // 检查是否已排除
        $checkStmt = $db->prepare("
            SELECT id FROM excluded_phones WHERE phone_id = :phone_id
        ");
        $checkStmt->execute(['phone_id' => $phoneId]);
        
        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => '该记录已在排除列表中'];
        }
        
        $stmt = $db->prepare("
            INSERT INTO excluded_phones (phone_id, excluded_by)
            VALUES (:phone_id, :excluded_by)
        ");
        
        $result = $stmt->execute([
            'phone_id' => $phoneId,
            'excluded_by' => $excludedBy
        ]);
        
        if ($result) {
            Logger::log('exclude_phone', ['phone_id' => $phoneId, 'excluded_by' => $excludedBy]);
            return ['success' => true, 'message' => '已添加到排除列表'];
        }
        
        return ['success' => false, 'message' => '操作失败'];
    }

    /**
     * 获取所有排除记录
     */
    public function getExcludedPhones(): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            SELECT ep.id as excluded_id, ep.excluded_at, ep.excluded_by,
                   p.id, p.name, p.phone, p.company, p.address, p.note
            FROM excluded_phones ep
            INNER JOIN phones p ON ep.phone_id = p.id
            ORDER BY ep.excluded_at DESC
        ");
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * 删除排除记录 (恢复到可搜索状态)
     */
    public function deleteExcluded(int $excludedId): array
    {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("DELETE FROM excluded_phones WHERE id = :id");
        $result = $stmt->execute(['id' => $excludedId]);
        
        if ($result) {
            Logger::log('restore_excluded_phone', ['excluded_id' => $excludedId]);
            return ['success' => true, 'message' => '已恢复记录'];
        }
        
        return ['success' => false, 'message' => '操作失败'];
    }

    /**
     * 永久删除电话记录
     */
    public function deletePhone(int $id): array
    {
        $db = Database::getConnection();
        
        // 由于设置了 ON DELETE CASCADE，删除 phones 记录会自动删除 excluded_phones 中的关联记录
        $stmt = $db->prepare("DELETE FROM phones WHERE id = :id");
        $result = $stmt->execute(['id' => $id]);
        
        if ($result) {
            Logger::log('delete_phone_permanent', ['phone_id' => $id]);
            return ['success' => true, 'message' => '记录已永久删除'];
        }
        
        return ['success' => false, 'message' => '删除失败'];
    }
}
