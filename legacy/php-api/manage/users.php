<?php
/**
 * 用户管理API
 * 处理用户管理相关请求
 * 
 * 请求方法: PUT
 * URL: /api/manage/users/{id}
 * 
 * 请求参数:
 * - nickname: 昵称(可选)
 * - gender: 性别(可选，0-未知，1-男，2-女)
 * - region: 地区(可选)
 * 
 * 响应:
 * - code: 状态码
 * - message: 消息
 * - data: 更新后的用户信息
 */

// 检查请求方法
if (!checkRequestMethod('PUT')) {
    jsonResponse(405, '方法不允许');
}

// 获取请求路径中的用户ID
$pathSegments = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
// 记录原始路径信息
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
logMessage('DEBUG', '用户信息更新路径解析', [
    'requestUri' => $requestUri,
    'pathSegments' => $pathSegments
]);

// 尝试从不同途径获取用户ID
$userId = null;
// 从路径段提取
if (isset($pathSegments[2]) && is_numeric($pathSegments[2])) {
    $userId = $pathSegments[2];
}
// 如果PATH_INFO失效，尝试从REQUEST_URI直接提取
if (!$userId) {
    preg_match('/\/(?:api\/)?manage\/users\/(\d+)/', $requestUri, $matches);
    $userId = isset($matches[1]) ? $matches[1] : null;
}

// 记录提取的用户ID
logMessage('DEBUG', '用户ID提取结果', [
    'userId' => $userId
]);

// 确保用户已登录
$currentUserId = getCurrentUserId();
// 添加调试日志 - 记录认证信息
logMessage('DEBUG', '用户信息更新：认证检查', [
    'currentUserId' => $currentUserId,
    'authorization' => getallheaders()['Authorization'] ?? '未提供',
    'requestToken' => substr(getRequestToken(), 0, 20) . '...',  // 仅记录部分token以保护隐私
    'requestPath' => $_SERVER['REQUEST_URI'],
    'requestMethod' => $_SERVER['REQUEST_METHOD'],
    'jwt_secret_info' => '密钥长度:' . strlen(JWT_SECRET) . ', 起始:' . substr(JWT_SECRET, 0, 3) . '...'
]);

if (!$currentUserId) {
    // 添加详细的认证失败日志
    logMessage('ERROR', '用户信息更新失败: 认证失败', [
        'requestPath' => $_SERVER['REQUEST_URI'],
        'headers' => getallheaders(),
        'method' => $_SERVER['REQUEST_METHOD']
    ]);
    jsonResponse(401, '未授权，请先登录或重新登录（可能是密钥问题）');
}

// 如果未提供userId，返回错误
if (!$userId) {
    logMessage('WARNING', '用户信息更新失败: 未提供用户ID', [
        'currentUserId' => $currentUserId,
        'requestPath' => $_SERVER['REQUEST_URI']
    ]);
    jsonResponse(400, '请提供要更新的用户ID');
}

// 判断是否有权限更新
if ($userId != $currentUserId) {
    logMessage('WARNING', '用户信息更新失败: 无权更新其他用户信息', [
        'requestUserId' => $userId,
        'currentUserId' => $currentUserId
    ]);
    jsonResponse(403, '没有权限更新此用户信息');
}

// 获取请求数据
$putData = file_get_contents('php://input');
$requestData = json_decode($putData, true);

if (empty($requestData)) {
    jsonResponse(400, '无效的请求数据');
}

// 添加调试日志
logMessage('DEBUG', '用户信息更新请求数据', [
    'userId' => $userId,
    'requestData' => $requestData
]);

// 处理性别字段，支持文本形式传入
if (isset($requestData['gender']) && is_string($requestData['gender'])) {
    if ($requestData['gender'] === '男') {
        $requestData['gender'] = 1;
    } else if ($requestData['gender'] === '女') {
        $requestData['gender'] = 2;
    } else {
        $requestData['gender'] = 0; // 保密
    }
}

// 添加调试日志，记录性别字段处理
if (isset($requestData['gender'])) {
    logMessage('DEBUG', '性别字段处理', [
        'original' => $requestData['gender'],
        'type' => gettype($requestData['gender']),
        'processed' => $requestData['gender']
    ]);
}

// 可更新的字段
$allowedFields = ['nickname', 'gender', 'region', 'phone'];
$updateData = [];
$updateSql = [];

// 构建更新字段和参数
foreach ($allowedFields as $field) {
    if (isset($requestData[$field])) {
        $updateData[$field] = $requestData[$field];
        $updateSql[] = "$field = :$field";
    }
}

// 没有字段需要更新
if (empty($updateSql)) {
    jsonResponse(400, '无有效的更新字段');
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 更新用户信息
    $sql = "UPDATE users SET " . implode(', ', $updateSql) . ", update_time = NOW() WHERE id = :userId";
    $stmt = $db->prepare($sql);
    
    // 记录SQL语句
    logMessage('DEBUG', '执行SQL更新', [
        'sql' => $sql,
        'updateData' => $updateData,
        'userId' => $userId
    ]);
    
    // 绑定参数
    foreach ($updateData as $field => $value) {
        $stmt->bindValue(":$field", $value);
    }
    $stmt->bindValue(':userId', $userId);
    
    // 执行更新
    $stmt->execute();
    
    // 记录更新结果
    logMessage('DEBUG', '更新执行结果', [
        'rowCount' => $stmt->rowCount(),
        'userId' => $userId
    ]);
    
    // 如果没有行受影响（可能是数据没有变化）
    if ($stmt->rowCount() == 0) {
        // 检查用户是否存在
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE id = :userId");
        $checkStmt->bindValue(':userId', $userId);
        $checkStmt->execute();
        
        if ($checkStmt->fetchColumn() == 0) {
            jsonResponse(404, '用户不存在');
        }
        
        // 用户存在但数据没有变化
        jsonResponse(200, '数据未变化', $updateData);
    }
    
    // 获取更新后的用户信息
    $stmt = $db->prepare("
        SELECT 
            id, username, nickname, avatar, gender, region, phone
        FROM users
        WHERE id = :userId
    ");
    $stmt->bindValue(':userId', $userId);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 格式化性别
    if (isset($user['gender'])) {
        switch ($user['gender']) {
            case 0:
                $user['genderText'] = '保密';
                break;
            case 1:
                $user['genderText'] = '男';
                break;
            case 2:
                $user['genderText'] = '女';
                break;
            default:
                $user['genderText'] = '保密';
        }
    }
    
    // 记录日志
    logMessage('INFO', '用户信息管理更新成功', [
        'userId' => $userId,
        'updatedFields' => array_keys($updateData),
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '更新成功', $user);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '用户信息管理更新失败', [
        'userId' => $userId,
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} 