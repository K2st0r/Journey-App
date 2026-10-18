<?php
/**
 * 购物车API接口
 * 用于处理购物车相关请求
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
        // 检查是否是获取购物车数量的请求
        if (strpos($path, '/count') !== false) {
            getCartCount();
        } else {
            // 获取购物车列表
            getCartItems();
        }
        break;
    case 'POST':
        // 添加商品到购物车
        addToCart();
        break;
    case 'PUT':
        // 更新购物车商品
        updateCartItem();
        break;
    case 'DELETE':
        // 删除购物车商品
        deleteCartItem();
        break;
    default:
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取购物车列表
 */
function getCartItems() {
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
        
        // 查询购物车商品
        $sql = "SELECT c.id, c.product_id, c.quantity, c.selected,
                       p.name, p.price, p.original_price, p.image, p.stock
                FROM cart c
                LEFT JOIN product p ON c.product_id = p.id
                WHERE c.user_id = ? AND p.status = 1
                ORDER BY c.create_time DESC";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        $total = 0;
        
        while ($row = $result->fetch_assoc()) {
            $item = [
                'id' => $row['product_id'],
                'cartId' => $row['id'],
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'originalPrice' => floatval($row['original_price']),
                'image' => $row['image'],
                'quantity' => intval($row['quantity']),
                'selected' => intval($row['selected']) === 1,
                'stock' => intval($row['stock'])
            ];
            
            if ($item['selected']) {
                $total += $item['price'] * $item['quantity'];
            }
            
            $items[] = $item;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取购物车成功',
            'data' => [
                'items' => $items,
                'total' => $total
            ]
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取购物车商品数量
 */
function getCartCount() {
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
        
        // 查询购物车商品总数量
        $sql = "SELECT SUM(c.quantity) as total_count
                FROM cart c
                LEFT JOIN product p ON c.product_id = p.id
                WHERE c.user_id = ? AND p.status = 1";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        if ($row = $result->fetch_assoc()) {
            $count = intval($row['total_count']) ?: 0;
        }
        
        $response_data = [
            'code' => 200,
            'message' => '获取购物车数量成功',
            'data' => $count
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 添加商品到购物车
 */
function addToCart() {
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
        
        if (!isset($input['productId']) || !isset($input['quantity'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $product_id = intval($input['productId']);
        $quantity = intval($input['quantity']);
        
        if ($quantity <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '数量必须大于0']);
            return;
        }
        
        // 检查商品是否存在
        $product_sql = "SELECT id, name, stock FROM product WHERE id = ? AND status = 1";
        $stmt = $conn->prepare($product_sql);
        $stmt->bind_param('i', $product_id);
        $stmt->execute();
        $product_result = $stmt->get_result();
        
        if ($product_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '商品不存在']);
            return;
        }
        
        $product = $product_result->fetch_assoc();
        
        // 检查库存
        if ($quantity > $product['stock']) {
            sendResponse(400, ['code' => 400, 'message' => '库存不足']);
            return;
        }
        
        // 检查是否已在购物车中
        $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param('ii', $user_id, $product_id);
        $stmt->execute();
        $check_result = $stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // 更新数量
            $existing = $check_result->fetch_assoc();
            $new_quantity = $existing['quantity'] + $quantity;
            
            if ($new_quantity > $product['stock']) {
                sendResponse(400, ['code' => 400, 'message' => '库存不足']);
                return;
            }
            
            $update_sql = "UPDATE cart SET quantity = ?, update_time = NOW() WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param('ii', $new_quantity, $existing['id']);
            $stmt->execute();
        } else {
            // 新增到购物车
            $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param('iii', $user_id, $product_id, $quantity);
            $stmt->execute();
        }
        
        sendResponse(200, ['code' => 200, 'message' => '加入购物车成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 更新购物车商品
 */
function updateCartItem() {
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
        
        // 获取PUT数据
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['productId'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $product_id = intval($input['productId']);
        
        // 构建更新字段
        $update_fields = [];
        $params = [];
        $types = '';
        
        if (isset($input['quantity'])) {
            $quantity = intval($input['quantity']);
            if ($quantity <= 0) {
                sendResponse(400, ['code' => 400, 'message' => '数量必须大于0']);
                return;
            }
            $update_fields[] = "quantity = ?";
            $params[] = $quantity;
            $types .= 'i';
        }
        
        if (isset($input['selected'])) {
            $selected = $input['selected'] ? 1 : 0;
            $update_fields[] = "selected = ?";
            $params[] = $selected;
            $types .= 'i';
        }
        
        if (empty($update_fields)) {
            sendResponse(400, ['code' => 400, 'message' => '没有要更新的字段']);
            return;
        }
        
        $update_fields[] = "update_time = NOW()";
        $params[] = $user_id;
        $params[] = $product_id;
        $types .= 'ii';
        
        $sql = "UPDATE cart SET " . implode(', ', $update_fields) . " WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '购物车商品不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '更新成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 删除购物车商品
 */
function deleteCartItem() {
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
        
        // 获取商品ID
        $product_id = isset($_GET['productId']) ? intval($_GET['productId']) : 0;
        
        if ($product_id <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '商品ID无效']);
            return;
        }
        
        $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $user_id, $product_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '购物车商品不存在']);
            return;
        }
        
        sendResponse(200, ['code' => 200, 'message' => '删除成功']);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

?> 