<?php
/**
 * 论坛回复(评论)管理API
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
logMessage('INFO', '论坛回复管理API接收到请求', [
    'method' => $method,
    'params' => $params,
    'data' => $data
]);

// 根据请求方法分发处理
switch ($method) {
    case 'GET':
        // 获取回复列表或回复详情
        handleGetReplies($params);
        break;
    case 'POST':
        // 创建回复
        handleCreateReply($params);
        break;
    case 'PUT':
        // 更新回复（预留，一般不允许编辑评论）
        jsonResponse(501, '评论更新功能暂不支持');
        break;
    case 'DELETE':
        // 删除回复
        handleDeleteReply($params);
        break;
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 处理获取回复列表的请求
 */
function handleGetReplies($params) {
    try {
        global $pdo;
        
        // 必须提供帖子ID
        if (!isset($params['post_id'])) {
            jsonResponse(400, '缺少必要参数: post_id');
            return;
        }
        
        $postId = intval($params['post_id']);
        
        // 分页参数
        $page = isset($params['page']) ? max(1, intval($params['page'])) : 1;
        $pageSize = isset($params['pageSize']) ? min(50, max(1, intval($params['pageSize']))) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 排序方式，默认按创建时间倒序
        $orderBy = isset($params['order_by']) ? $params['order_by'] : 'create_time';
        $orderDir = isset($params['order_dir']) && strtoupper($params['order_dir']) === 'ASC' ? 'ASC' : 'DESC';
        
        // 查询总数
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM forum_replies WHERE post_id = ? AND status = 1");
        $countStmt->execute([$postId]);
        $total = $countStmt->fetchColumn();
        
        // 查询数据
        $sql = "SELECT * FROM forum_replies WHERE post_id = ? AND status = 1 ORDER BY $orderBy $orderDir LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(1, $postId, PDO::PARAM_INT);
        $stmt->bindParam(2, $pageSize, PDO::PARAM_INT);
        $stmt->bindParam(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $replies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 计算分页信息
        $totalPages = ceil($total / $pageSize);
        
        // 返回响应
        jsonResponse(200, '获取回复列表成功', [
            'list' => $replies,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalPages' => $totalPages
            ]
        ]);
        
    } catch (Exception $e) {
        logMessage('ERROR', '获取回复列表失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '服务器内部错误: ' . $e->getMessage());
    }
}

/**
 * 处理创建回复的请求
 */
function handleCreateReply($params) {
    try {
        global $pdo;
        
        // 添加详细日志，记录所有接收到的参数
        logMessage('DEBUG', '创建评论接收到的参数', [
            'all_params' => $params,
            'post_id' => isset($params['post_id']) ? $params['post_id'] : 'missing',
            'postId' => isset($params['postId']) ? $params['postId'] : 'missing',
            'content' => isset($params['content']) ? $params['content'] : 'missing',
            'parent_id' => isset($params['parent_id']) ? $params['parent_id'] : 'missing',
            'parentId' => isset($params['parentId']) ? $params['parentId'] : 'missing',
            'user_id' => isset($params['user_id']) ? $params['user_id'] : 'missing',
            'userId' => isset($params['userId']) ? $params['userId'] : 'missing',
            'raw_request' => file_get_contents('php://input')
        ]);
        
        // 必须登录 - 修改为使用getCurrentUserId而不是checkAuthentication
        $userId = getCurrentUserId();
        if (!$userId) {
            jsonResponse(401, '您未登录或登录已过期');
            return;
        }
        
        // 检查必要参数 - 支持驼峰命名和下划线命名
        $postId = isset($params['post_id']) ? $params['post_id'] : (isset($params['postId']) ? $params['postId'] : null);
        $content = isset($params['content']) ? trim($params['content']) : '';
        $parentId = isset($params['parent_id']) ? $params['parent_id'] : (isset($params['parentId']) ? $params['parentId'] : 0);
        $userName = isset($params['user_name']) ? $params['user_name'] : (isset($params['userName']) ? $params['userName'] : '');
        $userAvatar = isset($params['user_avatar']) ? $params['user_avatar'] : (isset($params['userAvatar']) ? $params['userAvatar'] : '');
        
        // 记录转换后的参数
        logMessage('DEBUG', '处理后的参数值', [
            'postId' => $postId,
            'content' => $content,
            'parentId' => $parentId,
            'userId' => $userId,
            'userName' => $userName
        ]);
        
        // 检查必要参数
        if (empty($postId)) {
            jsonResponse(400, '缺少必要参数: post_id/postId');
            return;
        }
        
        if (empty($content)) {
            jsonResponse(400, '评论内容不能为空');
            return;
        }
        
        // 检查帖子是否存在
        $postStmt = $pdo->prepare("SELECT * FROM forum_posts WHERE id = ? AND status = 1");
        $postStmt->execute([$postId]);
        $post = $postStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$post) {
            jsonResponse(404, '帖子不存在或已删除');
            return;
        }
        
        // 如果没有提供用户名或头像，获取用户信息
        if (empty($userName) || empty($userAvatar)) {
            $userStmt = $pdo->prepare("SELECT username, nickname, avatar FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $userName = !empty($user['nickname']) ? $user['nickname'] : $user['username'];
                $userAvatar = $user['avatar'];
            }
        }
        
        // 插入评论
        $stmt = $pdo->prepare("
            INSERT INTO forum_replies 
            (post_id, content, parent_id, user_id, user_name, user_avatar, status, create_time)
            VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        
        $stmt->execute([
            $postId,
            $content,
            $parentId,
            $userId,
            $userName,
            $userAvatar
        ]);
        
        $replyId = $pdo->lastInsertId();
        
        // 更新帖子回复数
        $updateStmt = $pdo->prepare("UPDATE forum_posts SET reply_count = reply_count + 1 WHERE id = ?");
        $updateStmt->execute([$postId]);
        
        // 获取新创建的回复详情
        $newReplyStmt = $pdo->prepare("SELECT * FROM forum_replies WHERE id = ?");
        $newReplyStmt->execute([$replyId]);
        $newReply = $newReplyStmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '发表评论成功', $newReply);
        
    } catch (Exception $e) {
        logMessage('ERROR', '创建评论失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '服务器内部错误: ' . $e->getMessage());
    }
}

/**
 * 处理删除回复的请求
 */
function handleDeleteReply($params) {
    try {
        global $pdo;
        
        // 必须登录 - 修改为使用getCurrentUserId
        $userId = getCurrentUserId();
        if (!$userId) {
            jsonResponse(401, '您未登录或登录已过期');
            return;
        }
        
        // 检查必要参数
        if (!isset($params['id'])) {
            jsonResponse(400, '缺少必要参数: id');
            return;
        }
        
        $replyId = intval($params['id']);
        
        // 先查询回复信息
        $replyStmt = $pdo->prepare("SELECT * FROM forum_replies WHERE id = ?");
        $replyStmt->execute([$replyId]);
        $reply = $replyStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$reply) {
            jsonResponse(404, '评论不存在');
            return;
        }
        
        // 只有评论作者或管理员才能删除
        if ($reply['user_id'] != $userId && $userId != 1) { // 假设ID=1是管理员
            jsonResponse(403, '您没有权限删除该评论');
            return;
        }
        
        // 软删除评论
        $stmt = $pdo->prepare("UPDATE forum_replies SET status = 0 WHERE id = ?");
        $stmt->execute([$replyId]);
        
        // 更新帖子回复数
        $postId = $reply['post_id'];
        $updateStmt = $pdo->prepare("UPDATE forum_posts SET reply_count = reply_count - 1 WHERE id = ? AND reply_count > 0");
        $updateStmt->execute([$postId]);
        
        jsonResponse(200, '删除评论成功');
        
    } catch (Exception $e) {
        logMessage('ERROR', '删除评论失败', ['error' => $e->getMessage()]);
        jsonResponse(500, '服务器内部错误: ' . $e->getMessage());
    }
}