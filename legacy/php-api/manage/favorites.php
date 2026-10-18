<?php
/**
 * 收藏API接口
 * 用于处理收藏相关请求
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    sendError(500, '数据库连接失败: ' . mysqli_connect_error());
    exit;
}

// 获取请求方法
$method = $_SERVER['REQUEST_METHOD'];

// 获取请求URI
$request_uri = $_SERVER['REQUEST_URI'];
$uri_parts = explode('?', $request_uri);
$path = $uri_parts[0];

// 处理不同的请求方法
switch ($method) {
    case 'GET':
        // 检查是否是检查收藏状态的请求
        if (strpos($path, '/check') !== false) {
            checkFavoriteStatus();
        } 
        // 检查是否是获取收藏数量的请求
        else if (strpos($path, '/count') !== false) {
            getFavoritesCount();
        }
        else {
            // 获取收藏列表
            getFavoritesList();
        }
        break;
    case 'POST':
        // 添加收藏
        addFavorite();
        break;
    case 'DELETE':
        // 删除收藏
        deleteFavorite();
        break;
    default:
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取收藏列表
 */
function getFavoritesList() {
    global $conn;
    
    try {
        // 验证用户身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user_id = $user['user_id'];
        
        // 获取请求参数
        $type = isset($_GET['type']) ? intval($_GET['type']) : 3; // 默认为商品类型(3)
        
        // 查询收藏列表
        $sql = "SELECT f.id, f.type, f.target_id, f.create_time
                FROM favorites f
                WHERE f.user_id = ? AND f.type = ?
                ORDER BY f.create_time DESC";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $user_id, $type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        
        while ($row = $result->fetch_assoc()) {
            $item = [
                'id' => $row['id'],
                'type' => intval($row['type']),
                'targetId' => intval($row['target_id']),
                'createTime' => $row['create_time']
            ];
            
            // 如果是商品类型，获取商品详情
            if ($type == 3) {
                $product_sql = "SELECT id, name, price, image 
                                FROM product 
                                WHERE id = ? AND status = 1";
                $product_stmt = $conn->prepare($product_sql);
                $product_stmt->bind_param('i', $row['target_id']);
                $product_stmt->execute();
                $product_result = $product_stmt->get_result();
                
                if ($product_row = $product_result->fetch_assoc()) {
                    $item['product'] = [
                        'id' => $product_row['id'],
                        'name' => $product_row['name'],
                        'price' => floatval($product_row['price']),
                        'image' => $product_row['image']
                    ];
                }
            }
            // 如果是帖子类型，获取帖子详情
            else if ($type == 2) {
                $post_sql = "SELECT p.id, p.title, p.content, p.category_id, p.user_id, p.user_name, 
                                 p.view_count, p.like_count, p.reply_count, p.create_time,
                                 c.name as category_name
                             FROM forum_posts p
                             LEFT JOIN forum_categories c ON p.category_id = c.id
                             WHERE p.id = ? AND p.status = 1";
                $post_stmt = $conn->prepare($post_sql);
                $post_stmt->bind_param('i', $row['target_id']);
                $post_stmt->execute();
                $post_result = $post_stmt->get_result();
                
                if ($post_row = $post_result->fetch_assoc()) {
                    $item['post'] = [
                        'id' => $post_row['id'],
                        'title' => $post_row['title'],
                        'content' => $post_row['content'],
                        'categoryId' => $post_row['category_id'],
                        'categoryName' => $post_row['category_name'],
                        'userId' => $post_row['user_id'],
                        'userName' => $post_row['user_name'],
                        'viewCount' => intval($post_row['view_count']),
                        'likeCount' => intval($post_row['like_count']),
                        'replyCount' => intval($post_row['reply_count']),
                        'createTime' => $post_row['create_time']
                    ];
                }
            }
            // 如果是景点类型，获取景点详情
            else if ($type == 4) {
                $building_sql = "SELECT id, name, description, image, location
                                FROM buildings 
                                WHERE id = ? AND status = 1";
                $building_stmt = $conn->prepare($building_sql);
                $building_stmt->bind_param('i', $row['target_id']);
                $building_stmt->execute();
                $building_result = $building_stmt->get_result();
                
                if ($building_row = $building_result->fetch_assoc()) {
                    $item['building'] = [
                        'id' => $building_row['id'],
                        'name' => $building_row['name'],
                        'description' => $building_row['description'],
                        'image' => $building_row['image'],
                        'location' => $building_row['location']
                    ];
                }
            }
            // 如果是文物类型，获取文物详情
            else if ($type == 5) {
                $heritage_sql = "SELECT id, name, description, image, period, category_id, location
                                FROM heritage 
                                WHERE id = ?";
                $heritage_stmt = $conn->prepare($heritage_sql);
                $heritage_stmt->bind_param('i', $row['target_id']);
                $heritage_stmt->execute();
                $heritage_result = $heritage_stmt->get_result();
                
                if ($heritage_row = $heritage_result->fetch_assoc()) {
                    $item['heritage'] = [
                        'id' => $heritage_row['id'],
                        'name' => $heritage_row['name'],
                        'description' => $heritage_row['description'],
                        'image' => $heritage_row['image'],
                        'period' => $heritage_row['period'],
                        'category_id' => $heritage_row['category_id'],
                        'location' => $heritage_row['location']
                    ];
                }
            }
            // 如果是文化活动类型，获取活动详情
            else if ($type == 6) {
                $activity_sql = "SELECT id, name, address, date_string, price, cover_image, latitude, longitude, type_id, city
                                FROM cultural_activities 
                                WHERE id = ? AND status = 1";
                $activity_stmt = $conn->prepare($activity_sql);
                $activity_stmt->bind_param('i', $row['target_id']);
                $activity_stmt->execute();
                $activity_result = $activity_stmt->get_result();
                
                if ($activity_row = $activity_result->fetch_assoc()) {
                    $item['activity'] = [
                        'id' => $activity_row['id'],
                        'name' => $activity_row['name'],
                        'address' => $activity_row['address'],
                        'date_string' => $activity_row['date_string'],
                        'price' => floatval($activity_row['price']),
                        'cover_image' => $activity_row['cover_image'],
                        'latitude' => $activity_row['latitude'],
                        'longitude' => $activity_row['longitude'],
                        'type_id' => intval($activity_row['type_id']),
                        'city' => $activity_row['city']
                    ];
                }
            }
            // 如果是AR体验类型，获取AR体验详情
            else if ($type == 7) {
                $ar_sql = "SELECT id, title, description, image, url, tag, category, difficulty, duration, 
                                  view_count, experience_count, rating, is_featured, status
                           FROM ar_experiences 
                           WHERE id = ? AND status = 1";
                $ar_stmt = $conn->prepare($ar_sql);
                $ar_stmt->bind_param('i', $row['target_id']);
                $ar_stmt->execute();
                $ar_result = $ar_stmt->get_result();
                
                if ($ar_row = $ar_result->fetch_assoc()) {
                    $item['ar_experience'] = [
                        'id' => $ar_row['id'],
                        'title' => $ar_row['title'],
                        'description' => $ar_row['description'],
                        'image' => $ar_row['image'],
                        'url' => $ar_row['url'],
                        'tag' => $ar_row['tag'],
                        'category' => $ar_row['category'],
                        'difficulty' => intval($ar_row['difficulty']),
                        'duration' => intval($ar_row['duration']),
                        'view_count' => intval($ar_row['view_count']),
                        'experience_count' => intval($ar_row['experience_count']),
                        'rating' => floatval($ar_row['rating']),
                        'is_featured' => intval($ar_row['is_featured']),
                        'status' => intval($ar_row['status'])
                    ];
                }
            }
            
            $items[] = $item;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取收藏列表成功',
            'data' => $items
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 检查收藏状态
 */
function checkFavoriteStatus() {
    global $conn;
    
    try {
        // 验证用户身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user_id = $user['user_id'];
        
        // 获取请求参数
        $type = isset($_GET['type']) ? intval($_GET['type']) : 3; // 默认为商品类型(3)
        $target_id = isset($_GET['targetId']) ? intval($_GET['targetId']) : 0;
        
        if ($target_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '目标ID不能为空']);
            return;
        }
        
        // 查询是否已收藏
        $sql = "SELECT COUNT(*) as count FROM favorites 
                WHERE user_id = ? AND type = ? AND target_id = ?";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $user_id, $type, $target_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $is_favorite = false;
        if ($row = $result->fetch_assoc()) {
            $is_favorite = $row['count'] > 0;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取收藏状态成功',
            'data' => $is_favorite
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 添加收藏
 */
function addFavorite() {
    global $conn;
    
    try {
        // 验证用户身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user_id = $user['user_id'];
        
        // 获取POST数据
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['targetId']) || !isset($input['type'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $target_id = intval($input['targetId']);
        $type = intval($input['type']);
        
        // 记录请求参数到日志，便于调试
        error_log("添加收藏请求参数: user_id=$user_id, type=$type, target_id=$target_id");
        
        // 检查目标是否存在
        if ($type == 3) { // 商品类型
            $check_sql = "SELECT id FROM product WHERE id = ? AND status = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: 商品不存在 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => '商品不存在']);
                return;
            }
        } else if ($type == 2) { // 帖子类型
            $check_sql = "SELECT id FROM forum_posts WHERE id = ? AND status = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: 帖子不存在或已删除 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => '帖子不存在或已删除']);
                return;
            }
        } else if ($type == 4) { // 景点类型
            $check_sql = "SELECT id FROM buildings WHERE id = ? AND status = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: 景点不存在 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => '景点不存在']);
                return;
            }
        } else if ($type == 5) { // 文物类型
            $check_sql = "SELECT id FROM heritage WHERE id = ?";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: 文物不存在 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => '文物不存在']);
                return;
            }
        } else if ($type == 6) { // 文化活动类型
            $check_sql = "SELECT id FROM cultural_activities WHERE id = ? AND status = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: 文化活动不存在 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => '文化活动不存在']);
                return;
            }
        } else if ($type == 7) { // AR体验类型
            $check_sql = "SELECT id FROM ar_experiences WHERE id = ? AND status = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                error_log("添加收藏失败: AR体验不存在 target_id=$target_id");
                sendResponse(404, ['code' => 404, 'message' => 'AR体验不存在']);
                return;
            }
        }
        
        // 检查是否已收藏
        $check_sql = "SELECT id FROM favorites WHERE user_id = ? AND type = ? AND target_id = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param('iii', $user_id, $type, $target_id);
        $stmt->execute();
        $check_result = $stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            error_log("添加收藏失败: 已经收藏过了 user_id=$user_id, type=$type, target_id=$target_id");
            sendResponse(200, ['code' => 200, 'message' => '已经收藏过了']);
            return;
        }
        
        // 添加收藏
        $insert_sql = "INSERT INTO favorites (user_id, type, target_id) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param('iii', $user_id, $type, $target_id);
        $stmt->execute();
        
        // 更新收藏计数
        if ($type == 5) {
            $update_sql = "UPDATE heritage SET favorite_count = favorite_count + 1 WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
        }
        
        error_log("添加收藏成功: user_id=$user_id, type=$type, target_id=$target_id");
        sendResponse(200, ['code' => 200, 'message' => '收藏成功']);
        
    } catch (Exception $e) {
        error_log("添加收藏异常: " . $e->getMessage());
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 删除收藏
 */
function deleteFavorite() {
    global $conn;
    
    try {
        // 验证用户身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user_id = $user['user_id'];
        
        // 获取请求参数
        $type = isset($_GET['type']) ? intval($_GET['type']) : 3; // 默认为商品类型(3)
        $target_id = isset($_GET['targetId']) ? intval($_GET['targetId']) : 0;
        
        // 检查targetId是否提供
        if (!isset($_GET['targetId'])) {
            sendResponse(400, ['code' => 400, 'message' => '目标ID不能为空']);
            return;
        }
        
        // 记录请求参数到日志，便于调试
        error_log("删除收藏请求参数: user_id=$user_id, type=$type, target_id=$target_id");
        
        // 删除收藏
        $sql = "DELETE FROM favorites WHERE user_id = ? AND type = ? AND target_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $user_id, $type, $target_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            error_log("删除收藏失败: 未找到匹配记录 user_id=$user_id, type=$type, target_id=$target_id");
            sendResponse(404, ['code' => 404, 'message' => '收藏不存在']);
            return;
        }
        
        // 更新收藏计数
        if ($type == 5) {
            $update_sql = "UPDATE heritage SET favorite_count = GREATEST(0, favorite_count - 1) WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param('i', $target_id);
            $stmt->execute();
            error_log("更新文物收藏计数: target_id=$target_id");
        }
        
        error_log("删除收藏成功: user_id=$user_id, type=$type, target_id=$target_id");
        sendResponse(200, ['code' => 200, 'message' => '取消收藏成功']);
        
    } catch (Exception $e) {
        error_log("删除收藏异常: " . $e->getMessage());
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取收藏数量
 */
function getFavoritesCount() {
    global $conn;
    
    try {
        // 验证用户身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user_id = $user['user_id'];
        
        // 获取请求参数
        $type = isset($_GET['type']) ? intval($_GET['type']) : 0; // 默认获取所有类型
        
        // 构建查询
        $sql = "SELECT COUNT(*) as count FROM favorites WHERE user_id = ?";
        $params = [$user_id];
        $types = "i";
        
        // 如果指定了类型，添加类型过滤
        if ($type > 0) {
            $sql .= " AND type = ?";
            $params[] = $type;
            $types .= "i";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        if ($row = $result->fetch_assoc()) {
            $count = intval($row['count']);
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取收藏数量成功',
            'data' => $count
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        error_log("获取收藏数量异常: " . $e->getMessage());
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

?> 