<?php
/**
 * 更新用户信息API
 * 处理用户基本信息更新请求
 * 
 * 请求方法: PUT
 * URL: /api/user/update
 * 
 * 请求参数:
 * - nickname: 昵称(可选)
 * - gender: 性别(可选，0-未知，1-男，2-女)
 * - phone: 手机号(可选)
 * - email: 邮箱(可选)
 * - birthday: 生日(可选，格式：YYYY-MM-DD)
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

// 确保用户已登录
$userId = getCurrentUserId();
if (!$userId) {
    jsonResponse(401, '未授权，请先登录');
}

// 获取请求数据
$putData = file_get_contents('php://input');
$requestData = json_decode($putData, true);

if (empty($requestData)) {
    jsonResponse(400, '无效的请求数据');
}

// 可更新的字段
$allowedFields = ['nickname', 'gender', 'phone', 'email', 'birthday', 'avatar'];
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
    
    // 绑定参数
    foreach ($updateData as $field => $value) {
        $stmt->bindValue(":$field", $value);
    }
    $stmt->bindValue(':userId', $userId);
    
    // 执行更新
    $stmt->execute();
    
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
            id, username, nickname, avatar, gender, phone, email,
            DATE_FORMAT(birthday, '%Y-%m-%d') as birthday
        FROM users
        WHERE id = :userId
    ");
    $stmt->bindValue(':userId', $userId);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 记录日志
    logMessage('INFO', '更新用户信息成功', [
        'userId' => $userId,
        'updatedFields' => array_keys($updateData),
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '更新成功', $user);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '更新用户信息失败', [
        'userId' => $userId,
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} 