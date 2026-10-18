<?php
/**
 * 忘记密码 - 验证用户名API
 * 验证用户是否存在
 * 
 * 请求方法: POST
 * URL: /api/user/forgot-password/verify
 * 
 * 请求体(JSON):
 * - username: 用户名
 * 
 * 响应:
 * - code: 状态码 (200: 成功, 400: 参数错误, 404: 用户不存在)
 * - message: 消息
 */

// 包含必要的文件
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';

// 记录请求信息，帮助调试
logMessage('DEBUG', '忘记密码-验证用户名API被调用', [
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'not set',
    'raw_input' => file_get_contents('php://input')
]);

// 检查请求方法
if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
    logMessage('WARNING', '请求方法不允许', [
        'expected' => 'POST',
        'actual' => $_SERVER['REQUEST_METHOD']
    ]);
    header('HTTP/1.1 405 Method Not Allowed');
    jsonResponse(405, '方法不允许');
    exit();
}

// 获取请求数据
$postData = file_get_contents('php://input');
$requestData = json_decode($postData, true);

// 记录解析后的请求数据
logMessage('DEBUG', '解析请求数据', [
    'raw_data' => $postData,
    'parsed_data' => $requestData,
    'json_error' => json_last_error_msg()
]);

// 验证请求数据
if (!isset($requestData['username']) || empty($requestData['username'])) {
    logMessage('WARNING', '验证用户名失败: 参数不完整', [
        'hasUsername' => isset($requestData['username'])
    ]);
    jsonResponse(400, '请提供用户名');
    exit();
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 记录数据库连接状态
    logMessage('DEBUG', '数据库连接状态', [
        'connected' => ($db !== null) ? 'YES' : 'NO'
    ]);
    
    // 查询用户是否存在
    $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
    $stmt->bindParam(':username', $requestData['username']);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 记录查询结果
    logMessage('DEBUG', '用户查询结果', [
        'username' => $requestData['username'],
        'found' => ($user !== false) ? 'YES' : 'NO'
    ]);
    
    if (!$user) {
        logMessage('WARNING', '验证用户名失败: 用户不存在', [
            'username' => $requestData['username']
        ]);
        jsonResponse(404, '用户不存在');
        exit();
    }
    
    // 记录成功日志
    logMessage('INFO', '用户名验证成功', [
        'username' => $requestData['username'],
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '用户验证成功');
    exit();
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '验证用户名失败: 数据库错误', [
        'username' => $requestData['username'],
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
    exit();
} catch (Exception $e) {
    // 记录意外异常
    logMessage('ERROR', '验证用户名失败: 意外错误', [
        'username' => $requestData['username'],
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    jsonResponse(500, '服务器内部错误');
    exit();
}

// 如果代码执行到这里，说明有问题但没有被上面的代码捕获
logMessage('ERROR', '验证用户名失败: 未知原因', [
    'username' => $requestData['username']
]);

jsonResponse(500, '服务器内部错误'); 