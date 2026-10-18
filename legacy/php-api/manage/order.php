<?php
/**
 * 订单API接口
 * 用于处理订单相关请求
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
        // 获取订单数量
        if (strpos($path, '/order/count') !== false) {
            getOrderCount();
        }
        // 检查是否是获取订单详情的请求
        else if (preg_match('/\/order\/([^\/]+)$/', $path, $matches)) {
            $order_no = $matches[1];
            getOrderDetail($order_no);
        } else {
            // 获取订单列表
            getOrders();
        }
        break;
    case 'POST':
        // 检查是否是创建订单的请求
        if (strpos($path, '/order') !== false && !strpos($path, '/order/')) {
            createOrder();
        }
        // 支付订单
        else if (strpos($path, '/order/pay') !== false) {
            payOrder();
        }
        // 取消订单
        else if (strpos($path, '/order/cancel') !== false) {
            cancelOrder();
        }
        // 申请退款
        else if (strpos($path, '/order/refund') !== false) {
            refundOrder();
        }
        break;
    case 'PUT':
        // 更新订单状态
        updateOrderStatus();
        break;
    default:
        sendResponse(405, ['code' => 405, 'message' => '不支持的请求方法']);
        break;
}

/**
 * 获取订单数量
 */
function getOrderCount() {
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
        
        // 查询订单总数
        $sql = "SELECT COUNT(*) AS total FROM orders WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        // 返回数据
        $response_data = [
            'code' => 200,
            'message' => '获取订单数量成功',
            'data' => $total
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取订单列表
 */
function getOrders() {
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
        
        // 获取查询参数
        $status = isset($_GET['status']) ? intval($_GET['status']) : null;
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $page_size = isset($_GET['pageSize']) ? intval($_GET['pageSize']) : 10;
        $offset = ($page - 1) * $page_size;
        
        // 构建查询条件
        $where_clause = "WHERE user_id = ?";
        $params = [$user_id];
        $types = "i";
        
        if ($status !== null) {
            $where_clause .= " AND status = ?";
            $params[] = $status;
            $types .= "i";
        }
        
        // 查询订单总数
        $count_sql = "SELECT COUNT(*) AS total FROM orders $where_clause";
        $stmt = $conn->prepare($count_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $total = $count_result->fetch_assoc()['total'];
        
        // 查询订单列表
        $sql = "SELECT * FROM orders $where_clause ORDER BY create_time DESC LIMIT ?, ?";
        $stmt = $conn->prepare($sql);
        $params[] = $offset;
        $params[] = $page_size;
        $types .= "ii";
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            // 查询订单项
            $items_sql = "SELECT oi.*, p.name, p.image FROM order_item oi 
                         LEFT JOIN product p ON oi.product_id = p.id 
                         WHERE oi.order_id = ?";
            $items_stmt = $conn->prepare($items_sql);
            $items_stmt->bind_param('i', $row['id']);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();
            
            $items = [];
            while ($item = $items_result->fetch_assoc()) {
                $items[] = [
                    'id' => $item['id'],
                    'productId' => $item['product_id'],
                    'name' => $item['name'],
                    'image' => $item['image'],
                    'price' => floatval($item['price']),
                    'quantity' => intval($item['quantity']),
                    'subtotal' => floatval($item['price']) * intval($item['quantity'])
                ];
            }
            
            // 格式化订单数据
            $orders[] = [
                'id' => $row['id'],
                'orderNo' => $row['order_no'],
                'totalAmount' => floatval($row['total_amount']),
                'payAmount' => floatval($row['pay_amount']),
                'freightAmount' => floatval($row['freight_amount']),
                'status' => intval($row['status']),
                'statusText' => getOrderStatusText(intval($row['status'])),
                'createTime' => $row['create_time'],
                'paymentTime' => $row['payment_time'],
                'deliveryTime' => $row['delivery_time'],
                'receiveTime' => $row['receive_time'],
                'receiverName' => $row['receiver_name'],
                'receiverPhone' => $row['receiver_phone'],
                'receiverAddress' => $row['receiver_province'] . ' ' . $row['receiver_city'] . ' ' . 
                                    $row['receiver_district'] . ' ' . $row['receiver_address'],
                'remark' => $row['remark'],
                'items' => $items
            ];
        }
        
        // 返回分页数据
        $response_data = [
            'code' => 200,
            'message' => '获取订单列表成功',
            'data' => [
                'list' => $orders,
                'total' => $total,
                'page' => $page,
                'pageSize' => $page_size,
                'totalPages' => ceil($total / $page_size)
            ]
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取订单详情
 * @param string $order_no 订单号
 */
function getOrderDetail($order_no) {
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
        
        // 查询订单信息
        $sql = "SELECT * FROM orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        // 查询订单项
        $items_sql = "SELECT oi.*, p.name, p.image FROM order_item oi 
                     LEFT JOIN product p ON oi.product_id = p.id 
                     WHERE oi.order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param('i', $order['id']);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        $items = [];
        while ($item = $items_result->fetch_assoc()) {
            $items[] = [
                'id' => $item['id'],
                'productId' => $item['product_id'],
                'name' => $item['name'],
                'image' => $item['image'],
                'price' => floatval($item['price']),
                'quantity' => intval($item['quantity']),
                'subtotal' => floatval($item['price']) * intval($item['quantity'])
            ];
        }
        
        // 格式化订单数据
        $order_data = [
            'id' => $order['id'],
            'orderNo' => $order['order_no'],
            'totalAmount' => floatval($order['total_amount']),
            'payAmount' => floatval($order['pay_amount']),
            'freightAmount' => floatval($order['freight_amount']),
            'status' => intval($order['status']),
            'statusText' => getOrderStatusText(intval($order['status'])),
            'createTime' => $order['create_time'],
            'paymentTime' => $order['payment_time'],
            'deliveryTime' => $order['delivery_time'],
            'receiveTime' => $order['receive_time'],
            'receiverName' => $order['receiver_name'],
            'receiverPhone' => $order['receiver_phone'],
            'receiverAddress' => $order['receiver_province'] . ' ' . $order['receiver_city'] . ' ' . 
                                $order['receiver_district'] . ' ' . $order['receiver_address'],
            'remark' => $order['remark'],
            'items' => $items,
            'address' => [
                'id' => $order['address_id'],
                'name' => $order['receiver_name'],
                'phone' => $order['receiver_phone'],
                'province' => $order['receiver_province'],
                'city' => $order['receiver_city'],
                'district' => $order['receiver_district'],
                'detail' => $order['receiver_address']
            ]
        ];
        
        sendResponse(200, [
            'code' => 200,
            'message' => '获取订单详情成功',
            'data' => $order_data
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 创建订单
 */
function createOrder() {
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
        
        if (!isset($input['address']) || !isset($input['items']) || !is_array($input['items']) || empty($input['items'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $address = $input['address'];
        $items = $input['items'];
        $remark = isset($input['remark']) ? $input['remark'] : '';
        $total_amount = isset($input['totalAmount']) ? floatval($input['totalAmount']) : 0;
        $freight_amount = isset($input['shippingAmount']) ? floatval($input['shippingAmount']) : 0;
        $pay_amount = $total_amount + $freight_amount;
        
        // 验证地址信息
        if (!isset($address['id']) || !isset($address['name']) || !isset($address['phone']) || 
            !isset($address['province']) || !isset($address['city']) || 
            !isset($address['district']) || !isset($address['detail'])) {
            sendResponse(400, ['code' => 400, 'message' => '地址信息不完整']);
            return;
        }
        
        // 记录地址信息以便调试
        error_log("订单地址信息: " . json_encode($address));
        error_log("收货人姓名: " . $address['name']);
        error_log("地址ID: " . $address['id']);
        
        // 开始事务
        mysqli_begin_transaction($conn);
        
        try {
            // 生成订单号
            $order_no = date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
            
            // 插入订单数据 - 直接设置地址字段值而不是使用参数绑定
            $receiver_name = mysqli_real_escape_string($conn, $address['name']);
            $receiver_phone = mysqli_real_escape_string($conn, $address['phone']);
            $receiver_province = mysqli_real_escape_string($conn, $address['province']);
            $receiver_city = mysqli_real_escape_string($conn, $address['city']);
            $receiver_district = mysqli_real_escape_string($conn, $address['district']);
            $receiver_address = mysqli_real_escape_string($conn, $address['detail']);
            $escaped_remark = mysqli_real_escape_string($conn, $remark);
            
            $order_sql = "INSERT INTO orders (
                            order_no, user_id, total_amount, pay_amount, freight_amount, 
                            status, address_id, receiver_name, receiver_phone, 
                            receiver_province, receiver_city, receiver_district, 
                            receiver_address, remark
                          ) VALUES (
                            '$order_no', $user_id, $total_amount, $pay_amount, $freight_amount, 
                            0, {$address['id']}, '$receiver_name', '$receiver_phone', 
                            '$receiver_province', '$receiver_city', '$receiver_district', 
                            '$receiver_address', '$escaped_remark'
                          )";
                          
            error_log("订单SQL: " . $order_sql);
            
            if (!mysqli_query($conn, $order_sql)) {
                throw new Exception("插入订单失败: " . mysqli_error($conn));
            }
            
            $order_id = mysqli_insert_id($conn);
            
            // 插入订单项
            foreach ($items as $item) {
                if (!isset($item['id']) || !isset($item['quantity']) || !isset($item['price'])) {
                    throw new Exception('商品信息不完整');
                }
                
                $product_id = $item['id'];
                $quantity = intval($item['quantity']);
                $price = floatval($item['price']);
                
                // 检查商品是否存在及库存是否足够
                $product_sql = "SELECT id, stock, status FROM product WHERE id = ?";
                $product_stmt = $conn->prepare($product_sql);
                $product_stmt->bind_param('i', $product_id);
                $product_stmt->execute();
                $product_result = $product_stmt->get_result();
                
                if ($product_result->num_rows === 0) {
                    throw new Exception('商品不存在');
                }
                
                $product = $product_result->fetch_assoc();
                
                if ($product['status'] != 1) {
                    throw new Exception('商品已下架');
                }
                
                if ($product['stock'] < $quantity) {
                    throw new Exception('商品库存不足');
                }
                
                // 插入订单项
                $item_sql = "INSERT INTO order_item (order_id, product_id, product_name, product_image, price, quantity, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_sql);
                $product_name = $item['name'] ?? '';
                $product_image = $item['image'] ?? '';
                $total_amount = $price * $quantity;
                $item_stmt->bind_param('iissdid', $order_id, $product_id, $product_name, $product_image, $price, $quantity, $total_amount);
                $item_stmt->execute();
                
                // 减少商品库存
                $update_stock_sql = "UPDATE product SET stock = stock - ? WHERE id = ?";
                $update_stock_stmt = $conn->prepare($update_stock_sql);
                $update_stock_stmt->bind_param('ii', $quantity, $product_id);
                $update_stock_stmt->execute();
                
                // 如果是从购物车购买，删除购物车中的商品
                $delete_cart_sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
                $delete_cart_stmt = $conn->prepare($delete_cart_sql);
                $delete_cart_stmt->bind_param('ii', $user_id, $product_id);
                $delete_cart_stmt->execute();
            }
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '订单创建成功',
                'data' => [
                    'id' => $order_id,
                    'orderNo' => $order_no
                ]
            ]);
            
        } catch (Exception $e) {
            // 回滚事务
            mysqli_rollback($conn);
            throw $e;
        }
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 支付订单
 */
function payOrder() {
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
        
        if (!isset($input['orderNo'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $order_no = $input['orderNo'];
        $payment_method = isset($input['paymentMethod']) ? $input['paymentMethod'] : 'wechat';
        
        // 查询订单信息
        $sql = "SELECT * FROM orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        if ($order['status'] != 0) {
            sendResponse(400, ['code' => 400, 'message' => '订单状态不正确']);
            return;
        }
        
        // 模拟支付过程，实际中应对接支付接口
        // 此处直接将订单状态改为已支付
        $update_sql = "UPDATE orders SET status = 1, payment_time = NOW() WHERE order_no = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param('s', $order_no);
        $update_stmt->execute();
        
        sendResponse(200, [
            'code' => 200,
            'message' => '支付成功',
            'data' => [
                'orderNo' => $order_no,
                'status' => 1
            ]
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 取消订单
 */
function cancelOrder() {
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
        
        if (!isset($input['orderNo'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $order_no = $input['orderNo'];
        
        // 查询订单信息
        $sql = "SELECT o.*, oi.product_id, oi.quantity 
                FROM orders o 
                LEFT JOIN order_item oi ON o.id = oi.order_id 
                WHERE o.order_no = ? AND o.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        if ($order['status'] != 0) {
            sendResponse(400, ['code' => 400, 'message' => '只能取消待付款的订单']);
            return;
        }
        
        // 开始事务
        mysqli_begin_transaction($conn);
        
        try {
            // 更新订单状态为已取消
            $update_sql = "UPDATE orders SET status = 4 WHERE order_no = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param('s', $order_no);
            $update_stmt->execute();
            
            // 恢复商品库存
            $items = [];
            do {
                if (isset($order['product_id']) && isset($order['quantity'])) {
                    $items[] = [
                        'product_id' => $order['product_id'],
                        'quantity' => $order['quantity']
                    ];
                }
            } while ($order = $result->fetch_assoc());
            
            foreach ($items as $item) {
                $update_stock_sql = "UPDATE product SET stock = stock + ? WHERE id = ?";
                $update_stock_stmt = $conn->prepare($update_stock_sql);
                $update_stock_stmt->bind_param('ii', $item['quantity'], $item['product_id']);
                $update_stock_stmt->execute();
            }
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '订单取消成功',
                'data' => [
                    'orderNo' => $order_no,
                    'status' => 4
                ]
            ]);
            
        } catch (Exception $e) {
            // 回滚事务
            mysqli_rollback($conn);
            throw $e;
        }
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 申请退款
 */
function refundOrder() {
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
        
        if (!isset($input['orderNo'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $order_no = $input['orderNo'];
        
        // 查询订单信息
        $sql = "SELECT * FROM orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        if ($order['status'] != 1 && $order['status'] != 2) {
            sendResponse(400, ['code' => 400, 'message' => '订单状态不支持申请退款']);
            return;
        }
        
        // 这里只是简单模拟退款流程，实际中应对接支付平台的退款接口
        // 将订单状态更新为已退款/已取消
        $update_sql = "UPDATE orders SET status = 4 WHERE order_no = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param('s', $order_no);
        $update_stmt->execute();
        
        sendResponse(200, [
            'code' => 200,
            'message' => '退款申请成功',
            'data' => [
                'orderNo' => $order_no,
                'status' => 4
            ]
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 更新订单状态
 */
function updateOrderStatus() {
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
        
        if (!isset($input['orderNo']) || !isset($input['status'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $order_no = $input['orderNo'];
        $status = intval($input['status']);
        
        // 查询订单信息
        $sql = "SELECT * FROM orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        // 更新状态
        $update_fields = ["status = ?"];
        $params = [$status];
        $types = "i";
        
        // 根据状态更新相应的时间字段
        switch ($status) {
            case 1: // 已付款
                $update_fields[] = "payment_time = NOW()";
                break;
            case 2: // 已发货
                $update_fields[] = "delivery_time = NOW()";
                break;
            case 3: // 已收货
                $update_fields[] = "receive_time = NOW()";
                break;
        }
        
        $params[] = $order_no;
        $types .= "s";
        
        $update_sql = "UPDATE orders SET " . implode(', ', $update_fields) . " WHERE order_no = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param($types, ...$params);
        $update_stmt->execute();
        
        sendResponse(200, [
            'code' => 200,
            'message' => '订单状态更新成功',
            'data' => [
                'orderNo' => $order_no,
                'status' => $status,
                'statusText' => getOrderStatusText($status)
            ]
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取订单状态文本
 * @param int $status 订单状态码
 * @return string 状态文本
 */
function getOrderStatusText($status) {
    switch ($status) {
        case 0:
            return '待付款';
        case 1:
            return '待发货';
        case 2:
            return '待收货';
        case 3:
            return '已完成';
        case 4:
            return '已取消';
        default:
            return '未知状态';
    }
}

?> 