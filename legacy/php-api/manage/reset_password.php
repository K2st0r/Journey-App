<?php
/**
 * 重置密码管理接口
 */

// 引入配置和数据库连接
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$pdo = getDbConnection();

// 获取请求方法
$method = $_SERVER['REQUEST_METHOD'];

// 获取请求参数
$params = [];
if ($method === 'POST') {
    $requestBody = file_get_contents('php://input');
    if (!empty($requestBody)) {
        $params = json_decode($requestBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            jsonResponse(400, '无效的JSON数据');
        }
    }
}

// 获取action参数（来自POST body或GET查询参数）
$action = isset($params['action']) ? $params['action'] : ($_GET['action'] ?? '');

// 路由处理
try {
    switch ($method) {
        case 'POST':
            if ($action === 'verify_username') {
                verifyUsername($params);
            } elseif ($action === 'reset_password') {
                resetPassword($params);
            } else {
                jsonResponse(400, '无效的操作');
            }
            break;
        default:
            jsonResponse(405, '不支持的请求方法');
            break;
    }
} catch (Exception $e) {
    logMessage('ERROR', "重置密码API错误: " . $e->getMessage());
    jsonResponse(500, '服务器内部错误');
}

/**
 * 验证用户名是否存在
 */
function verifyUsername($params) {
    global $pdo;
    
    if (!isset($params['username'])) {
        jsonResponse(400, '用户名不能为空');
        return;
    }
    
    $username = trim($params['username']);
    
    if (empty($username)) {
        jsonResponse(400, '用户名不能为空');
        return;
    }
    
    try {
        // 查询用户是否存在
        $stmt = $pdo->prepare("SELECT id, username, nickname FROM users WHERE username = ? AND status = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            jsonResponse(404, '用户名不存在');
            return;
        }
        
        // 返回用户基本信息（不包含敏感信息）
        jsonResponse(200, '用户名验证成功', [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'nickname' => $user['nickname'] ?: $user['username']
        ]);
        
    } catch (PDOException $e) {
        logMessage('ERROR', "验证用户名失败: " . $e->getMessage());
        jsonResponse(500, '验证失败，请稍后重试');
    }
}

/**
 * 重置密码
 */
function resetPassword($params) {
    global $pdo;
    
    if (!isset($params['username']) || !isset($params['new_password'])) {
        jsonResponse(400, '用户名和新密码不能为空');
        return;
    }
    
    $username = trim($params['username']);
    $new_password = trim($params['new_password']);
    
    if (empty($username)) {
        jsonResponse(400, '用户名不能为空');
        return;
    }
    
    if (empty($new_password)) {
        jsonResponse(400, '新密码不能为空');
        return;
    }
    
    if (strlen($new_password) < 6) {
        jsonResponse(400, '密码长度不能少于6位');
        return;
    }
    
    try {
        // 再次验证用户是否存在，同时获取当前密码
        $stmt = $pdo->prepare("SELECT id, password FROM users WHERE username = ? AND status = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            jsonResponse(404, '用户名不存在');
            return;
        }
        
        // 检查新密码是否和当前密码相同
        if (password_verify($new_password, $user['password'])) {
            jsonResponse(400, '新密码不能与当前密码相同，请设置不同的密码');
            return;
        }
        
        // 加密新密码
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // 更新密码
        $stmt = $pdo->prepare("UPDATE users SET password = ?, update_time = NOW() WHERE id = ?");
        $result = $stmt->execute([$hashed_password, $user['id']]);
        
        if ($result) {
            logMessage('INFO', "用户 {$username} 重置密码成功");
            jsonResponse(200, '密码重置成功');
        } else {
            logMessage('ERROR', "用户 {$username} 重置密码失败");
            jsonResponse(500, '密码重置失败，请稍后重试');
        }
        
    } catch (PDOException $e) {
        logMessage('ERROR', "重置密码失败: " . $e->getMessage());
        jsonResponse(500, '重置失败，请稍后重试');
    }
}
?>