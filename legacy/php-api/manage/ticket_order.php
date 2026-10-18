<?php
/**
 * 门票订单API接口
 * 用于处理门票订单相关请求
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
        if (strpos($path, '/ticket_order/count') !== false) {
            getTicketOrderCount();
        }
        // 检查是否是获取订单详情的请求
        else if (preg_match('/\/ticket_order\/([^\/]+)$/', $path, $matches)) {
            $order_no = $matches[1];
            getTicketOrderDetail($order_no);
        } else {
            // 获取订单列表
            getTicketOrders();
        }
        break;
    case 'POST':
        // 检查是否是创建订单的请求
        if (strpos($path, '/ticket_order') !== false && !strpos($path, '/ticket_order/')) {
            createTicketOrder();
        }
        // 支付订单
        else if (strpos($path, '/ticket_order/pay') !== false) {
            payTicketOrder();
        }
        // 取消订单
        else if (strpos($path, '/ticket_order/cancel') !== false) {
            cancelTicketOrder();
        }
        // 申请退款
        else if (strpos($path, '/ticket_order/refund') !== false) {
            refundTicketOrder();
        }
        break;
    case 'PUT':
        // 更新订单状态
        updateTicketOrderStatus();
        break;
    default:
        sendResponse(405, ['code' => 405, 'message' => '不支持的请求方法']);
        break;
}

/**
 * 获取门票订单数量
 */
function getTicketOrderCount() {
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
        $sql = "SELECT COUNT(*) AS total FROM ticket_orders WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        // 返回数据
        $response_data = [
            'code' => 200,
            'message' => '获取门票订单数量成功',
            'data' => $total
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取门票订单列表
 */
function getTicketOrders() {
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
        $count_sql = "SELECT COUNT(*) AS total FROM ticket_orders $where_clause";
        $stmt = $conn->prepare($count_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $total = $count_result->fetch_assoc()['total'];
        
        // 查询订单列表
        $sql = "SELECT o.*, t.name as ticket_name 
                FROM ticket_orders o 
                LEFT JOIN tickets t ON o.ticket_id = t.id 
                $where_clause 
                ORDER BY o.created_at DESC 
                LIMIT ?, ?";
        $stmt = $conn->prepare($sql);
        $params[] = $offset;
        $params[] = $page_size;
        $types .= "ii";
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            // 格式化订单数据
            $orders[] = [
                'id' => $row['id'],
                'orderNo' => $row['order_no'],
                'ticketId' => $row['ticket_id'],
                'ticketName' => $row['ticket_name'],
                'quantity' => intval($row['quantity']),
                'totalPrice' => floatval($row['total_price']),
                'visitDate' => $row['visit_date'],
                'visitorName' => $row['visitor_name'],
                'visitorPhone' => $row['visitor_phone'],
                'visitorIdCard' => $row['visitor_id_card'],
                'status' => intval($row['status']),
                'statusText' => getTicketOrderStatusText(intval($row['status'])),
                'qrCode' => $row['qr_code'],
                'createTime' => $row['created_at'],
                'updateTime' => $row['updated_at'],
                'expireTime' => $row['expire_time']
            ];
        }
        
        // 返回分页数据
        $response_data = [
            'code' => 200,
            'message' => '获取门票订单列表成功',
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
 * 获取门票订单详情
 * @param string $order_no 订单号
 */
function getTicketOrderDetail($order_no) {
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
        $sql = "SELECT o.*, t.name as ticket_name, t.price as ticket_price 
                FROM ticket_orders o 
                LEFT JOIN tickets t ON o.ticket_id = t.id 
                WHERE o.order_no = ? AND o.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        // 格式化订单数据
        $order_data = [
            'id' => $order['id'],
            'orderNo' => $order['order_no'],
            'ticketId' => $order['ticket_id'],
            'ticketName' => $order['ticket_name'],
            'ticketPrice' => floatval($order['ticket_price']),
            'quantity' => intval($order['quantity']),
            'totalPrice' => floatval($order['total_price']),
            'visitDate' => $order['visit_date'],
            'visitorName' => $order['visitor_name'],
            'visitorPhone' => $order['visitor_phone'],
            'visitorIdCard' => $order['visitor_id_card'],
            'status' => intval($order['status']),
            'statusText' => getTicketOrderStatusText(intval($order['status'])),
            'qrCode' => $order['qr_code'],
            'createTime' => $order['created_at'],
            'updateTime' => $order['updated_at'],
            'expireTime' => $order['expire_time']
        ];
        
        sendResponse(200, [
            'code' => 200,
            'message' => '获取门票订单详情成功',
            'data' => $order_data
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 创建门票订单
 */
function createTicketOrder() {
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
        
        if (!isset($input['ticketId']) || !isset($input['quantity']) || 
            !isset($input['visitDate']) || !isset($input['visitorName']) || 
            !isset($input['visitorPhone']) || !isset($input['visitorIdCard'])) {
            sendResponse(400, ['code' => 400, 'message' => '参数错误']);
            return;
        }
        
        $ticket_id = intval($input['ticketId']);
        $quantity = intval($input['quantity']);
        $visit_date = $input['visitDate'];
        $visitor_name = $input['visitorName'];
        $visitor_phone = $input['visitorPhone'];
        $visitor_id_card = $input['visitorIdCard'];
        
        // 校验数据
        if ($quantity <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '购买数量必须大于0']);
            return;
        }
        
        if (!validateDate($visit_date)) {
            sendResponse(400, ['code' => 400, 'message' => '参观日期格式不正确']);
            return;
        }
        
        // 检查门票是否存在
        $ticket_sql = "SELECT * FROM tickets WHERE id = ?";
        $ticket_stmt = $conn->prepare($ticket_sql);
        $ticket_stmt->bind_param('i', $ticket_id);
        $ticket_stmt->execute();
        $ticket_result = $ticket_stmt->get_result();
        
        if ($ticket_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票不存在']);
            return;
        }
        
        $ticket = $ticket_result->fetch_assoc();
        
        // 检查门票是否在售
        if ($ticket['status'] != 1) {
            sendResponse(400, ['code' => 400, 'message' => '门票已停售']);
            return;
        }
        
        // 检查库存是否足够
        if ($ticket['stock'] < $quantity) {
            sendResponse(400, ['code' => 400, 'message' => '门票库存不足']);
            return;
        }
        
        // 检查每日限购
        if ($ticket['daily_limit'] > 0 && $quantity > $ticket['daily_limit']) {
            sendResponse(400, ['code' => 400, 'message' => '超过每日限购数量']);
            return;
        }
        
        // 开始事务
        mysqli_begin_transaction($conn);
        
        try {
            // 计算总价
            $total_price = $ticket['price'] * $quantity;
            
            // 生成订单号
            $order_no = date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
            
            // 订单过期时间（1小时后）
            $expire_time = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // 插入订单数据
            $order_sql = "INSERT INTO ticket_orders (
                            order_no, user_id, ticket_id, quantity, total_price,
                            visit_date, visitor_name, visitor_phone, visitor_id_card,
                            status, expire_time
                          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)";
            $order_stmt = $conn->prepare($order_sql);
            $order_stmt->bind_param('siidssssss', $order_no, $user_id, $ticket_id, $quantity, $total_price, 
                                    $visit_date, $visitor_name, $visitor_phone, $visitor_id_card, $expire_time);
            $order_stmt->execute();
            
            $order_id = mysqli_insert_id($conn);
            
            // 减少门票库存
            $update_stock_sql = "UPDATE tickets SET stock = stock - ? WHERE id = ?";
            $update_stock_stmt = $conn->prepare($update_stock_sql);
            $update_stock_stmt->bind_param('ii', $quantity, $ticket_id);
            $update_stock_stmt->execute();
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '门票订单创建成功',
                'data' => [
                    'id' => $order_id,
                    'orderNo' => $order_no,
                    'totalPrice' => $total_price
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
 * 支付门票订单
 */
function payTicketOrder() {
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
        $sql = "SELECT * FROM ticket_orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        if ($order['status'] != 0) {
            sendResponse(400, ['code' => 400, 'message' => '订单状态不正确']);
            return;
        }
        
        // 开始事务
        mysqli_begin_transaction($conn);
        
        try {
            // 模拟支付过程，实际中应对接支付接口
            // 生成支付流水号
            $payment_no = 'PAY' . date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
            
            // 记录支付信息
            $payment_sql = "INSERT INTO ticket_payments (
                            order_no, payment_no, payment_method, amount, status, paid_at
                          ) VALUES (?, ?, ?, ?, 2, NOW())";
            $payment_stmt = $conn->prepare($payment_sql);
            $amount = $order['total_price'];
            $payment_stmt->bind_param('sssd', $order_no, $payment_no, $payment_method, $amount);
            $payment_stmt->execute();
            
            // 生成二维码（实际项目中应生成真实二维码）
            $qr_code = 'https://example.com/ticket/' . $order_no;
            
            // 更新订单状态为已支付
            $update_sql = "UPDATE ticket_orders SET status = 2, updated_at = NOW(), qr_code = ? WHERE order_no = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param('ss', $qr_code, $order_no);
            $update_stmt->execute();
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '门票支付成功',
                'data' => [
                    'orderNo' => $order_no,
                    'paymentNo' => $payment_no,
                    'status' => 2,
                    'qrCode' => $qr_code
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
 * 取消门票订单
 */
function cancelTicketOrder() {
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
        $sql = "SELECT * FROM ticket_orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票订单不存在']);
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
            $update_sql = "UPDATE ticket_orders SET status = 3, updated_at = NOW() WHERE order_no = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param('s', $order_no);
            $update_stmt->execute();
            
            // 恢复门票库存
            $update_stock_sql = "UPDATE tickets SET stock = stock + ? WHERE id = ?";
            $update_stock_stmt = $conn->prepare($update_stock_sql);
            $update_stock_stmt->bind_param('ii', $order['quantity'], $order['ticket_id']);
            $update_stock_stmt->execute();
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '门票订单取消成功',
                'data' => [
                    'orderNo' => $order_no,
                    'status' => 3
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
 * 更新门票订单状态
 */
function updateTicketOrderStatus() {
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
        $sql = "SELECT * FROM ticket_orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票订单不存在']);
            return;
        }
        
        // 更新订单状态
        $update_sql = "UPDATE ticket_orders SET status = ?, updated_at = NOW() WHERE order_no = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param('is', $status, $order_no);
        $update_stmt->execute();
        
        sendResponse(200, [
            'code' => 200,
            'message' => '门票订单状态更新成功',
            'data' => [
                'orderNo' => $order_no,
                'status' => $status,
                'statusText' => getTicketOrderStatusText($status)
            ]
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取门票订单状态文本
 * @param int $status 订单状态码
 * @return string 状态文本
 */
function getTicketOrderStatusText($status) {
    switch ($status) {
        case 0:
            return '待支付';
        case 1:
            return '支付中';
        case 2:
            return '待使用';
        case 3:
            return '已取消';
        case 4:
            return '已过期';
        case 5:
            return '退款中';
        case 6:
            return '已退款';
        case 7:
            return '已使用';
        default:
            return '未知状态';
    }
}

/**
 * 验证日期格式
 * @param string $date 日期字符串，格式为Y-m-d
 * @return bool 是否为有效日期
 */
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * 申请退款
 */
function refundTicketOrder() {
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
        $sql = "SELECT * FROM ticket_orders WHERE order_no = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $order_no, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '门票订单不存在']);
            return;
        }
        
        $order = $result->fetch_assoc();
        
        // 检查订单状态是否为已支付
        if ($order['status'] != 2) {
            sendResponse(400, ['code' => 400, 'message' => '只有已支付的订单才能申请退款']);
            return;
        }
        
        // 开始事务
        mysqli_begin_transaction($conn);
        
        try {
            // 更新订单状态为退款中(状态码5表示退款中)
            $update_sql = "UPDATE ticket_orders SET status = 5, updated_at = NOW() WHERE order_no = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param('s', $order_no);
            $update_stmt->execute();
            
            // 创建退款记录
            $refund_sql = "INSERT INTO ticket_refunds (
                            order_no, user_id, refund_amount, status, reason, created_at
                        ) VALUES (?, ?, ?, 0, '用户申请退款', NOW())";
            $refund_stmt = $conn->prepare($refund_sql);
            $refund_amount = $order['total_price'];
            $refund_stmt->bind_param('sid', $order_no, $user_id, $refund_amount);
            $refund_stmt->execute();
            
            // 获取退款记录ID并生成流水号
            $refund_id = mysqli_insert_id($conn);
            $refund_no = 'RF' . date('Ymd') . str_pad($refund_id, 6, '0', STR_PAD_LEFT);
            
            // 更新退款记录，添加流水号
            $update_refund_sql = "UPDATE ticket_refunds SET refund_no = ? WHERE id = ?";
            $update_refund_stmt = $conn->prepare($update_refund_sql);
            $update_refund_stmt->bind_param('si', $refund_no, $refund_id);
            $update_refund_stmt->execute();
            
            // 提交事务
            mysqli_commit($conn);
            
            sendResponse(200, [
                'code' => 200,
                'message' => '退款申请提交成功',
                'data' => [
                    'orderNo' => $order_no,
                    'status' => 5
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