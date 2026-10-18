<?php
/**
 * 建筑/景点API接口
 * 用于处理建筑景点相关请求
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

// 提取路径参数
$path_parts = explode('/', trim($path, '/'));

// 处理不同的请求方法
switch ($method) {
    case 'GET':
        // 检查是否是获取分类列表的请求
        if (strpos($path, '/categories') !== false || isset($_GET['category_request'])) {
            getCategoryList();
        }
        // 检查是否是获取建筑详情的请求
        else if (strpos($path, '/detail') !== false || isset($_GET['id'])) {
            getBuildingDetail();
        }
        // 检查是否是增加浏览量的请求
        else if (strpos($path, '/increase-visit') !== false || isset($_GET['increase_visit'])) {
            increaseVisitCount();
        } else {
            // 获取建筑列表
            getBuildingList();
        }
        break;
    case 'POST':
        // 检查是否是增加浏览量的请求
        if (strpos($path, '/increase-visit') !== false) {
            increaseVisitCount();
        } else {
            // 添加建筑
            addBuilding();
        }
        break;
    case 'PUT':
        // 更新建筑信息
        updateBuilding();
        break;
    case 'DELETE':
        // 删除建筑
        deleteBuilding();
        break;
    default:
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取建筑列表
 */
function getBuildingList() {
    global $conn;
    
    try {
        // 获取分页参数
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $page_size = isset($_GET['page_size']) ? intval($_GET['page_size']) : 10;
        $offset = ($page - 1) * $page_size;
        
        // 获取搜索关键词
        $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
        
        // 获取分类ID
        $category = isset($_GET['category']) ? intval($_GET['category']) : 0;
        
        // 获取标签筛选参数
        $tag = isset($_GET['tag']) ? trim($_GET['tag']) : '';
        
        // 构建查询条件
        $where_conditions = ['status = 1'];
        $params = [];
        $types = '';
        
        if ($keyword) {
            $where_conditions[] = '(name LIKE ? OR description LIKE ?)';
            $params[] = '%' . $keyword . '%';
            $params[] = '%' . $keyword . '%';
            $types .= 'ss';
        }
        
        if ($category > 0) {
            $where_conditions[] = 'category_id = ?';
            $params[] = $category;
            $types .= 'i';
        }
        
        // 添加标签筛选
        if ($tag) {
            // 使用更灵活的标签匹配策略
            // 1. JSON_SEARCH 查找精确匹配
            // 2. LIKE 查找包含该标签的记录
            // 3. 如果没有tags数据，根据name进行模糊匹配作为备选
            $tag_conditions = [
                'JSON_SEARCH(tags, "one", ?) IS NOT NULL',
                'tags LIKE ?',
                '(tags IS NULL AND name LIKE ?)'
            ];
            
            $where_conditions[] = '(' . implode(' OR ', $tag_conditions) . ')';
            $params[] = $tag;
            $params[] = '%"' . $tag . '"%';
            $params[] = '%' . $tag . '%';
            $types .= 'sss';
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // 查询总数
        $count_sql = "SELECT COUNT(*) as total FROM buildings WHERE $where_clause";
        if ($params) {
            $stmt = $conn->prepare($count_sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $count_result = $stmt->get_result();
        } else {
            $count_result = $conn->query($count_sql);
        }
        $total = $count_result->fetch_assoc()['total'];
        
        // 查询建筑列表，添加is_featured和rating字段
        $sql = "SELECT id, name, description, image, images, location, longitude, latitude, 
                       ar_model, category_id, is_featured, rating, tags, features, 
                       opening_hours, ticket_price, suggested_visit_time, best_season,
                       visit_count, create_time, update_time
                FROM buildings 
                WHERE $where_clause 
                ORDER BY is_featured DESC, rating DESC, visit_count DESC, create_time DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $page_size;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // 图片URL前缀
        $image_prefix = 'https://api.zwolno.icu/api';
        
        $buildings = [];
        while ($row = $result->fetch_assoc()) {
            // 处理图片URL
            $image = $row['image'];
            if ($image && !empty($image) && !preg_match('/^https?:\/\//', $image)) {
                $image = $image_prefix . $image;
            }
            
            // 处理图片数组
            $images = $row['images'] ? json_decode($row['images'], true) : [];
            if (!empty($images)) {
                foreach ($images as &$img) {
                    if ($img && !preg_match('/^https?:\/\//', $img)) {
                        $img = $image_prefix . $img;
                    }
                }
            }
            
            $building = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'description' => $row['description'],
                'image' => $image,
                'images' => $images,
                'location' => $row['location'],
                'longitude' => $row['longitude'] ? floatval($row['longitude']) : null,
                'latitude' => $row['latitude'] ? floatval($row['latitude']) : null,
                'arModel' => $row['ar_model'],
                'categoryId' => isset($row['category_id']) ? intval($row['category_id']) : null,
                'isFeatured' => isset($row['is_featured']) ? intval($row['is_featured']) : 0,
                'rating' => isset($row['rating']) ? floatval($row['rating']) : 4.5,
                'visitCount' => intval($row['visit_count']),
                'createTime' => $row['create_time'],
                'updateTime' => $row['update_time']
            ];
            
            $buildings[] = $building;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取建筑列表成功',
            'data' => [
                'buildings' => $buildings,
                'pagination' => [
                    'page' => $page,
                    'pageSize' => $page_size,
                    'total' => intval($total),
                    'totalPages' => ceil($total / $page_size)
                ]
            ]
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取建筑详情
 */
function getBuildingDetail() {
    global $conn;
    
    try {
        $building_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($building_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '建筑ID无效']);
            return;
        }
        
        // 查询建筑详情，添加新字段
        $sql = "SELECT id, name, description, image, images, location, longitude, latitude, 
                       ar_model, category_id, is_featured, rating, tags, features, 
                       opening_hours, ticket_price, suggested_visit_time, best_season,
                       visit_count, create_time, update_time
                FROM buildings 
                WHERE id = ? AND status = 1";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $building_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '建筑不存在']);
            return;
        }
        
        $row = $result->fetch_assoc();
        
        // 图片URL前缀
        $image_prefix = 'https://api.zwolno.icu/api';
        
        // 处理图片URL
        $image = $row['image'];
        if ($image && !empty($image) && !preg_match('/^https?:\/\//', $image)) {
            $image = $image_prefix . $image;
        }
        
        // 处理图片数组
        $images = $row['images'] ? json_decode($row['images'], true) : [];
        if (!empty($images)) {
            foreach ($images as &$img) {
                if ($img && !preg_match('/^https?:\/\//', $img)) {
                    $img = $image_prefix . $img;
                }
            }
        }
        
        // 处理标签数据
        $tags = [];
        if (!empty($row['tags'])) {
            try {
                $tags = json_decode($row['tags'], true);
                if (!is_array($tags)) {
                    $tags = [];
                }
            } catch (Exception $e) {
                $tags = [];
            }
        }
        
        // 如果标签为空，根据分类ID获取分类名称作为默认标签
        if (empty($tags) && !empty($row['category_id'])) {
            // 查询分类名称
            $category_sql = "SELECT name FROM building_categories WHERE id = ? AND status = 1";
            $category_stmt = $conn->prepare($category_sql);
            $category_stmt->bind_param('i', $row['category_id']);
            $category_stmt->execute();
            $category_result = $category_stmt->get_result();
            
            if ($category_result->num_rows > 0) {
                $category = $category_result->fetch_assoc();
                $tags[] = $category['name'];
            }
            
            // 添加默认标签
            $tags[] = '历史建筑';
            $tags[] = '文化遗产';
        }
        
        // 处理建筑特色数据
        $features = [];
        if (!empty($row['features'])) {
            try {
                $features = json_decode($row['features'], true);
                if (!is_array($features)) {
                    $features = [];
                }
            } catch (Exception $e) {
                $features = [];
            }
        }
        
        $building = [
            'id' => intval($row['id']),
            'name' => $row['name'],
            'description' => $row['description'],
            'image' => $image,
            'images' => $images,
            'location' => $row['location'],
            'longitude' => $row['longitude'] ? floatval($row['longitude']) : null,
            'latitude' => $row['latitude'] ? floatval($row['latitude']) : null,
            'arModel' => $row['ar_model'],
            'categoryId' => isset($row['category_id']) ? intval($row['category_id']) : null,
            'isFeatured' => isset($row['is_featured']) ? intval($row['is_featured']) : 0,
            'rating' => isset($row['rating']) ? floatval($row['rating']) : 4.5,
            'tags' => $tags,
            'features' => $features,
            'openingHours' => $row['opening_hours'] ?: '08:00-17:30（周一至周日）',
            'ticketPrice' => $row['ticket_price'] ?: '¥60/人（学生半价）',
            'suggestedVisitTime' => $row['suggested_visit_time'] ?: '2-3小时',
            'bestSeason' => $row['best_season'] ?: '春季、秋季',
            'visitCount' => intval($row['visit_count']),
            'createTime' => $row['create_time'],
            'updateTime' => $row['update_time']
        ];
        
        $response_data = [
            'code' => 200,
            'message' => '获取建筑详情成功',
            'data' => $building
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 添加建筑
 */
function addBuilding() {
    global $conn;
    
    try {
        // 验证管理员身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user || $user['role'] != 1) {
            sendResponse(403, ['code' => 403, 'message' => '权限不足']);
            return;
        }
        
        // 获取POST数据
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['name']) || !isset($input['description'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $name = trim($input['name']);
        $description = trim($input['description']);
        $image = isset($input['image']) ? trim($input['image']) : '';
        $images = isset($input['images']) ? json_encode($input['images']) : null;
        $location = isset($input['location']) ? trim($input['location']) : '';
        $longitude = isset($input['longitude']) ? floatval($input['longitude']) : null;
        $latitude = isset($input['latitude']) ? floatval($input['latitude']) : null;
        $ar_model = isset($input['arModel']) ? trim($input['arModel']) : '';
        
        if (empty($name) || empty($description)) {
            sendResponse(400, ['code' => 400, 'message' => '名称和描述不能为空']);
            return;
        }
        
        // 插入建筑数据
        $sql = "INSERT INTO buildings (name, description, image, images, location, longitude, latitude, ar_model) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssssdds', $name, $description, $image, $images, $location, $longitude, $latitude, $ar_model);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $building_id = $conn->insert_id;
            sendResponse(200, ['code' => 200, 'message' => '添加建筑成功', 'data' => ['id' => $building_id]]);
        } else {
            sendResponse(500, ['code' => 500, 'message' => '添加建筑失败']);
        }
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 更新建筑信息
 */
function updateBuilding() {
    global $conn;
    
    try {
        // 验证管理员身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user || $user['role'] != 1) {
            sendResponse(403, ['code' => 403, 'message' => '权限不足']);
            return;
        }
        
        // 获取PUT数据
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $building_id = intval($input['id']);
        
        // 构建更新字段
        $update_fields = [];
        $params = [];
        $types = '';
        
        if (isset($input['name'])) {
            $update_fields[] = "name = ?";
            $params[] = trim($input['name']);
            $types .= 's';
        }
        
        if (isset($input['description'])) {
            $update_fields[] = "description = ?";
            $params[] = trim($input['description']);
            $types .= 's';
        }
        
        if (isset($input['image'])) {
            $update_fields[] = "image = ?";
            $params[] = trim($input['image']);
            $types .= 's';
        }
        
        if (isset($input['images'])) {
            $update_fields[] = "images = ?";
            $params[] = json_encode($input['images']);
            $types .= 's';
        }
        
        if (isset($input['location'])) {
            $update_fields[] = "location = ?";
            $params[] = trim($input['location']);
            $types .= 's';
        }
        
        if (isset($input['longitude'])) {
            $update_fields[] = "longitude = ?";
            $params[] = floatval($input['longitude']);
            $types .= 'd';
        }
        
        if (isset($input['latitude'])) {
            $update_fields[] = "latitude = ?";
            $params[] = floatval($input['latitude']);
            $types .= 'd';
        }
        
        if (isset($input['arModel'])) {
            $update_fields[] = "ar_model = ?";
            $params[] = trim($input['arModel']);
            $types .= 's';
        }
        
        // 新增字段处理
        if (isset($input['tags'])) {
            $update_fields[] = "tags = ?";
            $params[] = json_encode($input['tags'], JSON_UNESCAPED_UNICODE);
            $types .= 's';
        }
        
        if (isset($input['features'])) {
            $update_fields[] = "features = ?";
            $params[] = json_encode($input['features'], JSON_UNESCAPED_UNICODE);
            $types .= 's';
        }
        
        if (isset($input['openingHours'])) {
            $update_fields[] = "opening_hours = ?";
            $params[] = trim($input['openingHours']);
            $types .= 's';
        }
        
        if (isset($input['ticketPrice'])) {
            $update_fields[] = "ticket_price = ?";
            $params[] = trim($input['ticketPrice']);
            $types .= 's';
        }
        
        if (isset($input['suggestedVisitTime'])) {
            $update_fields[] = "suggested_visit_time = ?";
            $params[] = trim($input['suggestedVisitTime']);
            $types .= 's';
        }
        
        if (isset($input['bestSeason'])) {
            $update_fields[] = "best_season = ?";
            $params[] = trim($input['bestSeason']);
            $types .= 's';
        }
        
        if (empty($update_fields)) {
            sendResponse(400, ['code' => 400, 'message' => '没有要更新的字段']);
            return;
        }
        
        $update_fields[] = "update_time = NOW()";
        $params[] = $building_id;
        $types .= 'i';
        
        $sql = "UPDATE buildings SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '建筑不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '更新成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 删除建筑
 */
function deleteBuilding() {
    global $conn;
    
    try {
        // 验证管理员身份
        $token = getRequestToken();
        if (!$token) {
            sendResponse(401, ['code' => 401, 'message' => '未授权访问']);
            return;
        }
        
        $user = verifyToken($token);
        if (!$user || $user['role'] != 1) {
            sendResponse(403, ['code' => 403, 'message' => '权限不足']);
            return;
        }
        
        // 获取建筑ID
        $building_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($building_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '建筑ID无效']);
            return;
        }
        
        $sql = "UPDATE buildings SET status = 0 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $building_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '建筑不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '删除成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取分类列表
 */
function getCategoryList() {
    global $conn;
    
    try {
        // 查询分类列表
        $sql = "SELECT id, name, description, icon, sort, status 
                FROM building_categories 
                WHERE status = 1 AND id > 0
                ORDER BY sort ASC";
        
        $result = $conn->query($sql);
        
        if (!$result) {
            logMessage('ERROR', '查询分类失败: ' . $conn->error, ['sql' => $sql]);
            sendResponse(500, ['code' => 500, 'message' => '查询分类失败']);
            return;
        }
        
        $categories = [];
        // 添加"全部"选项
        $categories[] = [
            'id' => 0,
            'name' => '全部',
            'icon' => '',
            'sort' => 0
        ];
        
        // 获取数据库中的分类
        while ($row = $result->fetch_assoc()) {
            $category = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'description' => $row['description'],
                'icon' => $row['icon'],
                'sort' => intval($row['sort'])
            ];
            
            $categories[] = $category;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取分类列表成功',
            'data' => $categories
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        logMessage('ERROR', '获取分类列表异常', ['error' => $e->getMessage()]);
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 增加浏览量
 */
function increaseVisitCount() {
    global $conn;
    
    try {
        // 获取建筑ID，支持GET和POST两种方式
        $building_id = 0;
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $building_id = isset($input['id']) ? intval($input['id']) : 0;
        } else {
            $building_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        }
        
        if ($building_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '建筑ID无效']);
            return;
        }
        
        // 先检查建筑是否存在
        $check_sql = "SELECT id FROM buildings WHERE id = ? AND status = 1";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param('i', $building_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '建筑不存在']);
            return;
        }
        
        // 增加浏览量
        $sql = "UPDATE buildings SET visit_count = visit_count + 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $building_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            // 获取更新后的浏览量
            $get_count_sql = "SELECT visit_count FROM buildings WHERE id = ?";
            $get_count_stmt = $conn->prepare($get_count_sql);
            $get_count_stmt->bind_param('i', $building_id);
            $get_count_stmt->execute();
            $count_result = $get_count_stmt->get_result();
            $new_count = $count_result->fetch_assoc()['visit_count'];
            
            sendResponse(200, [
                'code' => 200, 
                'message' => '浏览量增加成功',
                'data' => [
                    'buildingId' => $building_id,
                    'newVisitCount' => intval($new_count)
                ]
            ]);
        } else {
            sendResponse(500, ['code' => 500, 'message' => '浏览量更新失败']);
        }
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

?> 