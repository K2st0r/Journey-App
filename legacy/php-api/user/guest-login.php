<?php
/**
 * 游客登录API
 * 自动创建游客账号并返回token和用户信息
 * 
 * 请求方法: POST
 * URL: /api/user/guest-login
 * 
 * 请求参数: 无
 * 
 * 响应:
 * - code: 状态码
 * - message: 消息
 * - data: 
 *   - token: JWT token
 *   - userInfo: 用户信息
 */

// 检查请求方法
if (!checkRequestMethod('POST')) {
    jsonResponse(405, '方法不允许');
}

// 获取请求数据
$postData = file_get_contents('php://input');
$requestData = json_decode($postData, true);

// 如果JSON解析失败，尝试获取POST数据
if (empty($requestData)) {
    $requestData = $_POST;
}

// 获取设备标识
$deviceId = isset($requestData['deviceId']) ? $requestData['deviceId'] : null;

// 如果没有提供设备标识，生成一个基于IP和User-Agent的标识
if (empty($deviceId)) {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $deviceId = 'fallback_' . md5($ipAddress . $userAgent . date('Y-m-d'));
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 检查该设备是否已经创建过游客账号
    $checkDeviceStmt = $db->prepare("
        SELECT id, username, nickname, avatar, gender, role, create_time 
        FROM users 
        WHERE device_id = :device_id AND is_guest = 1 AND status = 1
        ORDER BY create_time ASC
        LIMIT 1
    ");
    $checkDeviceStmt->bindParam(':device_id', $deviceId);
    $checkDeviceStmt->execute();
    
    $existingGuest = $checkDeviceStmt->fetch();
    
    if ($existingGuest) {
        // 设备已有游客账号，直接登录现有账号
        logMessage('INFO', '设备已有游客账号，登录现有账号', [
            'device_id' => $deviceId,
            'existing_user_id' => $existingGuest['id'],
            'existing_username' => $existingGuest['username'],
            'ip' => $_SERVER['REMOTE_ADDR']
        ]);
        
        // 更新最后登录时间
        $updateLoginStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $updateLoginStmt->bindParam(':id', $existingGuest['id']);
        $updateLoginStmt->execute();
        
        // 生成token
        $tokenPayload = [
            'user_id' => $existingGuest['id'],
            'username' => $existingGuest['username'],
            'role' => $existingGuest['role'],
            'is_guest' => true
        ];
        
        $token = generateToken($tokenPayload);
        
        // 准备用户信息
        $userInfo = [
            'id' => $existingGuest['id'],
            'username' => $existingGuest['username'],
            'nickname' => $existingGuest['nickname'],
            'avatar' => $existingGuest['avatar'] ?: '/static/logo.png',
            'gender' => $existingGuest['gender'],
            'role' => $existingGuest['role'],
            'isGuest' => true
        ];
        
        // 返回成功响应
        jsonResponse(200, '游客登录成功', [
            'token' => $token,
            'userInfo' => $userInfo,
            'isExisting' => true // 标记为已存在的账号
        ]);
        
        return; // 结束执行
    }
    
    // 生成唯一的游客用户名和昵称
    $timestamp = time();
    $randomCode = sprintf('%04d', mt_rand(1000, 9999));
    $guestUsername = 'guest_' . $timestamp . '_' . $randomCode;
    $guestNickname = '游客' . $randomCode;
    
    // 确保用户名唯一性（虽然概率很小，但为了安全起见）
    $attempts = 0;
    while ($attempts < 5) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
        $stmt->bindParam(':username', $guestUsername);
        $stmt->execute();
        
        if ($stmt->fetchColumn() == 0) {
            break; // 用户名不存在，可以使用
        }
        
        // 重新生成用户名
        $randomCode = sprintf('%04d', mt_rand(1000, 9999));
        $guestUsername = 'guest_' . $timestamp . '_' . $randomCode;
        $guestNickname = '游客' . $randomCode;
        $attempts++;
    }
    
    if ($attempts >= 5) {
        jsonResponse(500, '生成游客账号失败，请重试');
    }
    
    // 为游客生成一个简单的密码（用户不需要知道）
    $guestPassword = 'guest_' . $timestamp . '_' . $randomCode;
    $hashedPassword = passwordHash($guestPassword);
    
    // 插入游客用户
    $insertStmt = $db->prepare("
        INSERT INTO users (
            username, password, nickname, gender, phone, email, 
            avatar, status, role, is_guest, device_id, last_login, create_time
        ) VALUES (
            :username, :password, :nickname, 0, '', '', 
            '/static/logo.png', 1, 0, 1, :device_id, NOW(), NOW()
        )
    ");
    
    $insertStmt->bindParam(':username', $guestUsername);
    $insertStmt->bindParam(':password', $hashedPassword);
    $insertStmt->bindParam(':nickname', $guestNickname);
    $insertStmt->bindParam(':device_id', $deviceId);
    
    $insertStmt->execute();
    
    // 获取新用户ID
    $userId = $db->lastInsertId();
    
    // 生成token
    $tokenPayload = [
        'user_id' => $userId,
        'username' => $guestUsername,
        'role' => 0, // 普通用户
        'is_guest' => true
    ];
    
    $token = generateToken($tokenPayload);
    
    // 准备用户信息
    $userInfo = [
        'id' => $userId,
        'username' => $guestUsername,
        'nickname' => $guestNickname,
        'avatar' => '/static/logo.png',
        'gender' => 0,
        'role' => 0,
        'isGuest' => true
    ];
    
    // 添加登录日志
    logMessage('INFO', '新游客账号创建成功', [
        'user_id' => $userId,
        'username' => $guestUsername,
        'nickname' => $guestNickname,
        'device_id' => $deviceId,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '游客登录成功', [
        'token' => $token,
        'userInfo' => $userInfo,
        'isExisting' => false // 标记为新创建的账号
    ]);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '游客登录接口数据库错误', [
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
}
