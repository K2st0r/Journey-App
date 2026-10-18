<?php
/**
 * 建筑子景点API接口
 * 用于处理建筑子景点相关请求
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
        // 检查是否是获取子景点详情的请求
        if (strpos($path, '/detail') !== false || isset($_GET['detail'])) {
            getSubSpotDetail();
        } else {
            // 获取子景点列表
            getSubSpotsList();
        }
        break;
    case 'POST':
        // 添加子景点
        addSubSpot();
        break;
    case 'PUT':
        // 更新子景点信息
        updateSubSpot();
        break;
    case 'DELETE':
        // 删除子景点
        deleteSubSpot();
        break;
    default:
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取建筑的子景点列表
 */
function getSubSpotsList() {
    global $conn;
    
    try {
        $building_id = isset($_GET['building_id']) ? intval($_GET['building_id']) : 0;
        
        if ($building_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '建筑ID无效']);
            return;
        }
        
        // 先检查主建筑是否存在
        $check_sql = "SELECT id, name FROM buildings WHERE id = ? AND status = 1";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param('i', $building_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '主建筑不存在']);
            return;
        }
        
        $building_info = $check_result->fetch_assoc();
        
        // 查询子景点列表
        $sql = "SELECT id, building_id, name, description, image, longitude, latitude, 
                       spot_type, importance_level, visit_order, estimated_visit_time, 
                       ar_content, audio_guide, status, create_time, update_time
                FROM building_sub_spots 
                WHERE building_id = ? AND status = 1 
                ORDER BY importance_level DESC, visit_order ASC, create_time ASC";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $building_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // 图片URL前缀
        $image_prefix = 'https://api.zwolno.icu/api';
        
        $sub_spots = [];
        while ($row = $result->fetch_assoc()) {
            // 处理图片URL
            $image = $row['image'];
            if ($image && !empty($image) && !preg_match('/^https?:\/\//', $image)) {
                $image = $image_prefix . $image;
            }
            
            // 处理AR内容
            $ar_content = [];
            if (!empty($row['ar_content'])) {
                try {
                    $ar_content = json_decode($row['ar_content'], true);
                    if (!is_array($ar_content)) {
                        $ar_content = [];
                    }
                } catch (Exception $e) {
                    $ar_content = [];
                }
            }
            
            $sub_spot = [
                'id' => intval($row['id']),
                'buildingId' => intval($row['building_id']),
                'name' => $row['name'],
                'description' => $row['description'],
                'image' => $image,
                'longitude' => $row['longitude'] ? floatval($row['longitude']) : null,
                'latitude' => $row['latitude'] ? floatval($row['latitude']) : null,
                'spotType' => $row['spot_type'],
                'importanceLevel' => intval($row['importance_level']),
                'visitOrder' => $row['visit_order'] ? intval($row['visit_order']) : null,
                'estimatedVisitTime' => $row['estimated_visit_time'] ? intval($row['estimated_visit_time']) : null,
                'arContent' => $ar_content,
                'audioGuide' => $row['audio_guide'],
                'createTime' => $row['create_time'],
                'updateTime' => $row['update_time']
            ];
            
            $sub_spots[] = $sub_spot;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取子景点列表成功',
            'data' => [
                'buildingInfo' => [
                    'id' => intval($building_info['id']),
                    'name' => $building_info['name']
                ],
                'subSpots' => $sub_spots,
                'total' => count($sub_spots)
            ]
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取子景点详情
 */
function getSubSpotDetail() {
    global $conn;
    
    try {
        $sub_spot_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($sub_spot_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '子景点ID无效']);
            return;
        }
        
        // 查询子景点详情
        $sql = "SELECT ss.id, ss.building_id, ss.name, ss.description, ss.image, 
                       ss.longitude, ss.latitude, ss.spot_type, ss.importance_level, 
                       ss.visit_order, ss.estimated_visit_time, ss.ar_content, 
                       ss.audio_guide, ss.status, ss.create_time, ss.update_time,
                       b.name as building_name
                FROM building_sub_spots ss
                LEFT JOIN buildings b ON ss.building_id = b.id
                WHERE ss.id = ? AND ss.status = 1";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $sub_spot_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '子景点不存在']);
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
        
        // 处理AR内容
        $ar_content = [];
        if (!empty($row['ar_content'])) {
            try {
                $ar_content = json_decode($row['ar_content'], true);
                if (!is_array($ar_content)) {
                    $ar_content = [];
                }
            } catch (Exception $e) {
                $ar_content = [];
            }
        }
        
        $sub_spot = [
            'id' => intval($row['id']),
            'buildingId' => intval($row['building_id']),
            'buildingName' => $row['building_name'],
            'name' => $row['name'],
            'description' => $row['description'],
            'image' => $image,
            'longitude' => $row['longitude'] ? floatval($row['longitude']) : null,
            'latitude' => $row['latitude'] ? floatval($row['latitude']) : null,
            'spotType' => $row['spot_type'],
            'importanceLevel' => intval($row['importance_level']),
            'visitOrder' => $row['visit_order'] ? intval($row['visit_order']) : null,
            'estimatedVisitTime' => $row['estimated_visit_time'] ? intval($row['estimated_visit_time']) : null,
            'arContent' => $ar_content,
            'audioGuide' => $row['audio_guide'],
            'createTime' => $row['create_time'],
            'updateTime' => $row['update_time']
        ];
        
        $response_data = [
            'code' => 200,
            'message' => '获取子景点详情成功',
            'data' => $sub_spot
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 添加子景点
 */
function addSubSpot() {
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
        
        if (!isset($input['building_id']) || !isset($input['name']) || !isset($input['longitude']) || !isset($input['latitude'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $building_id = intval($input['building_id']);
        $name = trim($input['name']);
        $description = isset($input['description']) ? trim($input['description']) : '';
        $image = isset($input['image']) ? trim($input['image']) : '';
        $longitude = floatval($input['longitude']);
        $latitude = floatval($input['latitude']);
        $spot_type = isset($input['spot_type']) ? trim($input['spot_type']) : '';
        $importance_level = isset($input['importance_level']) ? intval($input['importance_level']) : 1;
        $visit_order = isset($input['visit_order']) ? intval($input['visit_order']) : null;
        $estimated_visit_time = isset($input['estimated_visit_time']) ? intval($input['estimated_visit_time']) : null;
        $ar_content = isset($input['ar_content']) ? json_encode($input['ar_content'], JSON_UNESCAPED_UNICODE) : null;
        $audio_guide = isset($input['audio_guide']) ? trim($input['audio_guide']) : '';
        
        if (empty($name)) {
            sendResponse(400, ['code' => 400, 'message' => '子景点名称不能为空']);
            return;
        }
        
        // 检查主建筑是否存在
        $check_sql = "SELECT id FROM buildings WHERE id = ? AND status = 1";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param('i', $building_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '主建筑不存在']);
            return;
        }
        
        // 插入子景点数据
        $sql = "INSERT INTO building_sub_spots (building_id, name, description, image, longitude, latitude, 
                spot_type, importance_level, visit_order, estimated_visit_time, ar_content, audio_guide) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isssddsiiiss', $building_id, $name, $description, $image, $longitude, $latitude, 
                         $spot_type, $importance_level, $visit_order, $estimated_visit_time, $ar_content, $audio_guide);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $sub_spot_id = $conn->insert_id;
            sendResponse(200, ['code' => 200, 'message' => '添加子景点成功', 'data' => ['id' => $sub_spot_id]]);
        } else {
            sendResponse(500, ['code' => 500, 'message' => '添加子景点失败']);
        }
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 更新子景点信息
 */
function updateSubSpot() {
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
        
        $sub_spot_id = intval($input['id']);
        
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
        
        if (isset($input['spot_type'])) {
            $update_fields[] = "spot_type = ?";
            $params[] = trim($input['spot_type']);
            $types .= 's';
        }
        
        if (isset($input['importance_level'])) {
            $update_fields[] = "importance_level = ?";
            $params[] = intval($input['importance_level']);
            $types .= 'i';
        }
        
        if (isset($input['visit_order'])) {
            $update_fields[] = "visit_order = ?";
            $params[] = intval($input['visit_order']);
            $types .= 'i';
        }
        
        if (isset($input['estimated_visit_time'])) {
            $update_fields[] = "estimated_visit_time = ?";
            $params[] = intval($input['estimated_visit_time']);
            $types .= 'i';
        }
        
        if (isset($input['ar_content'])) {
            $update_fields[] = "ar_content = ?";
            $params[] = json_encode($input['ar_content'], JSON_UNESCAPED_UNICODE);
            $types .= 's';
        }
        
        if (isset($input['audio_guide'])) {
            $update_fields[] = "audio_guide = ?";
            $params[] = trim($input['audio_guide']);
            $types .= 's';
        }
        
        if (empty($update_fields)) {
            sendResponse(400, ['code' => 400, 'message' => '没有要更新的字段']);
            return;
        }
        
        $update_fields[] = "update_time = NOW()";
        $params[] = $sub_spot_id;
        $types .= 'i';
        
        $sql = "UPDATE building_sub_spots SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '子景点不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '更新成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 删除子景点
 */
function deleteSubSpot() {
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
        
        // 获取子景点ID
        $sub_spot_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($sub_spot_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '子景点ID无效']);
            return;
        }
        
        $sql = "UPDATE building_sub_spots SET status = 0 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $sub_spot_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '子景点不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '删除成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

?>
