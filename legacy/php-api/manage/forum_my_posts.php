<?php
/**
 * 用户帖子API - 获取用户发表的帖子列表
 */

// 引入数据库配置
require_once __DIR__ . '/../config/database.php';

// 引入工具函数
require_once __DIR__ . '/../utils/auth.php';

// 获取数据库连接
$pdo = getDbConnection();

// 获取请求方法
$method = $_SERVER['REQUEST_METHOD'];

// 获取请求参数
$requestBody = file_get_contents('php://input');
$data = json_decode($requestBody, true) ?: [];

// 合并GET和POST参数
$params = array_merge($_GET, $_POST, $data);

// 记录请求信息到日志
logMessage('INFO', '用户帖子API接收到请求', [
    'method' => $method,
    'params' => $params
]);

// 路由处理
if ($method == 'GET') {
    // 获取用户帖子列表
    handleGetMyPosts($params);
} else {
    // 不支持的方法
    jsonResponse(405, '不支持的请求方法');
}

/**
 * 处理获取用户帖子列表请求
 */
function handleGetMyPosts($params) {
    global $pdo;
    
    try {
        // 验证参数
        if (empty($params['user_id'])) {
            jsonResponse(400, '缺少必要参数: user_id');
            return;
        }
        
        // 获取参数
        $userId = $params['user_id'];
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        
        // 确保页码和分页大小是有效的
        $page = max(1, $page);
        $pageSize = max(1, min(50, $pageSize));
        $offset = ($page - 1) * $pageSize;
        
        // 构建查询条件
        $whereClause = "WHERE p.user_id = :userId AND p.status = 1";
        
        // 查询总数
        $countSql = "SELECT COUNT(*) as total FROM forum_posts p {$whereClause}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $countStmt->execute();
        $totalRow = $countStmt->fetch(PDO::FETCH_ASSOC);
        $total = $totalRow['total'] ?? 0;
        
        // 如果总数为0，提前返回
        if ($total <= 0) {
            jsonResponse(200, '获取成功', [
                'posts' => [],
                'total' => 0,
                'page' => $page,
                'page_size' => $pageSize
            ]);
            return;
        }
        
        // 查询帖子详情
        $sql = "SELECT 
                p.*,
                c.name as category_name,
                (SELECT COUNT(*) FROM forum_replies r WHERE r.post_id = p.id AND r.status = 1) as reply_count
            FROM forum_posts p
            LEFT JOIN forum_categories c ON p.category_id = c.id
            {$whereClause}
            ORDER BY p.create_time DESC
            LIMIT :offset, :limit";
            
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->execute();
        
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 返回成功响应
        jsonResponse(200, '获取成功', [
            'posts' => $posts,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize
        ]);
        
    } catch (PDOException $e) {
        logMessage('ERROR', '获取用户帖子列表失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '服务器内部错误');
    } catch (Exception $e) {
        logMessage('ERROR', '获取用户帖子列表时发生异常', ['error' => $e->getMessage()]);
        jsonResponse(500, '服务器内部错误');
    }
}

// 删除重复声明的jsonResponse函数
// 该函数已在config/config.php中定义 