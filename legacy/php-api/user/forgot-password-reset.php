<?php
/**
 * 忘记密码 - 重置密码API
 * 重置用户密码
 * 
 * 请求方法: POST
 * URL: /api/user/forgot-password/reset
 * 
 * 请求体(JSON):
 * - username: 用户名
 * - newPassword: 新密码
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
logMessage('DEBUG', '忘记密码-重置密码API被调用', [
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
if (!isset($requestData['username']) || !isset($requestData['newPassword'])) {
    logMessage('WARNING', '重置密码失败: 参数不完整', [
        'hasUsername' => isset($requestData['username']),
        'hasNewPassword' => isset($requestData['newPassword'])
    ]);
    jsonResponse(400, '请提供用户名和新密码');
    exit();
}

// 验证新密码格式
if (strlen($requestData['newPassword']) < 6) {
    logMessage('WARNING', '重置密码失败: 新密码太短', [
        'username' => $requestData['username'],
        'passwordLength' => strlen($requestData['newPassword'])
    ]);
    jsonResponse(400, '新密码长度不能少于6位');
    exit();
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 记录数据库连接状态
    logMessage('DEBUG', '数据库连接状态', [
        'connected' => ($db !== null) ? 'YES' : 'NO'
    ]);
    
    // 先查询用户是否存在
    $stmt = $db->prepare("SELECT id, username FROM users WHERE username = :username");
    $stmt->bindParam(':username', $requestData['username']);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 记录查询结果
    logMessage('DEBUG', '用户查询结果', [
        'username' => $requestData['username'],
        'found' => ($user !== false) ? 'YES' : 'NO',
        'user_id' => $user ? $user['id'] : 'N/A'
    ]);
    
    if (!$user) {
        logMessage('ERROR', '重置密码失败: 用户不存在', ['username' => $requestData['username']]);
        jsonResponse(404, '用户不存在');
        exit();
    }
    
    // 对新密码进行加密
    $hashedPassword = passwordHash($requestData['newPassword']);
    
    // 记录哈希密码信息（不包含完整哈希）
    logMessage('DEBUG', '生成密码哈希', [
        'userId' => $user['id'],
        'newHashLength' => strlen($hashedPassword),
        'newHashStart' => substr($hashedPassword, 0, 10) . '...'
    ]);
    
    // 更新密码
    $updateStmt = $db->prepare("UPDATE users SET password = :password, update_time = NOW() WHERE id = :userId");
    $updateStmt->bindParam(':password', $hashedPassword);
    $updateStmt->bindParam(':userId', $user['id']);
    
    // 记录SQL执行前的信息
    logMessage('DEBUG', '执行密码重置SQL前', [
        'userId' => $user['id'],
        'sql' => "UPDATE users SET password = [MASKED], update_time = NOW() WHERE id = " . $user['id']
    ]);
    
    $updateStmt->execute();
    
    // 检查是否实际更新了密码
    $rowCount = $updateStmt->rowCount();
    logMessage('DEBUG', '密码重置SQL执行结果', [
        'userId' => $user['id'],
        'rowCount' => $rowCount
    ]);
    
    if ($rowCount === 0) {
        logMessage('WARNING', '重置密码失败: 数据库未更新', ['userId' => $user['id']]);
        jsonResponse(500, '密码重置失败');
        exit();
    }
    
    // 再次查询检查是否真的更新了
    $verifyStmt = $db->prepare("SELECT password FROM users WHERE id = :userId");
    $verifyStmt->bindParam(':userId', $user['id']);
    $verifyStmt->execute();
    $updatedUser = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    // 验证新密码哈希是否已存入数据库
    $passwordUpdatedCorrectly = $updatedUser && $updatedUser['password'] === $hashedPassword;
    logMessage('DEBUG', '验证密码已更新', [
        'userId' => $user['id'],
        'passwordUpdatedCorrectly' => $passwordUpdatedCorrectly ? 'YES' : 'NO',
        'dbHashStart' => $updatedUser ? substr($updatedUser['password'], 0, 10) . '...' : 'NULL'
    ]);
    
    if (!$passwordUpdatedCorrectly) {
        logMessage('ERROR', '密码重置异常: 数据库中的密码与预期不符', [
            'userId' => $user['id']
        ]);
    }
    
    // 记录成功日志
    logMessage('INFO', '用户成功重置密码', [
        'userId' => $user['id'],
        'username' => $user['username'],
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '密码重置成功');
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '重置密码失败: 数据库错误', [
        'username' => $requestData['username'],
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
    exit();
} catch (Exception $e) {
    // 记录意外异常
    logMessage('ERROR', '重置密码失败: 意外错误', [
        'username' => $requestData['username'],
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    jsonResponse(500, '服务器内部错误');
    exit();
}

// 如果代码执行到这里，说明有问题但没有被上面的代码捕获
logMessage('ERROR', '重置密码失败: 未知原因', [
    'username' => $requestData['username']
]);

jsonResponse(500, '服务器内部错误'); 