<?php
/**
 * 论坛管理API
 * 处理论坛帖子相关的CRUD操作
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

// 解析请求URL路径
$requestUri = $_SERVER['REQUEST_URI'];
$pathSegments = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));
// 移除前缀路径段
$prefixSegments = ['api', 'manage', 'forum'];
foreach ($prefixSegments as $segment) {
    if (in_array($segment, $pathSegments)) {
        $index = array_search($segment, $pathSegments);
        if ($index !== false) {
            array_splice($pathSegments, 0, $index + 1);
            break;
        }
    }
}

// 根据请求方法和参数处理不同的操作
switch ($method) {
    case 'GET':
        // 检查是否是请求分类列表
        if (isset($_GET['category_request']) || (isset($pathSegments[0]) && $pathSegments[0] === 'categories')) {
            getForumCategories();
        } 
        // 检查是否是获取单个帖子详情
        else if (isset($_GET['id'])) {
            getPostDetail($_GET['id']);
        } 
        // 默认获取帖子列表
        else {
            getPostList($params);
        }
        break;
        
    case 'POST':
        // 添加新帖子
        addPost($params);
        break;
        
    case 'PUT':
        // 更新帖子信息
        updatePost($params);
        break;
        
    case 'DELETE':
        // 删除帖子
        if (!isset($_GET['id'])) {
            jsonResponse(400, '缺少帖子ID参数');
        }
        deletePost($_GET['id']);
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 获取论坛分类列表
 */
function getForumCategories() {
    global $conn;
    
    try {
        // 查询所有分类
        $sql = "SELECT id, name, sort_order, status FROM forum_categories WHERE status = 1 ORDER BY sort_order ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '获取论坛分类成功', $categories);
    } catch (PDOException $e) {
        jsonResponse(500, '获取论坛分类失败：' . $e->getMessage());
    }
}

/**
 * 获取帖子列表
 * @param array $params 请求参数
 */
function getPostList($params) {
    global $conn;
    
    try {
        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 分类过滤
        $categoryFilter = '';
        $categoryParams = [];
        if (isset($params['category_id']) && $params['category_id'] > 0) {
            $categoryFilter = 'WHERE p.category_id = :category_id AND p.status = 1';
            $categoryParams = [':category_id' => $params['category_id']];
        } else {
            $categoryFilter = 'WHERE p.status = 1';
        }
        
        // 构建查询（添加用户信息）
        $sql = "SELECT p.*, c.name as category_name, u.username as user_name, u.nickname as user_nickname, u.avatar as user_avatar
                FROM forum_posts p 
                LEFT JOIN forum_categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.user_id = u.id
                $categoryFilter 
                ORDER BY p.is_top DESC, p.create_time DESC 
                LIMIT :offset, :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        
        // 绑定其他参数
        foreach ($categoryParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 获取总记录数
        $countSql = "SELECT COUNT(*) FROM forum_posts p $categoryFilter";
        $countStmt = $conn->prepare($countSql);
        
        // 绑定参数
        foreach ($categoryParams as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 计算总页数
        $totalPages = ceil($total / $pageSize);
        
        jsonResponse(200, '获取帖子列表成功', [
            'posts' => $posts,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取帖子列表失败：' . $e->getMessage());
    }
}

/**
 * 获取帖子详情
 * @param int $id 帖子ID
 */
function getPostDetail($id) {
    global $conn;
    
    try {
        // 查询帖子详情
        $sql = "SELECT p.*, c.name as category_name
                FROM forum_posts p 
                LEFT JOIN forum_categories c ON p.category_id = c.id 
                WHERE p.id = :id AND p.status = 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$post) {
            jsonResponse(404, '帖子不存在');
        }
        
        // 更新查看次数
        $updateSql = "UPDATE forum_posts SET view_count = view_count + 1 WHERE id = :id";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $updateStmt->execute();
        
        jsonResponse(200, '获取帖子详情成功', $post);
    } catch (PDOException $e) {
        jsonResponse(500, '获取帖子详情失败：' . $e->getMessage());
    }
}

/**
 * 添加新帖子
 * @param array $params 帖子数据
 */
function addPost($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['title']) || empty($params['content']) || empty($params['categoryId']) || empty($params['userId'])) {
        jsonResponse(400, '缺少必填字段：title, content, categoryId, userId');
    }
    
    try {
        // 处理图片数据
        $images = isset($params['images']) ? json_encode($params['images']) : null;
        $coverImage = isset($params['images']) && count($params['images']) > 0 ? $params['images'][0] : null;
        
        // 插入帖子数据
        $sql = "INSERT INTO forum_posts (
                    title, content, category_id, user_id, user_name, user_avatar,
                    cover_image, images, view_count, like_count, reply_count,
                    is_top, is_essence, status, create_time
                ) VALUES (
                    :title, :content, :category_id, :user_id, :user_name, :user_avatar,
                    :cover_image, :images, 0, 0, 0, 
                    0, 0, 1, NOW()
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':title', $params['title']);
        $stmt->bindParam(':content', $params['content']);
        $stmt->bindParam(':category_id', $params['categoryId']);
        $stmt->bindParam(':user_id', $params['userId']);
        $stmt->bindParam(':user_name', $params['userName']);
        $stmt->bindParam(':user_avatar', $params['userAvatar']);
        $stmt->bindParam(':cover_image', $coverImage);
        $stmt->bindParam(':images', $images);
        
        $stmt->execute();
        $postId = $conn->lastInsertId();
        
        jsonResponse(200, '添加帖子成功', ['id' => $postId]);
    } catch (PDOException $e) {
        jsonResponse(500, '添加帖子失败：' . $e->getMessage());
    }
}

/**
 * 更新帖子信息
 * @param array $params 帖子数据
 */
function updatePost($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['id'])) {
        jsonResponse(400, '缺少帖子ID');
    }
    
    try {
        // 检查帖子是否存在
        $checkSql = "SELECT id, user_id FROM forum_posts WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $params['id'], PDO::PARAM_INT);
        $checkStmt->execute();
        
        $post = $checkStmt->fetch(PDO::FETCH_ASSOC);
        if (!$post) {
            jsonResponse(404, '帖子不存在');
        }
        
        // 验证用户权限
        if (isset($params['userId']) && $post['user_id'] != $params['userId']) {
            jsonResponse(403, '无权更新此帖子');
        }
        
        // 处理图片数据
        if (isset($params['images'])) {
            $images = json_encode($params['images']);
            $coverImage = count($params['images']) > 0 ? $params['images'][0] : null;
        } else {
            $images = null;
            $coverImage = null;
        }
        
        // 构建更新语句
        $updateFields = [];
        $bindParams = [':id' => $params['id']];
        
        // 定义可更新字段
        $allowedFields = [
            'title' => 'title', 
            'content' => 'content', 
            'categoryId' => 'category_id',
            'status' => 'status'
        ];
        
        // 添加字段
        foreach ($allowedFields as $paramField => $dbField) {
            if (isset($params[$paramField])) {
                $updateFields[] = "$dbField = :$dbField";
                $bindParams[":$dbField"] = $params[$paramField];
            }
        }
        
        // 添加图片相关字段
        if (isset($params['images'])) {
            $updateFields[] = "images = :images";
            $updateFields[] = "cover_image = :cover_image";
            $bindParams[':images'] = $images;
            $bindParams[':cover_image'] = $coverImage;
        }
        
        // 如果没有要更新的字段，返回成功
        if (empty($updateFields)) {
            jsonResponse(200, '没有字段需要更新');
        }
        
        // 更新帖子数据
        $sql = "UPDATE forum_posts SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        foreach ($bindParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        jsonResponse(200, '更新帖子成功', ['id' => $params['id']]);
    } catch (PDOException $e) {
        jsonResponse(500, '更新帖子失败：' . $e->getMessage());
    }
}

/**
 * 删除帖子
 * @param int $id 帖子ID
 */
function deletePost($id) {
    global $conn;
    
    try {
        // 获取请求中的用户ID
        $userId = null;
        $requestBody = file_get_contents('php://input');
        if (!empty($requestBody)) {
            $requestData = json_decode($requestBody, true);
            if (isset($requestData['userId'])) {
                $userId = $requestData['userId'];
            }
        }
        
        // 如果请求体中没有userId，尝试从查询参数获取
        if ($userId === null && isset($_GET['userId'])) {
            $userId = $_GET['userId'];
        }

        // 检查帖子是否存在
        $checkSql = "SELECT id, user_id FROM forum_posts WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        
        $post = $checkStmt->fetch(PDO::FETCH_ASSOC);
        if (!$post) {
            jsonResponse(404, '帖子不存在');
        }
        
        // 权限检查：验证是否有权限删除该帖子（作者本人或管理员）
        if ($userId && $userId != $post['user_id'] && $userId != 1) { // 假设ID=1是管理员
            jsonResponse(403, '您没有权限删除此帖子');
        }
        
        // 逻辑删除帖子（将状态设为0）
        $sql = "UPDATE forum_posts SET status = 0 WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        // 删除相关的评论（逻辑删除）
        $replyUpdateSql = "UPDATE forum_replies SET status = 0 WHERE post_id = :post_id";
        $replyUpdateStmt = $conn->prepare($replyUpdateSql);
        $replyUpdateStmt->bindParam(':post_id', $id, PDO::PARAM_INT);
        $replyUpdateStmt->execute();
        
        jsonResponse(200, '删除帖子成功');
    } catch (PDOException $e) {
        jsonResponse(500, '删除帖子失败：' . $e->getMessage());
    }
} 