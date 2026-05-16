<?php

/**
 * API 路由入口
 * 处理所有 HTTP 请求并路由到相应的控制器
 */

// 允许跨域请求 (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// 处理 OPTIONS 预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 自动加载类
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../src/' . $class . '.php',
        __DIR__ . '/../src/Controllers/' . $class . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// 初始化数据库
$dbPath = getenv('DB_PATH') ?: __DIR__ . '/../data/phonebook.db';
Database::init($dbPath);

// 解析请求路径和方法
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$parsedUrl = parse_url($requestUri);
$path = $parsedUrl['path'];

// 移除 /api 前缀
$path = preg_replace('#^/api#', '', $path);

// 解析 query 参数
parse_str($parsedUrl['query'] ?? '', $queryParams);

// 获取请求 body
$requestBody = file_get_contents('php://input');
$postData = json_decode($requestBody, true) ?? [];

/**
 * 路由处理函数
 */
function route($method, $pattern, $handler) {
    global $requestMethod, $path;
    
    if ($requestMethod !== $method) {
        return false;
    }
    
    // 将路由模式转换为正则表达式
    $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
    $regex = '#^' . $regex . '$#';
    
    if (preg_match($regex, $path, $matches)) {
        // 提取路径参数
        $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        call_user_func($handler, $params);
        return true;
    }
    
    return false;
}

/**
 * 返回 JSON 响应
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 错误处理
 */
set_exception_handler(function($e) {
    error_log("API Error: " . $e->getMessage());
    jsonResponse([
        'success' => false,
        'message' => '服务器错误: ' . $e->getMessage()
    ], 500);
});

// ========== 公共路由 ==========

// 获取随机15条记录
route('GET', '/phones/random', function() {
    $controller = new PhoneController();
    $phones = $controller->getRandomPhones();
    jsonResponse(['success' => true, 'data' => $phones]);
});

// 搜索电话记录
route('GET', '/phones/search', function() use ($queryParams) {
    $keyword = $queryParams['keyword'] ?? '';
    
    if (empty($keyword)) {
        jsonResponse(['success' => false, 'message' => '请输入搜索关键词'], 400);
    }
    
    $controller = new PhoneController();
    $phones = $controller->searchPhones($keyword);
    jsonResponse(['success' => true, 'data' => $phones, 'keyword' => $keyword]);
});

// 获取热门搜索词
route('GET', '/search-keywords/hot', function() {
    $controller = new PhoneController();
    $keywords = $controller->getHotKeywords();
    jsonResponse(['success' => true, 'data' => $keywords]);
});

// ========== 管理员路由 ==========

// 管理员登录
route('POST', '/admin/login', function() use ($postData) {
    $username = $postData['username'] ?? '';
    $password = $postData['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        jsonResponse(['success' => false, 'message' => '用户名和密码不能为空'], 400);
    }
    
    $controller = new AdminController();
    $result = $controller->login($username, $password);
    
    jsonResponse($result, $result['success'] ? 200 : 401);
});

// 获取所有电话记录
route('GET', '/admin/phones', function() use ($queryParams) {
    $page = (int)($queryParams['page'] ?? 1);
    $limit = (int)($queryParams['limit'] ?? 50);
    
    $controller = new AdminController();
    $result = $controller->getAllPhones($page, $limit);
    jsonResponse(['success' => true, 'data' => $result]);
});

// 更新电话记录
route('PUT', '/admin/phones/{id}', function($params) use ($postData) {
    $id = (int)$params['id'];
    
    $controller = new AdminController();
    $result = $controller->updatePhone($id, $postData);
    jsonResponse($result);
});

// 永久删除电话记录
route('DELETE', '/admin/phones/{id}', function($params) {
    $id = (int)$params['id'];
    
    $controller = new AdminController();
    $result = $controller->deletePhone($id);
    jsonResponse($result);
});

// 导入 CSV
route('POST', '/admin/phones/import', function() use ($postData) {
    $csvContent = $postData['csvContent'] ?? '';
    
    if (empty($csvContent)) {
        jsonResponse(['success' => false, 'message' => 'CSV 内容不能为空'], 400);
    }
    
    $controller = new AdminController();
    $result = $controller->importCSV($csvContent);
    jsonResponse($result);
});

// 添加到排除列表
route('POST', '/admin/phones/{id}/exclude', function($params) use ($postData) {
    $id = (int)$params['id'];
    $excludedBy = $postData['excludedBy'] ?? 'admin';
    
    $controller = new AdminController();
    $result = $controller->excludePhone($id, $excludedBy);
    jsonResponse($result);
});

// 获取排除列表
route('GET', '/admin/excluded', function() {
    $controller = new AdminController();
    $phones = $controller->getExcludedPhones();
    jsonResponse(['success' => true, 'data' => $phones]);
});

// 删除排除记录
route('DELETE', '/admin/excluded/{id}', function($params) {
    $id = (int)$params['id'];
    
    $controller = new AdminController();
    $result = $controller->deleteExcluded($id);
    jsonResponse($result);
});

// 获取日志
route('GET', '/admin/logs', function() use ($queryParams) {
    $limit = (int)($queryParams['limit'] ?? 50);
    $logs = Logger::getRecentLogs($limit);
    jsonResponse(['success' => true, 'data' => $logs]);
});

// 404 处理
jsonResponse([
    'success' => false,
    'message' => '接口不存在',
    'path' => $path,
    'method' => $requestMethod
], 404);
