<?php
/**
 * 退出登录API
 * 清除用户登录状态
 * 
 * 请求方法: POST
 * URL: /api/user/logout
 * 
 * 响应:
 * - code: 状态码
 * - message: 消息
 */

// 检查请求方法
if (!checkRequestMethod('POST')) {
    jsonResponse(405, '方法不允许');
}

// 获取当前登录用户信息
$userId = getCurrentUserId();
$token = getRequestToken();

if ($userId) {
    // 记录登出日志
    logMessage('INFO', '用户退出登录', [
        'user_id' => $userId,
        'ip' => $_SERVER['REMOTE_ADDR']
    ]);
}

// 注意：由于JWT是无状态的，服务器端无法直接废止已颁发的token
// 在实际生产环境中，可以考虑以下方式处理登出：
// 1. 客户端清除存储的token
// 2. 维护一个token黑名单或废止列表
// 3. 使用较短的token有效期并结合刷新token机制

// 此处我们不做额外处理，只记录日志并返回成功

// 返回响应
jsonResponse(200, '退出成功');
 