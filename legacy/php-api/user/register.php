<?php
/**
 * 用户注册API
 * 接收用户名和密码等信息，创建新用户并返回token和用户信息
 * 
 * 请求方法: POST
 * URL: /api/user/register
 * 
 * 请求参数:
 * - username: 用户名
 * - password: 密码
 * - nickname: 昵称(可选)
 * - gender: 性别(可选，0-未知，1-男，2-女)
 * - phone: 手机号(可选)
 * - email: 邮箱(可选)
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
$nickname = isset($requestData['nickname']) ? $requestData['nickname'] : '';
$gender = isset($requestData['gender']) ? intval($requestData['gender']) : 0;
$phone = isset($requestData['phone']) ? $requestData['phone'] : '';
$email = isset($requestData['email']) ? $requestData['email'] : '';

// 昵称为空时使用用户名
if (empty($nickname)) {
    $nickname = $username;
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 检查用户名是否已存在
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->fetchColumn() > 0) {
        jsonResponse(400, '用户名已存在');
    }
    
    // 加密密码
    $hashedPassword = passwordHash($password);
    
    // 插入新用户
    $insertStmt = $db->prepare("
        INSERT INTO users (
            username, password, nickname, gender, phone, email, 
            status, role, last_login, create_time
        ) VALUES (
            :username, :password, :nickname, :gender, :phone, :email, 
            1, 0, NOW(), NOW()
        )
    ");
    
    $insertStmt->bindParam(':username', $username);
    $insertStmt->bindParam(':password', $hashedPassword);
    $insertStmt->bindParam(':nickname', $nickname);
    $insertStmt->bindParam(':gender', $gender);
    $insertStmt->bindParam(':phone', $phone);
    $insertStmt->bindParam(':email', $email);
    
    $insertStmt->execute();
    
    // 获取新用户ID
    $userId = $db->lastInsertId();
    
    // 生成token
    $tokenPayload = [
        'user_id' => $userId,
        'username' => $username,
        'role' => 0 // 默认为普通用户
    ];
    
    $token = generateToken($tokenPayload);
    
    // 准备用户信息
    $userInfo = [
        'id' => $userId,
        'username' => $username,
        'nickname' => $nickname,
        'avatar' => '',
        'gender' => $gender,
        'role' => 0
    ];
    
    // 添加注册日志
    logMessage('INFO', '用户注册成功', [
        'user_id' => $userId,
        'username' => $username,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '注册成功', [
        'token' => $token,
        'userInfo' => $userInfo
    ]);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '注册接口数据库错误', [
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} 