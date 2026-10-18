<?php
/**
 * 文化活动管理API
 * 处理文化活动相关的CRUD操作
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

// 检查是否是请求活动类型列表
$isTypeRequest = false;
foreach ($pathSegments as $segment) {
    if ($segment === 'types') {
        $isTypeRequest = true;
        break;
    }
}

// 移除前缀路径段（用于其他API请求）
$cleanPathSegments = $pathSegments;
$prefixSegments = ['api', 'manage', 'activities'];
foreach ($prefixSegments as $segment) {
    if (in_array($segment, $cleanPathSegments)) {
        $index = array_search($segment, $cleanPathSegments);
        if ($index !== false) {
            array_splice($cleanPathSegments, 0, $index + 1);
            break;
        }
    }
}

// 根据请求方法和参数处理不同的操作
switch ($method) {
    case 'GET':
        // 检查是否是请求活动类型列表
        if (isset($_GET['type_request']) || $isTypeRequest) {
            getActivityTypes();
        } 
        // 检查是否是获取单个活动详情
        else if (isset($_GET['id'])) {
            getActivityDetail($_GET['id']);
        } 
        // 默认获取活动列表
        else {
            getActivityList($params);
        }
        break;
        
    case 'POST':
        // 添加新活动
        addActivity($params);
        break;
        
    case 'PUT':
        // 更新活动信息
        updateActivity($params);
        break;
        
    case 'DELETE':
        // 删除活动
        if (!isset($_GET['id'])) {
            jsonResponse(400, '缺少活动ID参数');
        }
        deleteActivity($_GET['id']);
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 获取活动类型列表
 */
function getActivityTypes() {
    // 定义文化活动类型
    $types = [
        ['id' => 0, 'name' => '全部'],
        ['id' => 1, 'name' => '展览'],
        ['id' => 2, 'name' => '非遗体验'],
        ['id' => 3, 'name' => '传统表演'],
        ['id' => 4, 'name' => '讲座'],
        ['id' => 5, 'name' => '手工坊']
    ];
    
    jsonResponse(200, '获取活动类型成功', $types);
}

/**
 * 获取活动列表
 * @param array $params 请求参数
 */
function getActivityList($params) {
    global $conn;
    
    try {
        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 筛选条件
        $where = [];
        $bindParams = [];
        
        // 类型筛选
        if (isset($params['type_id']) && $params['type_id'] > 0) {
            $where[] = 'type_id = :type_id';
            $bindParams[':type_id'] = $params['type_id'];
        }
        
        // 城市筛选
        if (isset($params['city']) && !empty($params['city'])) {
            $where[] = 'city LIKE :city';
            $bindParams[':city'] = '%' . $params['city'] . '%';
        }
        
        // 关键词搜索
        if (isset($params['keyword']) && !empty($params['keyword'])) {
            $keyword = '%' . $params['keyword'] . '%';
            $where[] = '(name LIKE :keyword OR description LIKE :keyword_desc OR cultural_background LIKE :keyword_bg)';
            $bindParams[':keyword'] = $keyword;
            $bindParams[':keyword_desc'] = $keyword;
            $bindParams[':keyword_bg'] = $keyword;
        }
        
        // 排除特定ID
        if (isset($params['exclude_id']) && $params['exclude_id'] > 0) {
            $where[] = 'id != :exclude_id';
            $bindParams[':exclude_id'] = $params['exclude_id'];
        }
        
        // 状态筛选 (默认只显示正常状态的活动)
        if (!isset($params['show_all']) || !$params['show_all']) {
            $where[] = 'status = 1';
        }
        
        // 构建WHERE子句
        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }
        
        // 构建查询
        $sql = "SELECT * FROM cultural_activities 
                $whereClause 
                ORDER BY date_start ASC 
                LIMIT :offset, :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        
        // 绑定其他参数
        foreach ($bindParams as $key => $value) {
            if (strpos($key, 'city') !== false || strpos($key, 'keyword') !== false) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 图片URL前缀
        $image_prefix = 'https://api.zwolno.icu/api';
        
        // 处理每个活动的数据
        foreach ($activities as &$activity) {
            // 添加字段映射，匹配前端期望的字段名
            $activity['title'] = $activity['name'] ?? '活动名称';  // 前端期望 title，提供默认值
            $activity['image'] = $activity['cover_image'];  // 前端期望 image
            $activity['startTime'] = $activity['date_start'];  // 前端期望 startTime
            
            // 确保关键字段不为空
            if (empty($activity['description'])) {
                $activity['description'] = '精彩活动，敬请期待...';
            }
            
            // 处理封面图片URL
            if (isset($activity['cover_image']) && $activity['cover_image'] && !empty($activity['cover_image'])) {
                if (!preg_match('/^https?:\/\//', $activity['cover_image'])) {
                    $activity['cover_image'] = $image_prefix . $activity['cover_image'];
                }
                // 同时更新映射字段
                $activity['image'] = $activity['cover_image'];
            } else {
                // 如果没有封面图片，设置默认图片
                $activity['image'] = '/static/activities/default.jpg';
            }
            
            // 处理JSON数据
            if (isset($activity['images']) && !empty($activity['images'])) {
                // 解析JSON为数组
                $images = json_decode($activity['images'], true);
                
                // 处理图片数组中的每个URL
                if (is_array($images)) {
                    foreach ($images as &$img) {
                        if ($img && !preg_match('/^https?:\/\//', $img)) {
                            $img = $image_prefix . $img;
                        }
                    }
                    $activity['images'] = $images;
                } else {
                    $activity['images'] = [];
                }
            } else {
                $activity['images'] = [];
            }
            
            if (isset($activity['tags']) && !empty($activity['tags'])) {
                $activity['tags'] = json_decode($activity['tags'], true);
            } else {
                $activity['tags'] = [];
            }
            
            if (isset($activity['highlights']) && !empty($activity['highlights'])) {
                $activity['highlights'] = json_decode($activity['highlights'], true);
            } else {
                $activity['highlights'] = [];
            }
            
            if (isset($activity['notices']) && !empty($activity['notices'])) {
                $activity['notices'] = json_decode($activity['notices'], true);
            } else {
                $activity['notices'] = [];
            }
            
            // 计算距离（示例，真实应用应该基于用户位置计算）
            $activity['distance'] = isset($params['lat']) && isset($params['lng']) ?
                calculateDistance(
                    $params['lat'],
                    $params['lng'],
                    $activity['latitude'],
                    $activity['longitude']
                ) : 
                rand(1, 100) / 10; // 随机距离，仅用于示例
        }
        
        // 获取总记录数
        $countSql = "SELECT COUNT(*) FROM cultural_activities $whereClause";
        $countStmt = $conn->prepare($countSql);
        
        // 绑定参数
        foreach ($bindParams as $key => $value) {
            if (strpos($key, 'city') !== false || strpos($key, 'keyword') !== false) {
                $countStmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $countStmt->bindValue($key, $value);
            }
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 计算总页数
        $totalPages = ceil($total / $pageSize);
        
        jsonResponse(200, '获取文化活动列表成功', [
            'list' => $activities,
            'total' => $total,  // 添加到根级别，匹配前端期望
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取文化活动列表失败：' . $e->getMessage());
    }
}

/**
 * 获取活动详情
 * @param int $id 活动ID
 */
function getActivityDetail($id) {
    global $conn;
    
    try {
        // 查询活动详情
        $sql = "SELECT * FROM cultural_activities WHERE id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$activity) {
            jsonResponse(404, '活动不存在');
        }
        
        // 图片URL前缀
        $image_prefix = 'https://api.zwolno.icu/api';
        
        // 处理封面图片URL
        if (isset($activity['cover_image']) && $activity['cover_image'] && !empty($activity['cover_image'])) {
            if (!preg_match('/^https?:\/\//', $activity['cover_image'])) {
                $activity['cover_image'] = $image_prefix . $activity['cover_image'];
            }
        }
        
        // 处理JSON数据
        if (isset($activity['images']) && !empty($activity['images'])) {
            // 解析JSON为数组
            $images = json_decode($activity['images'], true);
            
            // 处理图片数组中的每个URL
            if (is_array($images)) {
                foreach ($images as &$img) {
                    if ($img && !preg_match('/^https?:\/\//', $img)) {
                        $img = $image_prefix . $img;
                    }
                }
                $activity['images'] = $images;
            } else {
                $activity['images'] = [];
            }
        } else {
            $activity['images'] = [];
        }
        
        if (isset($activity['tags']) && !empty($activity['tags'])) {
            $activity['tags'] = json_decode($activity['tags'], true);
        } else {
            $activity['tags'] = [];
        }
        
        if (isset($activity['highlights']) && !empty($activity['highlights'])) {
            $activity['highlights'] = json_decode($activity['highlights'], true);
        } else {
            $activity['highlights'] = [];
        }
        
        if (isset($activity['notices']) && !empty($activity['notices'])) {
            $activity['notices'] = json_decode($activity['notices'], true);
        } else {
            $activity['notices'] = [];
        }
        
        // 查询相关推荐活动
        $recommendSql = "SELECT id, name, date_string, cover_image as image 
                         FROM cultural_activities 
                         WHERE id != :id AND type_id = :type_id AND status = 1 
                         LIMIT 3";
        
        $recommendStmt = $conn->prepare($recommendSql);
        $recommendStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $recommendStmt->bindParam(':type_id', $activity['type_id'], PDO::PARAM_INT);
        $recommendStmt->execute();
        
        $relatedActivities = $recommendStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 处理相关活动的图片URL
        foreach ($relatedActivities as &$item) {
            if (isset($item['image']) && $item['image'] && !preg_match('/^https?:\/\//', $item['image'])) {
                $item['image'] = $image_prefix . $item['image'];
            }
        }
        
        // 返回数据
        $result = [
            'activity' => $activity,
            'relatedActivities' => $relatedActivities
        ];
        
        // 添加格式化的活动日期信息，便于前端处理日期验证
        if (isset($activity['date_start']) && isset($activity['date_end'])) {
            $result['activity']['dateStart'] = date('Y-m-d', strtotime($activity['date_start']));
            $result['activity']['dateEnd'] = date('Y-m-d', strtotime($activity['date_end']));
        }
        
        jsonResponse(200, '获取活动详情成功', $result);
    } catch (PDOException $e) {
        jsonResponse(500, '获取活动详情失败：' . $e->getMessage());
    }
}

/**
 * 添加新活动
 * @param array $params 活动数据
 */
function addActivity($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['name']) || empty($params['address'])) {
        jsonResponse(400, '缺少必填字段：name, address');
    }
    
    try {
        // 处理JSON字段
        $images = isset($params['images']) ? json_encode($params['images']) : null;
        $tags = isset($params['tags']) ? json_encode($params['tags']) : null;
        $highlights = isset($params['highlights']) ? json_encode($params['highlights']) : null;
        $notices = isset($params['notices']) ? json_encode($params['notices']) : null;
        
        // 插入活动数据
        $sql = "INSERT INTO cultural_activities (
                    name, address, date_start, date_end, date_string,
                    latitude, longitude, price, cover_image, images,
                    tags, description, highlights, notices, cultural_background,
                    type_id, city, status, created_at, updated_at
                ) VALUES (
                    :name, :address, :date_start, :date_end, :date_string,
                    :latitude, :longitude, :price, :cover_image, :images,
                    :tags, :description, :highlights, :notices, :cultural_background,
                    :type_id, :city, :status, NOW(), NOW()
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':name', $params['name']);
        $stmt->bindParam(':address', $params['address']);
        $stmt->bindParam(':date_start', $params['date_start']);
        $stmt->bindParam(':date_end', $params['date_end']);
        $stmt->bindParam(':date_string', $params['date_string']);
        $stmt->bindParam(':latitude', $params['latitude']);
        $stmt->bindParam(':longitude', $params['longitude']);
        $stmt->bindParam(':price', $params['price']);
        $stmt->bindParam(':cover_image', $params['cover_image']);
        $stmt->bindParam(':images', $images);
        $stmt->bindParam(':tags', $tags);
        $stmt->bindParam(':description', $params['description']);
        $stmt->bindParam(':highlights', $highlights);
        $stmt->bindParam(':notices', $notices);
        $stmt->bindParam(':cultural_background', $params['cultural_background']);
        $stmt->bindParam(':type_id', $params['type_id']);
        $stmt->bindParam(':city', $params['city']);
        $stmt->bindParam(':status', $params['status'] ?? 1);
        
        $stmt->execute();
        $activityId = $conn->lastInsertId();
        
        jsonResponse(201, '添加活动成功', ['id' => $activityId]);
    } catch (PDOException $e) {
        jsonResponse(500, '添加活动失败：' . $e->getMessage());
    }
}

/**
 * 更新活动信息
 * @param array $params 活动数据
 */
function updateActivity($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['id'])) {
        jsonResponse(400, '缺少活动ID');
    }
    
    try {
        // 检查活动是否存在
        $checkSql = "SELECT id FROM cultural_activities WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $params['id'], PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '活动不存在');
        }
        
        // 构建更新语句
        $updateFields = [];
        $bindParams = [':id' => $params['id']];
        
        // 定义可更新字段
        $allowedFields = [
            'name', 'address', 'date_start', 'date_end', 'date_string',
            'latitude', 'longitude', 'price', 'cover_image',
            'description', 'cultural_background',
            'type_id', 'city', 'status'
        ];
        
        // 添加字段
        foreach ($allowedFields as $field) {
            if (isset($params[$field])) {
                $updateFields[] = "$field = :$field";
                $bindParams[":$field"] = $params[$field];
            }
        }
        
        // 处理JSON字段
        if (isset($params['images'])) {
            $updateFields[] = "images = :images";
            $bindParams[':images'] = json_encode($params['images']);
        }
        
        if (isset($params['tags'])) {
            $updateFields[] = "tags = :tags";
            $bindParams[':tags'] = json_encode($params['tags']);
        }
        
        if (isset($params['highlights'])) {
            $updateFields[] = "highlights = :highlights";
            $bindParams[':highlights'] = json_encode($params['highlights']);
        }
        
        if (isset($params['notices'])) {
            $updateFields[] = "notices = :notices";
            $bindParams[':notices'] = json_encode($params['notices']);
        }
        
        // 更新时间
        $updateFields[] = "updated_at = NOW()";
        
        // 如果没有要更新的字段，返回成功
        if (empty($updateFields)) {
            jsonResponse(200, '没有字段需要更新');
        }
        
        // 更新活动数据
        $sql = "UPDATE cultural_activities SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        foreach ($bindParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        jsonResponse(200, '更新活动成功', ['id' => $params['id']]);
    } catch (PDOException $e) {
        jsonResponse(500, '更新活动失败：' . $e->getMessage());
    }
}

/**
 * 删除活动
 * @param int $id 活动ID
 */
function deleteActivity($id) {
    global $conn;
    
    try {
        // 检查活动是否存在
        $checkSql = "SELECT id FROM cultural_activities WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '活动不存在');
        }
        
        // 删除活动
        $sql = "DELETE FROM cultural_activities WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        jsonResponse(200, '删除活动成功');
    } catch (PDOException $e) {
        jsonResponse(500, '删除活动失败：' . $e->getMessage());
    }
}

/**
 * 计算两个坐标点之间的距离（单位：公里）
 * @param float $lat1 坐标1纬度
 * @param float $lon1 坐标1经度
 * @param float $lat2 坐标2纬度
 * @param float $lon2 坐标2经度
 * @return float 距离（公里）
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // 地球半径，单位km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earthRadius * $c;
    
    // 保留一位小数
    return round($distance, 1);
} 