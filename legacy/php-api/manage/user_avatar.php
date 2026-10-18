<?php
/**
 * 用户头像上传API (管理路径)
 * 处理用户头像上传请求
 * 
 * 请求方法: POST
 * URL: /api/manage/users/{id}/avatar
 * 
 * 请求参数:
 * - file: 上传的图片文件
 * 
 * 响应:
 * - code: 状态码
 * - message: 消息
 * - data: 头像URL
 */

// 检查请求方法
if (!checkRequestMethod('POST')) {
    jsonResponse(405, '方法不允许');
}

// 获取请求路径中的用户ID
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
// 强化路径解析，同时支持多种格式
preg_match('/\/(?:api\/)?manage\/users\/(\d+)\/avatar/', $requestUri, $matches);
$userId = isset($matches[1]) ? $matches[1] : null;

// 记录路径调试信息
logMessage('DEBUG', '路径解析头像上传', [
    'requestUri' => $requestUri,
    'matches' => $matches,
    'userId' => $userId
]);

// 确保用户已登录
$currentUserId = getCurrentUserId();
if (!$currentUserId) {
    jsonResponse(401, '未授权，请先登录');
}

// 如果未提供userId或与当前用户不符，返回错误
// 普通用户只能更新自己的头像
if (!$userId || $userId != $currentUserId) {
    logMessage('WARNING', '尝试更新其他用户头像', [
        'currentUserId' => $currentUserId,
        'targetUserId' => $userId,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
    jsonResponse(403, '没有权限更新此用户头像');
}

// 检查是否有文件上传
if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0) {
    $error = isset($_FILES['file']) ? $_FILES['file']['error'] : 'No file uploaded';
    logMessage('ERROR', '头像上传失败', [
        'userId' => $userId,
        'error' => $error
    ]);
    jsonResponse(400, '文件上传失败，请重试');
}

// 检查文件类型
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$fileType = $_FILES['file']['type'];

if (!in_array($fileType, $allowedTypes)) {
    jsonResponse(400, '只允许上传JPG、PNG、GIF或WEBP格式的图片');
}

// 检查文件大小
$maxSize = 5 * 1024 * 1024; // 5MB
if ($_FILES['file']['size'] > $maxSize) {
    jsonResponse(400, '文件大小不能超过5MB');
}

// 准备保存路径
$uploadDir = '/www/wwwroot/api.zwolno.icu/api/uploads/avatar/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        logMessage('ERROR', '无法创建上传目录', [
            'userId' => $userId,
            'dir' => $uploadDir
        ]);
        jsonResponse(500, '服务器配置错误');
    }
}

// 生成文件名和保存路径
$extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
$newFileName = 'avatar_' . $userId . '_' . uniqid() . '.' . $extension;
$filePath = $uploadDir . $newFileName;

try {
    // 移动上传的临时文件到目标位置
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
        logMessage('ERROR', '移动上传的文件失败', [
            'userId' => $userId,
            'from' => $_FILES['file']['tmp_name'],
            'to' => $filePath
        ]);
        jsonResponse(500, '文件保存失败');
    }
    
    // 生成可访问的URL路径（相对路径）
    $avatarUrl = '/uploads/avatar/' . $newFileName;
    
    // 生成完整URL（包含域名）
    $host = $_SERVER['HTTP_HOST'] ?? 'api.zwolno.icu';
    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $fullAvatarUrl = $scheme . '://' . $host . '/api' . $avatarUrl;
    
    // 记录完整URL信息，便于调试
    logMessage('DEBUG', '头像URL生成(管理路径)', [
        'relativeUrl' => $avatarUrl,
        'fullUrl' => $fullAvatarUrl
    ]);
    
    // 更新用户头像
    $db = getDbConnection();
    $stmt = $db->prepare("UPDATE users SET avatar = :avatar, update_time = NOW() WHERE id = :userId");
    $stmt->bindValue(':avatar', $fullAvatarUrl); // 使用完整URL
    $stmt->bindValue(':userId', $userId);
    $stmt->execute();
    
    // 记录日志
    logMessage('INFO', '用户头像上传成功(管理路径)', [
        'userId' => $userId,
        'avatarUrl' => $fullAvatarUrl
    ]);
    
    // 返回成功响应
    jsonResponse(200, '头像上传成功', $fullAvatarUrl);
    
} catch (Exception $e) {
    logMessage('ERROR', '头像上传处理失败', [
        'userId' => $userId,
        'error' => $e->getMessage()
    ]);
    
    jsonResponse(500, '服务器处理错误');
} 