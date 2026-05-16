<?php

/**
 * 数据库填充脚本
 * 创建默认管理员账号和演示电话数据
 */

$db = Database::getConnection();

// 创建默认管理员账号
$stmt = $db->prepare("
    INSERT OR IGNORE INTO users (username, password_hash)
    VALUES (:username, :password_hash)
");

$stmt->execute([
    'username' => 'admin',
    'password_hash' => password_hash('admin123', PASSWORD_DEFAULT)
]);

// 生成100+条演示电话数据
$surnames = ['张', '李', '王', '刘', '陈', '杨', '赵', '黄', '周', '吴', '徐', '孙', '胡', '朱', '高', '林', '何', '郭', '马', '罗'];
$givenNames = ['伟', '芳', '娜', '秀英', '敏', '静', '丽', '强', '磊', '军', '洋', '勇', '艳', '杰', '娟', '涛', '明', '超', '秀兰', '霞'];
$companies = [
    '阿里巴巴科技有限公司',
    '腾讯科技有限公司',
    '百度在线网络技术公司',
    '字节跳动科技有限公司',
    '美团点评科技有限公司',
    '京东集团',
    '网易公司',
    '华为技术有限公司',
    '小米科技有限公司',
    '滴滴出行科技有限公司',
    '新浪技术有限公司',
    '搜狐公司',
    '携程旅行网',
    '拼多多科技有限公司',
    '快手科技有限公司',
    '中国移动通信集团',
    '中国电信集团',
    '中国联通集团',
    '招商银行',
    '工商银行'
];

$cities = ['北京', '上海', '广州', '深圳', '杭州', '南京', '成都', '重庆', '武汉', '西安'];
$districts = ['朝阳区', '海淀区', '浦东新区', '天河区', '南山区', '西湖区', '武侯区', '江北区', '洪山区', '雁塔区'];

$stmt = $db->prepare("
    INSERT INTO phones (name, phone, company, address, note)
    VALUES (:name, :phone, :company, :address, :note)
");

for ($i = 0; $i < 120; $i++) {
    $surname = $surnames[array_rand($surnames)];
    $givenName = $givenNames[array_rand($givenNames)];
    $name = $surname . $givenName;
    
    // 生成随机手机号 (13x, 15x, 18x 开头)
    $prefixes = ['130', '131', '132', '133', '135', '136', '137', '138', '139', 
                 '150', '151', '152', '153', '155', '156', '157', '158', '159',
                 '180', '181', '182', '183', '185', '186', '187', '188', '189'];
    $phone = $prefixes[array_rand($prefixes)] . sprintf('%08d', rand(10000000, 99999999));
    
    $company = $companies[array_rand($companies)];
    $city = $cities[array_rand($cities)];
    $district = $districts[array_rand($districts)];
    $street = rand(1, 999) . '号';
    $address = $city . '市' . $district . $street;
    
    $notes = ['销售经理', '技术总监', '产品经理', '人力资源', '市场总监', '财务经理', '运营总监', null, null];
    $note = $notes[array_rand($notes)];
    
    // 随机让一些记录的姓名或电话为空，用于测试去重逻辑
    if ($i % 15 === 0) {
        $name = null;
    } elseif ($i % 17 === 0) {
        $phone = null;
    }
    
    $stmt->execute([
        'name' => $name,
        'phone' => $phone,
        'company' => $company,
        'address' => $address,
        'note' => $note
    ]);
}

error_log("Seed completed: 120 phone records created, default admin user created");
