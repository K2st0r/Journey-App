<?php
/**
 * 用户主页API
 * 处理用户详情和用户帖子相关的操作
 */

// 引入配置和数据库连接
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$pdo = getDbConnection();

// 获取请求方法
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

// 路由处理
switch ($method) {
    case 'GET':
        if (isset($params['action'])) {
            $action = $params['action'];
            switch ($action) {
                case 'getUserProfile':
                    $userId = isset($params['userId']) ? (int)$params['userId'] : 0;
                    if ($userId <= 0) {
                        jsonResponse(400, '用户ID参数无效');
                    }
                    getUserProfile($userId);
                    break;
                    
                case 'getUserPosts':
                    $userId = isset($params['userId']) ? (int)$params['userId'] : 0;
                    $page = isset($params['page']) ? max(1, (int)$params['page']) : 1;
                    $pageSize = isset($params['pageSize']) ? min(50, max(1, (int)$params['pageSize'])) : 20;
                    
                    if ($userId <= 0) {
                        jsonResponse(400, '用户ID参数无效');
                    }
                    getUserPosts($userId, $page, $pageSize);
                    break;
                    
                default:
                    jsonResponse(400, '不支持的操作');
                    break;
            }
        } else {
            jsonResponse(400, '缺少action参数');
        }
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
        break;
}

// 获取用户详细信息
function getUserProfile($userId) {
    global $pdo;
    
    try {
        // 修正字段名：last_login 而不是 last_login_time
        $sql = "SELECT 
                    u.id,
                    u.username,
                    u.nickname,
                    u.email,
                    u.avatar,
                    u.create_time,
                    u.last_login,
                    u.status,
                    (SELECT COUNT(*) FROM forum_posts fp WHERE fp.user_id = u.id AND fp.status = 1) as post_count,
                    (SELECT COUNT(*) FROM forum_likes fl WHERE fl.user_id = u.id) as like_count,
                    (SELECT COUNT(*) FROM favorites fav WHERE fav.user_id = u.id AND fav.type = 2) as favorite_count
                FROM users u
                WHERE u.id = :user_id AND u.status = 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $userProfile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userProfile) {
            jsonResponse(404, '用户不存在或已被停用');
            return;
        }
        
        // 处理头像路径
        if ($userProfile['avatar'] && substr($userProfile['avatar'], 0, 4) !== 'http') {
            $userProfile['avatar'] = '/uploads/avatars/' . $userProfile['avatar'];
        }
        
        // 处理用户名显示：优先显示nickname，如果为空则使用username
        if (empty($userProfile['nickname'])) {
            $userProfile['display_name'] = $userProfile['username'];
        } else {
            $userProfile['display_name'] = $userProfile['nickname'];
        }
        
        // 格式化时间
        $userProfile['create_time'] = $userProfile['create_time'] ? date('Y-m-d H:i:s', strtotime($userProfile['create_time'])) : null;
        $userProfile['last_login'] = $userProfile['last_login'] ? date('Y-m-d H:i:s', strtotime($userProfile['last_login'])) : null;
        
        // 转换数值类型
        $userProfile['post_count'] = (int)$userProfile['post_count'];
        $userProfile['like_count'] = (int)$userProfile['like_count'];
        $userProfile['favorite_count'] = (int)$userProfile['favorite_count'];
        
        jsonResponse(200, '获取用户信息成功', $userProfile);
        
    } catch (PDOException $e) {
        $errorMessage = "获取用户信息失败: " . $e->getMessage();
        error_log($errorMessage);
        error_log("SQL查询: " . $sql);
        error_log("用户ID: " . $userId);
        jsonResponse(500, '获取用户信息失败: ' . $e->getMessage());
    }
}

// 获取用户的帖子列表
function getUserPosts($userId, $page = 1, $pageSize = 20) {
    global $pdo;
    
    try {
        // 计算偏移量
        $offset = ($page - 1) * $pageSize;
        
        // 获取帖子列表
        $sql = "SELECT 
                    fp.id,
                    fp.title,
                    fp.content,
                    fp.images,
                    fp.category_id,
                    fp.view_count,
                    fp.like_count,
                    fp.reply_count,
                    fp.is_top,
                    fp.is_essence,
                    fp.create_time,
                    fp.update_time,
                    fc.name as category_name,
                    u.id as user_id,
                    u.username,
                    u.nickname,
                    u.avatar as user_avatar
                FROM forum_posts fp
                LEFT JOIN forum_categories fc ON fp.category_id = fc.id
                LEFT JOIN users u ON fp.user_id = u.id
                WHERE fp.user_id = :user_id AND fp.status = 1
                ORDER BY fp.is_top DESC, fp.create_time DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 获取总数
        $countSql = "SELECT COUNT(*) FROM forum_posts WHERE user_id = :user_id AND status = 1";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 处理帖子数据
        foreach ($posts as &$post) {
            // 处理图片字段
            if ($post['images']) {
                try {
                    $images = json_decode($post['images'], true);
                    if (is_array($images)) {
                        $post['images'] = array_map(function($img) {
                            if ($img && substr($img, 0, 4) !== 'http') {
                                return '/uploads/forum/' . $img;
                            }
                            return $img;
                        }, $images);
                    } else {
                        $post['images'] = [];
                    }
                } catch (Exception $e) {
                    $post['images'] = [];
                }
            } else {
                $post['images'] = [];
            }
            
            // 处理用户头像
            if ($post['user_avatar'] && substr($post['user_avatar'], 0, 4) !== 'http') {
                $post['user_avatar'] = '/uploads/avatars/' . $post['user_avatar'];
            }
            
            // 格式化时间
            $post['create_time'] = $post['create_time'] ? date('Y-m-d H:i:s', strtotime($post['create_time'])) : null;
            $post['update_time'] = $post['update_time'] ? date('Y-m-d H:i:s', strtotime($post['update_time'])) : null;
            
            // 转换数值类型
            $post['view_count'] = (int)$post['view_count'];
            $post['like_count'] = (int)$post['like_count'];
            $post['reply_count'] = (int)$post['reply_count'];
            $post['is_top'] = (int)$post['is_top'];
            $post['is_essence'] = (int)$post['is_essence'];
            
            // 处理内容摘要（截取前100个字符）
            if (strlen($post['content']) > 100) {
                $post['content_summary'] = mb_substr($post['content'], 0, 100, 'UTF-8') . '...';
            } else {
                $post['content_summary'] = $post['content'];
            }
        }
        
        // 计算分页信息
        $totalPages = ceil($total / $pageSize);
        $hasMore = $page < $totalPages;
        
        jsonResponse(200, '获取用户帖子成功', [
            'list' => $posts,
            'pagination' => [
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
                'total' => (int)$total,
                'total_pages' => $totalPages,
                'has_more' => $hasMore
            ]
        ]);
        
    } catch (PDOException $e) {
        error_log("获取用户帖子失败: " . $e->getMessage());
        jsonResponse(500, '获取用户帖子失败');
    }
}