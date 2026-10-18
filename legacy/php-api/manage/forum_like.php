<?php
/**
 * 论坛点赞管理API
 * 处理论坛帖子的点赞/取消点赞/检查点赞状态
 */

// 引入配置和数据库连接
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$conn = getDbConnection();

// 解析请求方法
$method = $_SERVER['REQUEST_METHOD'];

// 获取请求参数
$params = [];
if ($method === 'GET') {
    $params = $_GET;
} else {
    $requestBody = file_get_contents('php://input');
    if (!empty($requestBody)) {
        $params = json_decode($requestBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            jsonResponse(400, '无效的JSON数据');
        }
    }
}

// 记录调试信息
logMessage('DEBUG', '论坛点赞API接收到请求', [
    'method' => $method,
    'uri' => $_SERVER['REQUEST_URI'],
    'params' => $params,
    'get' => $_GET,
    'post' => $_POST
]);

// 解析请求URL路径
$requestUri = $_SERVER['REQUEST_URI'];
$pathSegments = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));

// 确定操作类型
$action = '';
// 检查路径中是否包含特定操作标识
foreach ($pathSegments as $segment) {
    if ($segment === 'check') {
        $action = 'check';
        break;
    } else if ($segment === 'unlike') {
        $action = 'unlike';
        break;
    }
}

// 如果路径中没有特定操作标识，但有GET参数，也进行处理
if (empty($action) && isset($_GET['action'])) {
    $action = $_GET['action'];
}

// 根据请求方法和操作执行对应功能
if ($method === 'GET' && $action === 'check') {
    // 检查点赞状态
    checkLikeStatus($params);
} else if ($method === 'POST' && $action === 'unlike') {
    // 取消点赞
    removeLike($params);
} else if ($method === 'POST') {
    // 默认为点赞操作
    addLike($params);
} else {
    logMessage('ERROR', '请求的API不存在', [
        'method' => $method,
        'action' => $action,
        'uri' => $requestUri
    ]);
    jsonResponse(404, '请求的API不存在');
}

/**
 * 添加点赞
 * @param array $params 请求参数
 */
function addLike($params) {
    global $conn;
    
    // 记录接收到的参数
    logMessage('DEBUG', '添加点赞请求参数', $params);
    
    // 验证必填字段
    if (empty($params['postId']) || empty($params['userId']) || empty($params['targetType'])) {
        jsonResponse(400, '缺少必填字段：postId, userId, targetType');
    }
    
    // 参数值
    $targetId = $params['postId'];
    $userId = $params['userId'];
    $targetType = $params['targetType']; // 1为帖子，2为回复
    
    try {
        // 检查是否已点赞
        $checkSql = "SELECT id FROM forum_likes WHERE target_id = :target_id AND target_type = :target_type AND user_id = :user_id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':target_id', $targetId, PDO::PARAM_INT);
        $checkStmt->bindParam(':target_type', $targetType, PDO::PARAM_INT);
        $checkStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $checkStmt->execute();
        
        // 如果已点赞，直接返回成功
        if ($checkStmt->fetch()) {
            jsonResponse(200, '已点赞');
        }
        
        // 开始事务
        $conn->beginTransaction();
        
        // 添加点赞记录
        $sql = "INSERT INTO forum_likes (target_id, target_type, user_id, create_time) 
                VALUES (:target_id, :target_type, :user_id, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':target_id', $targetId, PDO::PARAM_INT);
        $stmt->bindParam(':target_type', $targetType, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        // 更新帖子点赞数
        if ($targetType == 1) {
            $updateSql = "UPDATE forum_posts SET like_count = like_count + 1 WHERE id = :id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindParam(':id', $targetId, PDO::PARAM_INT);
            $updateStmt->execute();
        } 
        // 更新回复点赞数
        else if ($targetType == 2) {
            $updateSql = "UPDATE forum_replies SET like_count = like_count + 1 WHERE id = :id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindParam(':id', $targetId, PDO::PARAM_INT);
            $updateStmt->execute();
        }
        
        // 提交事务
        $conn->commit();
        
        jsonResponse(200, '点赞成功');
    } catch (PDOException $e) {
        // 回滚事务
        $conn->rollBack();
        logMessage('ERROR', '点赞失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '点赞失败：' . $e->getMessage());
    }
}

/**
 * 取消点赞
 * @param array $params 请求参数
 */
function removeLike($params) {
    global $conn;
    
    // 记录接收到的参数
    logMessage('DEBUG', '取消点赞请求参数', $params);
    
    // 验证必填字段
    if (empty($params['postId']) || empty($params['userId']) || empty($params['targetType'])) {
        jsonResponse(400, '缺少必填字段：postId, userId, targetType');
    }
    
    // 参数值
    $targetId = $params['postId'];
    $userId = $params['userId'];
    $targetType = $params['targetType']; // 1为帖子，2为回复
    
    try {
        // 检查是否已点赞
        $checkSql = "SELECT id FROM forum_likes WHERE target_id = :target_id AND target_type = :target_type AND user_id = :user_id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':target_id', $targetId, PDO::PARAM_INT);
        $checkStmt->bindParam(':target_type', $targetType, PDO::PARAM_INT);
        $checkStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $checkStmt->execute();
        
        // 如果未点赞，直接返回成功
        if (!$checkStmt->fetch()) {
            jsonResponse(200, '未点赞');
        }
        
        // 开始事务
        $conn->beginTransaction();
        
        // 删除点赞记录
        $sql = "DELETE FROM forum_likes WHERE target_id = :target_id AND target_type = :target_type AND user_id = :user_id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':target_id', $targetId, PDO::PARAM_INT);
        $stmt->bindParam(':target_type', $targetType, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        // 更新帖子点赞数
        if ($targetType == 1) {
            $updateSql = "UPDATE forum_posts SET like_count = GREATEST(0, like_count - 1) WHERE id = :id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindParam(':id', $targetId, PDO::PARAM_INT);
            $updateStmt->execute();
        } 
        // 更新回复点赞数
        else if ($targetType == 2) {
            $updateSql = "UPDATE forum_replies SET like_count = GREATEST(0, like_count - 1) WHERE id = :id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindParam(':id', $targetId, PDO::PARAM_INT);
            $updateStmt->execute();
        }
        
        // 提交事务
        $conn->commit();
        
        jsonResponse(200, '取消点赞成功');
    } catch (PDOException $e) {
        // 回滚事务
        $conn->rollBack();
        logMessage('ERROR', '取消点赞失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '取消点赞失败：' . $e->getMessage());
    }
}

/**
 * 检查点赞状态
 * @param array $params 请求参数
 */
function checkLikeStatus($params) {
    global $conn;
    
    // 记录接收到的参数
    logMessage('DEBUG', '检查点赞状态请求参数', $params);
    
    // 验证必填字段
    if (empty($params['postId']) || empty($params['userId']) || empty($params['targetType'])) {
        jsonResponse(400, '缺少必填字段：postId, userId, targetType');
    }
    
    // 参数值
    $targetId = $params['postId'];
    $userId = $params['userId'];
    $targetType = $params['targetType']; // 1为帖子，2为回复
    
    try {
        // 查询点赞状态
        $sql = "SELECT id FROM forum_likes WHERE target_id = :target_id AND target_type = :target_type AND user_id = :user_id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':target_id', $targetId, PDO::PARAM_INT);
        $stmt->bindParam(':target_type', $targetType, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $liked = $stmt->fetch() ? true : false;
        
        jsonResponse(200, '获取点赞状态成功', ['liked' => $liked]);
    } catch (PDOException $e) {
        logMessage('ERROR', '获取点赞状态失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '获取点赞状态失败：' . $e->getMessage());
    }
} 