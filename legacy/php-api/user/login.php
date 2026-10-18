<?php
/**
 * 用户登录API
 * 接收用户名和密码，验证后返回token和用户信息
 * 
 * 请求方法: POST
 * URL: /api/user/login
 * 
 * 请求参数:
 * - username: 用户名
 * - password: 密码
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

// 验证必填参数
if (empty($requestData['username']) || empty($requestData['password'])) {
    jsonResponse(400, '用户名和密码不能为空');
}

$username = $requestData['username'];
$password = $requestData['password'];

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 查询用户
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :username AND status = 1");
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    $user = $stmt->fetch();
    
    // 用户不存在或密码错误
    if (!$user || !passwordVerify($password, $user['password'])) {
        // 添加错误日志
        logMessage('WARNING', '登录失败', [
            'username' => $username,
            'ip' => $_SERVER['REMOTE_ADDR']
        ]);
        
        jsonResponse(401, '用户名或密码错误');
    }
    
    // 更新最后登录时间
    $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
    $updateStmt->bindParam(':id', $user['id']);
    $updateStmt->execute();
    
    // 生成token
    $tokenPayload = [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role']
    ];
    
    $token = generateToken($tokenPayload);
    
    // 准备用户信息，不包含敏感数据
    $userInfo = [
        'id' => $user['id'],
        'username' => $user['username'],
        'nickname' => $user['nickname'],
        'avatar' => $user['avatar'],
        'gender' => $user['gender'],
        'role' => $user['role']
    ];
    
    // 添加登录日志
    logMessage('INFO', '用户登录成功', [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '登录成功', [
        'token' => $token,
        'userInfo' => $userInfo
    ]);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '登录接口数据库错误', [
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} 