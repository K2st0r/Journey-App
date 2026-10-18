<?php
/**
 * 用户信息API
 * 获取用户信息
 * 
 * 请求方法: GET
 * URL: /api/user/info
 * 
 * 请求参数:
 * - userId: 用户ID（可选，如果没有则获取当前登录用户）
 * 
 * 响应:
 * - code: 状态码
 * - message: 消息
 * - data: 用户信息
 */

// 检查请求方法
if (!checkRequestMethod('GET')) {
    jsonResponse(405, '方法不允许');
}

// 获取请求参数
$userId = isset($_GET['userId']) ? $_GET['userId'] : null;

// 如果未提供userId，则尝试获取当前登录用户ID
if (empty($userId)) {
    $userId = getCurrentUserId();
    if (!$userId) {
        jsonResponse(401, '未授权，请先登录');
    }
}

try {
    // 获取数据库连接
    $db = getDbConnection();
    
    // 查询用户信息
    $stmt = $db->prepare("
        SELECT 
            id, username, nickname, avatar, gender, phone, email,
            status, role, region, DATE_FORMAT(last_login, '%Y-%m-%d %H:%i:%s') as last_login,
            DATE_FORMAT(create_time, '%Y-%m-%d %H:%i:%s') as create_time
        FROM users
        WHERE id = :userId
    ");
    $stmt->bindParam(':userId', $userId);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        jsonResponse(404, '用户不存在');
    }
    
    // 不返回敏感信息
    unset($user['password']);
    
    // 格式化性别
    if (isset($user['gender'])) {
        switch ($user['gender']) {
            case 0:
                $user['genderText'] = '未知';
                break;
            case 1:
                $user['genderText'] = '男';
                break;
            case 2:
                $user['genderText'] = '女';
                break;
            default:
                $user['genderText'] = '未知';
        }
    }
    
    // 记录日志
    logMessage('INFO', '获取用户信息成功', [
        'userId' => $userId,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    // 返回成功响应
    jsonResponse(200, '获取用户信息成功', $user);
    
} catch (PDOException $e) {
    // 记录错误日志
    logMessage('ERROR', '获取用户信息失败', [
        'userId' => $userId,
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器内部错误');
} 