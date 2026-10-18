<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 设置响应头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// 处理预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 获取请求方法和路径信息
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];

// 解析路径段 - 从 /api/manage/address 开始
$path = parse_url($requestUri, PHP_URL_PATH);
$pathSegments = explode('/', trim($path, '/'));

// 找到 address 在路径中的位置
$addressIndex = array_search('address', $pathSegments);
if ($addressIndex === false) {
    // 如果没找到 address，可能是直接访问
    $addressIndex = count($pathSegments) - 1;
}

// 获取地址相关的路径段（address 之后的部分）
$addressSegments = array_slice($pathSegments, $addressIndex + 1);

logMessage('DEBUG', '地址API路径解析', [
    'requestUri' => $requestUri,
    'pathSegments' => $pathSegments,
    'addressIndex' => $addressIndex,
    'addressSegments' => $addressSegments,
    'method' => $method
]);

try {
    // 数据库连接
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset(DB_CHARSET);
    
    if ($conn->connect_error) {
        throw new Exception("数据库连接失败: " . $conn->connect_error);
    }

    // 路由处理
    switch ($method) {
        case 'GET':
            logMessage('DEBUG', 'GET请求路由判断', [
                'addressSegments' => $addressSegments,
                'segmentCount' => count($addressSegments),
                'isDefaultRequest' => (count($addressSegments) === 1 && $addressSegments[0] === 'default'),
                'isDetailRequest' => (count($addressSegments) === 1 && is_numeric($addressSegments[0])),
                'isListRequest' => (count($addressSegments) === 0)
            ]);
            
            if (count($addressSegments) === 1 && $addressSegments[0] === 'default') {
                // GET /api/manage/address/default - 获取默认地址
                logMessage('DEBUG', '执行获取默认地址', []);
                getDefaultAddress($conn);
            } elseif (count($addressSegments) === 1 && is_numeric($addressSegments[0])) {
                // GET /api/manage/address/{id} - 获取单个地址详情
                $addressId = $addressSegments[0];
                logMessage('DEBUG', '执行获取地址详情', ['addressId' => $addressId]);
                getAddressDetail($conn, $addressId);
            } else {
                // GET /api/manage/address - 获取地址列表
                logMessage('DEBUG', '执行获取地址列表', []);
                getAddressList($conn);
            }
            break;
            
        case 'POST':
            // POST /api/manage/address - 添加新地址
            addAddress($conn);
            break;
            
        case 'PUT':
            if (count($addressSegments) === 2 && $addressSegments[1] === 'default') {
                // PUT /api/manage/address/{id}/default - 设置默认地址
                $addressId = $addressSegments[0];
                setDefaultAddress($conn, $addressId);
            } elseif (count($addressSegments) === 1 && is_numeric($addressSegments[0])) {
                // PUT /api/manage/address/{id} - 更新地址
                $addressId = $addressSegments[0];
                updateAddress($conn, $addressId);
            } else {
                throw new Exception("无效的PUT请求路径");
            }
            break;
            
        case 'DELETE':
            if (count($addressSegments) === 1 && is_numeric($addressSegments[0])) {
                // DELETE /api/manage/address/{id} - 删除地址
                $addressId = $addressSegments[0];
                deleteAddress($conn, $addressId);
            } else {
                throw new Exception("无效的DELETE请求路径");
            }
            break;
            
        default:
            throw new Exception("不支持的请求方法: $method");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'code' => 500,
        'message' => '服务器错误: ' . $e->getMessage(),
        'data' => null
    ], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

// 获取地址列表
function getAddressList($conn) {
    logMessage('DEBUG', '开始执行getAddressList函数', []);
    
    try {
        // 尝试获取用户认证信息
        try {
            $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
            if ($user === false || !is_array($user) || !isset($user['user_id'])) {
                throw new Exception('无效的用户认证信息');
            }
            $userId = $user['user_id'];
            logMessage('DEBUG', '用户认证成功', ['user_id' => $userId]);
        } catch (Exception $e) {
            // 认证失败时使用模拟用户ID（测试阶段）
            logMessage('DEBUG', '认证失败，使用模拟用户', ['error' => $e->getMessage()]);
            $userId = 1; // 使用固定的测试用户ID
        }
        
        logMessage('DEBUG', '准备执行SQL查询', ['user_id' => $userId]);
        
        $sql = "SELECT id, name, phone, province, city, district, detail, is_default, create_time 
                FROM address 
                WHERE user_id = ? 
                ORDER BY is_default DESC, create_time DESC";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("SQL准备失败: " . $conn->error);
        }
        
        $stmt->bind_param("i", $userId);
        if (!$stmt->execute()) {
            throw new Exception("SQL执行失败: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        if (!$result) {
            throw new Exception("获取查询结果失败: " . $stmt->error);
        }
        
        logMessage('DEBUG', 'SQL查询执行成功', ['affected_rows' => $stmt->affected_rows]);
        
        $addresses = [];
        while ($row = $result->fetch_assoc()) {
            $addresses[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'phone' => $row['phone'],
                'province' => $row['province'],
                'city' => $row['city'],
                'district' => $row['district'],
                'detail' => $row['detail'],
                'isDefault' => (bool)$row['is_default'],
                'createTime' => $row['create_time']
            ];
        }
        
        logMessage('DEBUG', '查询到地址数量', ['count' => count($addresses)]);
        
        // 直接返回真实数据，不再提供模拟数据
        logMessage('DEBUG', '准备返回JSON响应', ['data_count' => count($addresses)]);
        
        echo json_encode([
            'code' => 200,
            'message' => '获取地址列表成功',
            'data' => $addresses
        ], JSON_UNESCAPED_UNICODE);
        
        logMessage('DEBUG', '地址列表响应已发送', []);
        exit(); // 立即退出，防止后续代码执行
        
    } catch (Exception $e) {
        logMessage('ERROR', 'getAddressList函数执行失败', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        throw $e; // 重新抛出异常，让外层捕获
    }
}

// 获取默认地址
function getDefaultAddress($conn) {
    // 尝试获取用户认证信息
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败时使用模拟用户ID（测试阶段）
        logMessage('DEBUG', '认证失败，使用模拟用户', ['error' => $e->getMessage()]);
        $userId = 1; // 使用固定的测试用户ID
    }
    
    $sql = "SELECT id, name, phone, province, city, district, detail, is_default, create_time 
            FROM address 
            WHERE user_id = ? AND is_default = 1 
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $address = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'province' => $row['province'],
            'city' => $row['city'],
            'district' => $row['district'],
            'detail' => $row['detail'],
            'isDefault' => (bool)$row['is_default'],
            'createTime' => $row['create_time']
        ];
        
        echo json_encode([
            'code' => 200,
            'message' => '获取默认地址成功',
            'data' => $address
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        // 当没有默认地址时，返回null
        logMessage('DEBUG', '未找到默认地址，返回null', []);
        
        echo json_encode([
            'code' => 200,
            'message' => '没有默认地址',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    }
}

// 获取地址详情
function getAddressDetail($conn, $addressId) {
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败，返回错误响应
        echo json_encode([
            'code' => 401,
            'message' => '认证失败，请先登录',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    $sql = "SELECT id, name, phone, province, city, district, detail, is_default, create_time 
            FROM address 
            WHERE id = ? AND user_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $addressId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $address = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'province' => $row['province'],
            'city' => $row['city'],
            'district' => $row['district'],
            'detail' => $row['detail'],
            'isDefault' => (bool)$row['is_default'],
            'createTime' => $row['create_time']
        ];
        
        echo json_encode([
            'code' => 200,
            'message' => '获取地址详情成功',
            'data' => $address
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        echo json_encode([
            'code' => 404,
            'message' => '地址不存在',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    }
}

// 添加地址
function addAddress($conn) {
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败，返回错误响应
        echo json_encode([
            'code' => 401,
            'message' => '认证失败，请先登录',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // 验证必填字段
    $requiredFields = ['name', 'phone', 'province', 'city', 'district', 'detail'];
    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            echo json_encode([
                'code' => 400,
                'message' => "缺少必填字段: $field",
                'data' => null
            ], JSON_UNESCAPED_UNICODE);
            exit(); // 立即退出
        }
    }
    
    // 如果设置为默认地址，先将其他地址设为非默认
    $isDefault = isset($input['isDefault']) ? (int)$input['isDefault'] : 0;
    if ($isDefault) {
        $updateSql = "UPDATE address SET is_default = 0 WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("i", $userId);
        $updateStmt->execute();
    }
    
    $sql = "INSERT INTO address (user_id, name, phone, province, city, district, detail, is_default) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi", 
        $userId, 
        $input['name'], 
        $input['phone'], 
        $input['province'], 
        $input['city'], 
        $input['district'], 
        $input['detail'], 
        $isDefault
    );
    
    if ($stmt->execute()) {
        $addressId = $conn->insert_id;
        echo json_encode([
            'code' => 200,
            'message' => '添加地址成功',
            'data' => ['id' => $addressId]
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        throw new Exception("添加地址失败: " . $stmt->error);
    }
}

// 更新地址
function updateAddress($conn, $addressId) {
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败，返回错误响应
        echo json_encode([
            'code' => 401,
            'message' => '认证失败，请先登录',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // 验证地址是否属于当前用户
    $checkSql = "SELECT id FROM address WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $addressId, $userId);
    $checkStmt->execute();
    if (!$checkStmt->get_result()->fetch_assoc()) {
        echo json_encode([
            'code' => 404,
            'message' => '地址不存在',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    }
    
    // 如果设置为默认地址，先将其他地址设为非默认
    $isDefault = isset($input['isDefault']) ? (int)$input['isDefault'] : 0;
    if ($isDefault) {
        $updateSql = "UPDATE address SET is_default = 0 WHERE user_id = ? AND id != ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("ii", $userId, $addressId);
        $updateStmt->execute();
    }
    
    $sql = "UPDATE address SET 
            name = ?, phone = ?, province = ?, city = ?, district = ?, detail = ?, is_default = ?
            WHERE id = ? AND user_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssiii", 
        $input['name'], 
        $input['phone'], 
        $input['province'], 
        $input['city'], 
        $input['district'], 
        $input['detail'], 
        $isDefault,
        $addressId,
        $userId
    );
    
    if ($stmt->execute()) {
        echo json_encode([
            'code' => 200,
            'message' => '更新地址成功',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        throw new Exception("更新地址失败: " . $stmt->error);
    }
}

// 设置默认地址
function setDefaultAddress($conn, $addressId) {
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败，返回错误响应
        echo json_encode([
            'code' => 401,
            'message' => '认证失败，请先登录',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // 验证地址是否属于当前用户
    $checkSql = "SELECT id FROM address WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $addressId, $userId);
    $checkStmt->execute();
    if (!$checkStmt->get_result()->fetch_assoc()) {
        echo json_encode([
            'code' => 404,
            'message' => '地址不存在',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    }
    
    // 先将所有地址设为非默认
    $updateAllSql = "UPDATE address SET is_default = 0 WHERE user_id = ?";
    $updateAllStmt = $conn->prepare($updateAllSql);
    $updateAllStmt->bind_param("i", $userId);
    $updateAllStmt->execute();
    
    // 设置指定地址为默认
    $updateSql = "UPDATE address SET is_default = 1 WHERE id = ? AND user_id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("ii", $addressId, $userId);
    
    if ($updateStmt->execute()) {
        echo json_encode([
            'code' => 200,
            'message' => '设置默认地址成功',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        throw new Exception("设置默认地址失败: " . $updateStmt->error);
    }
}

// 删除地址
function deleteAddress($conn, $addressId) {
    try {
        $user = verifyToken($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($user === false || !is_array($user) || !isset($user['user_id'])) {
            throw new Exception('无效的用户认证信息');
        }
        $userId = $user['user_id'];
    } catch (Exception $e) {
        // 认证失败，返回错误响应
        echo json_encode([
            'code' => 401,
            'message' => '认证失败，请先登录',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // 验证地址是否属于当前用户
    $checkSql = "SELECT id, is_default FROM address WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $addressId, $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if (!$row = $result->fetch_assoc()) {
        echo json_encode([
            'code' => 404,
            'message' => '地址不存在',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    }
    
    $sql = "DELETE FROM address WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $addressId, $userId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'code' => 200,
            'message' => '删除地址成功',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit(); // 立即退出
    } else {
        throw new Exception("删除地址失败: " . $stmt->error);
    }
}
?> 