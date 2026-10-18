<?php
/**
 * 密码修改API
 * 修改用户密码
 * 
 * 请求方法: PUT
 * URL: /api/user/password
 * 
 * 请求体(JSON):
 * - oldPassword: 旧密码
 * - newPassword: 新密码
 * 
 * 响应:
 * - code: 状态码 (200: 成功, 400: 参数错误, 401: 未授权, 403: 旧密码错误)
 * - message: 消息
 */

// 包含必要的文件
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../config/config.php';

// 检查请求方法
if (!checkRequestMethod('PUT')) {
    jsonResponse(405, '方法不允许');
}

// 确保用户已登录
$userId = getCurrentUserId();
if (!$userId) {
    // 添加详细的认证失败日志
    logMessage('ERROR', '修改密码失败: 用户未登录', [
        'requestPath' => $_SERVER['REQUEST_URI'],
        'headers' => getallheaders(),
        'method' => $_SERVER['REQUEST_METHOD']
    ]);
    jsonResponse(401, '未授权，请先登录');
}

// 获取请求数据
$putData = file_get_contents('php://input');
$requestData = json_decode($putData, true);

// 验证请求数据
if (!isset($requestData['oldPassword']) || !isset($requestData['newPassword'])) {
    logMessage('WARNING', '修改密码失败: 参数不完整', [
        'userId' => $userId,
        'hasOldPassword' => isset($requestData['oldPassword']),
        'hasNewPassword' => isset($requestData['newPassword'])
    ]);
    jsonResponse(400, '请提供旧密码和新密码');
}

// 验证新密码格式
if (strlen($requestData['newPassword']) < 6) {
    logMessage('WARNING', '修改密码失败: 新密码太短', [
        'userId' => $userId,
        'passwordLength' => strlen($requestData['newPassword'])
    ]);
    jsonResponse(400, '新密码长度不能少于6位');
}

// 检查新旧密码是否相同
if ($requestData['oldPassword'] === $requestData['newPassword']) {
    logMessage('WARNING', '修改密码失败: 新旧密码相同', [
        'userId' => $userId
    ]);
    jsonResponse(400, '新密码不能与旧密码相同');
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 先查询用户当前密码
    $stmt = $db->prepare("SELECT password FROM users WHERE id = :userId");
    $stmt->bindParam(':userId', $userId);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        logMessage('ERROR', '修改密码失败: 用户不存在', ['userId' => $userId]);
        jsonResponse(404, '用户不存在');
    }
    
    // 记录密码验证信息（不包含实际密码）
    logMessage('DEBUG', '密码验证过程', [
        'userId' => $userId, 
        'passwordLength' => strlen($user['password']),
        'hashedStart' => substr($user['password'], 0, 10) . '...'
    ]);
    
    // 验证旧密码
    if (!passwordVerify($requestData['oldPassword'], $user['password'])) {
        logMessage('WARNING', '修改密码失败: 旧密码错误', ['userId' => $userId]);
        jsonResponse(403, '原密码不正确');
    }
    
    // 对新密码进行加密
    $hashedPassword = passwordHash($requestData['newPassword']);
    
    // 记录哈希密码信息（不包含完整哈希）
    logMessage('DEBUG', '生成密码哈希', [
        'userId' => $userId,
        'newHashLength' => strlen($hashedPassword),
        'newHashStart' => substr($hashedPassword, 0, 10) . '...'
    ]);
    
    // 更新密码
    $updateStmt = $db->prepare("UPDATE users SET password = :password, update_time = NOW() WHERE id = :userId");
    $updateStmt->bindParam(':password', $hashedPassword);
    $updateStmt->bindParam(':userId', $userId);
    
    // 记录SQL执行前的信息
    logMessage('DEBUG', '执行密码更新SQL前', [
        'userId' => $userId,
        'sql' => "UPDATE users SET password = [MASKED], update_time = NOW() WHERE id = $userId"
    ]);
    
    $updateStmt->execute();
    
    // 检查是否实际更新了密码
    $rowCount = $updateStmt->rowCount();
    logMessage('DEBUG', '密码更新SQL执行结果', [
        'userId' => $userId,
        'rowCount' => $rowCount
    ]);
    
    if ($rowCount === 0) {
        logMessage('WARNING', '修改密码失败: 数据库未更新', ['userId' => $userId]);
        jsonResponse(500, '密码更新失败');
    }
    
    // 再次查询检查是否真的更新了
    $verifyStmt = $db->prepare("SELECT password FROM users WHERE id = :userId");
    $verifyStmt->bindParam(':userId', $userId);
    $verifyStmt->execute();
    $updatedUser = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    // 验证新密码哈希是否已存入数据库
    $passwordUpdatedCorrectly = $updatedUser && $updatedUser['password'] === $hashedPassword;
    logMessage('DEBUG', '验证密码已更新', [
        'userId' => $userId,
        'passwordUpdatedCorrectly' => $passwordUpdatedCorrectly ? 'YES' : 'NO',
        'dbHashStart' => $updatedUser ? substr($updatedUser['password'], 0, 10) . '...' : 'NULL'
    ]);
    
    if (!$passwordUpdatedCorrectly) {
        logMessage('ERROR', '密码更新异常: 数据库中的密码与预期不符', [
            'userId' => $userId
        ]);
    }
    
    // 记录成功日志
    logMessage('INFO', '用户成功修改密码', [
        'userId' => $userId,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '密码修改成功');
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '修改密码失败: 数据库错误', [
        'userId' => $userId,
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} catch (Exception $e) {
    // 记录意外异常
    logMessage('ERROR', '修改密码失败: 意外错误', [
        'userId' => $userId,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    jsonResponse(500, '服务器内部错误');
}

// 如果代码执行到这里，说明有问题但没有被上面的代码捕获
logMessage('ERROR', '修改密码失败: 未知原因', [
    'userId' => $userId,
    'requestData' => $requestData
]);

// 添加调试信息
logMessage('DEBUG', '准备返回JSON响应', [
    'code' => 500,
    'message' => '服务器内部错误',
    'response_sent' => headers_sent() ? 'YES' : 'NO',
    'output_buffering' => ob_get_level()
]);

// 确保之前没有输出过其他内容
if (ob_get_level()) {
    ob_clean();  // 清除之前的输出缓存
}

// 确保正确设置Content-Type
header('Content-Type: application/json; charset=utf-8');

// 输出JSON响应
jsonResponse(500, '服务器内部错误'); 