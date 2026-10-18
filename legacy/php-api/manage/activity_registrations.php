<?php
/**
 * 文化活动报名API接口
 * 用于处理活动报名相关请求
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

// 记录请求信息到日志，便于调试
$logData = [
    'REQUEST_URI' => $_SERVER['REQUEST_URI'],
    'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
    'PATH_INFO' => $_SERVER['PATH_INFO'] ?? 'not set',
    'QUERY_STRING' => $_SERVER['QUERY_STRING'] ?? 'not set',
    'POST_DATA' => file_get_contents('php://input')
];
error_log(print_r($logData, true));

// 获取请求方法
$method = $_SERVER['REQUEST_METHOD'];

// 获取请求URI
$request_uri = $_SERVER['REQUEST_URI'];
$uri_parts = explode('?', $request_uri);
$path = $uri_parts[0];

// 提取路径参数
$path_parts = explode('/', trim($path, '/'));

// 记录关键路径信息
$debugInfo = "处理活动报名请求: path=$path, method=$method, parts=" . implode(',', $path_parts);
error_log($debugInfo);

// 处理不同的请求方法
switch ($method) {
    case 'GET':
        // 获取报名数量
        if (strpos($path, '/activity_registration/count') !== false) {
            getRegistrationsCount();
        }
        // 检查是否是获取报名详情的请求
        else if (preg_match('/\/activity_registration\/([^\/]+)$/', $path, $matches)) {
            $booking_code = $matches[1];
            getRegistrationDetail($booking_code);
        } else {
            // 获取报名列表
            getRegistrationsList();
        }
        break;
    case 'POST':
        // 取消报名 - 确保检查路径
        if (strpos($path, '/activity_registration/cancel') !== false) {
            error_log("进入取消报名处理函数");
            cancelRegistration();
        }
        // 创建活动报名
        else if (strpos($path, '/activity_registration') !== false) {
            error_log("尝试创建活动报名: $path");
            createRegistration();
        }
        break;
    default:
        sendResponse(405, ['code' => 405, 'message' => '不支持的请求方法']);
        break;
}

/**
 * 获取活动报名数量
 */
function getRegistrationsCount() {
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
        
        // 查询报名总数
        $sql = "SELECT COUNT(*) AS total FROM activity_registrations WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        // 返回数据
        $response_data = [
            'code' => 200,
            'message' => '获取活动报名数量成功',
            'data' => $total
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取活动报名列表
 */
function getRegistrationsList() {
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
        $where_clause = "WHERE r.user_id = ?";
        $params = [$user_id];
        $types = "i";
        
        if ($status !== null) {
            $where_clause .= " AND r.status = ?";
            $params[] = $status;
            $types .= "i";
        }
        
        // 查询报名总数
        $count_sql = "SELECT COUNT(*) AS total FROM activity_registrations r $where_clause";
        $stmt = $conn->prepare($count_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $total = $count_result->fetch_assoc()['total'];
        
        // 查询报名列表
        $sql = "SELECT r.*, a.name as activity_name 
                FROM activity_registrations r 
                LEFT JOIN cultural_activities a ON r.activity_id = a.id 
                $where_clause 
                ORDER BY r.created_at DESC 
                LIMIT ?, ?";
        $stmt = $conn->prepare($sql);
        $params[] = $offset;
        $params[] = $page_size;
        $types .= "ii";
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $registrations = [];
        while ($row = $result->fetch_assoc()) {
            // 格式化报名数据
            $registrations[] = [
                'id' => $row['id'],
                'bookingCode' => $row['booking_code'],
                'activityId' => $row['activity_id'],
                'activityName' => $row['activity_name'],
                'name' => $row['name'],
                'phone' => $row['phone'],
                'idCard' => $row['id_card'],
                'email' => $row['email'],
                'count' => intval($row['count']),
                'visitDate' => $row['visit_date'],
                'remark' => $row['remark'],
                'totalFee' => floatval($row['total_fee']),
                'status' => intval($row['status']),
                'statusText' => getStatusText(intval($row['status'])),
                'createTime' => $row['created_at'],
                'updateTime' => $row['updated_at']
            ];
        }
        
        // 返回分页数据
        $response_data = [
            'code' => 200,
            'message' => '获取活动报名列表成功',
            'data' => [
                'list' => $registrations,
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
 * 获取活动报名详情
 * @param string $booking_code 报名编号
 */
function getRegistrationDetail($booking_code) {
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
        
        // 查询报名信息
        $sql = "SELECT r.*, a.name as activity_name, a.price as activity_price 
                FROM activity_registrations r 
                LEFT JOIN cultural_activities a ON r.activity_id = a.id 
                WHERE r.booking_code = ? AND r.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $booking_code, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '活动报名记录不存在']);
            return;
        }
        
        $registration = $result->fetch_assoc();
        
        // 格式化报名数据
        $registration_data = [
            'id' => $registration['id'],
            'bookingCode' => $registration['booking_code'],
            'activityId' => $registration['activity_id'],
            'activityName' => $registration['activity_name'],
            'activityPrice' => floatval($registration['activity_price']),
            'name' => $registration['name'],
            'phone' => $registration['phone'],
            'idCard' => $registration['id_card'],
            'email' => $registration['email'],
            'count' => intval($registration['count']),
            'visitDate' => $registration['visit_date'],
            'remark' => $registration['remark'],
            'totalFee' => floatval($registration['total_fee']),
            'status' => intval($registration['status']),
            'statusText' => getStatusText(intval($registration['status'])),
            'createTime' => $registration['created_at'],
            'updateTime' => $registration['updated_at']
        ];
        
        sendResponse(200, [
            'code' => 200,
            'message' => '获取活动报名详情成功',
            'data' => $registration_data
        ]);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 创建活动报名
 */
function createRegistration() {
    global $conn;
    
    try {
        // 调试日志
        error_log("进入createRegistration函数");
        
        // 获取POST数据
        $input_raw = file_get_contents('php://input');
        error_log("收到的原始POST数据: " . $input_raw);
        
        $input = json_decode($input_raw, true);
        error_log("解码后的JSON数据: " . print_r($input, true));
        
        // 检查必填字段
        if (!isset($input['activityId']) || !isset($input['name']) || 
            !isset($input['phone']) || !isset($input['idCard']) || 
            !isset($input['count']) || !isset($input['visitDate'])) {
            error_log("缺少必填字段");
            sendResponse(400, ['code' => 400, 'message' => '参数错误，缺少必填字段']);
            return;
        }
        
        $activity_id = intval($input['activityId']);
        $name = $input['name'];
        $phone = $input['phone'];
        $id_card = $input['idCard'];
        $email = isset($input['email']) ? $input['email'] : '';
        $count = intval($input['count']);
        $visit_date = $input['visitDate'];
        $remark = isset($input['remark']) ? $input['remark'] : '';
        
        // 尝试获取用户ID（如果登录了的话）
        $user_id = null;
        $token = getRequestToken();
        if ($token) {
            $user = verifyToken($token);
            if ($user) {
                $user_id = $user['user_id'];
            }
        }
        
        // 校验数据
        if ($count <= 0) {
            sendResponse(400, ['code' => 400, 'message' => '参与人数必须大于0']);
            return;
        }
        
        if (!validateDate($visit_date)) {
            sendResponse(400, ['code' => 400, 'message' => '参与日期格式不正确']);
            return;
        }
        
        // 检查活动是否存在
        $activity_sql = "SELECT * FROM cultural_activities WHERE id = ? AND status = 1";
        $activity_stmt = $conn->prepare($activity_sql);
        $activity_stmt->bind_param('i', $activity_id);
        $activity_stmt->execute();
        $activity_result = $activity_stmt->get_result();
        
        if ($activity_result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '活动不存在或已结束']);
            return;
        }
        
        $activity = $activity_result->fetch_assoc();
        
        // 检查活动日期
        $activity_start = strtotime($activity['date_start']);
        $activity_end = strtotime($activity['date_end']);
        $visit_timestamp = strtotime($visit_date);
        
        // 记录日期调试信息
        error_log("日期验证: 活动开始=" . date('Y-m-d', $activity_start) . 
                 ", 活动结束=" . date('Y-m-d', $activity_end) . 
                 ", 选择日期=" . date('Y-m-d', $visit_timestamp));
        
        // 修改比较逻辑，只比较日期部分，不考虑时间
        $visit_date_only = strtotime(date('Y-m-d', $visit_timestamp));
        $start_date_only = strtotime(date('Y-m-d', $activity_start));
        $end_date_only = strtotime(date('Y-m-d', $activity_end));
        
        error_log("仅日期比较: 活动开始=" . date('Y-m-d', $start_date_only) . 
                 ", 活动结束=" . date('Y-m-d', $end_date_only) . 
                 ", 选择日期=" . date('Y-m-d', $visit_date_only));
        
        if ($visit_date_only < $start_date_only || $visit_date_only > $end_date_only) {
            sendResponse(400, ['code' => 400, 'message' => '所选日期不在活动时间范围内']);
            return;
        }
        
        // 计算总费用
        $total_fee = $activity['price'] * $count;
        
        // 生成报名编号（限制在20个字符以内）
        // 原逻辑：$booking_code = 'ACT' . date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
        // 修改为更短的形式
        $booking_code = 'A' . date('ymd') . substr(microtime(), 2, 6) . mt_rand(10, 99);
        // 确保长度不超过20
        $booking_code = substr($booking_code, 0, 20);
        
        // 插入报名数据
        $sql = "INSERT INTO activity_registrations (
                    booking_code, activity_id, user_id, name, phone, id_card,
                    email, count, visit_date, remark, total_fee, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('siissssssdi', $booking_code, $activity_id, $user_id, $name, $phone, 
                          $id_card, $email, $count, $visit_date, $remark, $total_fee);
        $stmt->execute();
        
        if ($stmt->affected_rows <= 0) {
            sendResponse(500, ['code' => 500, 'message' => '报名失败，请稍后重试']);
            return;
        }
        
        $registration_id = mysqli_insert_id($conn);
        
        // 返回成功结果
        sendResponse(200, [
            'code' => 200,
            'message' => '报名成功',
            'data' => [
                'id' => $registration_id,
                'bookingCode' => $booking_code,
                'activityName' => $activity['name'],
                'totalFee' => $total_fee
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('活动报名异常: ' . $e->getMessage());
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 取消活动报名
 */
function cancelRegistration() {
    global $conn;
    
    try {
        error_log("开始执行cancelRegistration函数");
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
        error_log("用户ID: " . $user_id);
        
        // 获取POST数据 - 直接解析原始请求体
        $input_raw = file_get_contents('php://input');
        error_log("取消报名原始数据: " . $input_raw);
        
        // 解析JSON数据
        $input = json_decode($input_raw, true);
        error_log("解析后的JSON数据: " . print_r($input, true));
        
        // 尝试多种方式获取bookingCode
        $booking_code = null;
        
        // 方法1: 从JSON解析的数据获取
        if (is_array($input) && isset($input['bookingCode'])) {
            $booking_code = $input['bookingCode'];
            error_log("从JSON获取到bookingCode: " . $booking_code);
        } 
        // 方法2: 尝试直接从POST数据获取
        else if (isset($_POST['bookingCode'])) {
            $booking_code = $_POST['bookingCode'];
            error_log("从POST获取到bookingCode: " . $booking_code);
        }
        // 方法3: 尝试解析原始输入是否直接就是编号
        else if (strlen($input_raw) > 0 && strlen($input_raw) < 30) {
            $booking_code = trim(str_replace(['"', "'"], '', $input_raw));
            error_log("将原始输入当作bookingCode: " . $booking_code);
        }
        
        // 检查bookingCode是否有效
        if (empty($booking_code)) {
            error_log("未找到有效的bookingCode参数");
            sendResponse(400, ['code' => 400, 'message' => '参数错误，缺少必填字段bookingCode']);
            return;
        }
        
        error_log("使用的bookingCode: " . $booking_code);
        
        // 查询报名信息
        $sql = "SELECT * FROM activity_registrations WHERE booking_code = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $booking_code, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("未找到对应的报名记录: bookingCode=" . $booking_code . ", user_id=" . $user_id);
            sendResponse(404, ['code' => 404, 'message' => '报名记录不存在']);
            return;
        }
        
        $registration = $result->fetch_assoc();
        error_log("找到报名记录: " . print_r($registration, true));
        
        if ($registration['status'] != 1) {
            error_log("报名状态不允许取消: status=" . $registration['status']);
            sendResponse(400, ['code' => 400, 'message' => '该报名已取消或无法取消']);
            return;
        }
        
        // 检查是否在活动开始前24小时内
        $visit_date = $registration['visit_date'];
        $visit_timestamp = strtotime($visit_date);
        $now = time();
        
        if ($visit_timestamp - $now < 24 * 3600) {
            error_log("活动即将开始，不允许取消: visit_date=" . $visit_date);
            sendResponse(400, ['code' => 400, 'message' => '活动开始前24小时内不能取消报名']);
            return;
        }
        
        // 更新报名状态为已取消
        $update_sql = "UPDATE activity_registrations SET status = 0, updated_at = NOW() WHERE booking_code = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param('s', $booking_code);
        $update_stmt->execute();
        
        if ($update_stmt->affected_rows <= 0) {
            error_log("数据库更新失败: affected_rows=" . $update_stmt->affected_rows);
            sendResponse(500, ['code' => 500, 'message' => '取消报名失败，请稍后重试']);
            return;
        }
        
        error_log("成功取消报名: bookingCode=" . $booking_code);
        sendResponse(200, [
            'code' => 200,
            'message' => '取消报名成功',
            'data' => [
                'bookingCode' => $booking_code,
                'status' => 0
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("取消报名发生异常: " . $e->getMessage());
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取状态文本
 * @param int $status 状态码
 * @return string 状态文本
 */
function getStatusText($status) {
    switch ($status) {
        case 0:
            return '已取消';
        case 1:
            return '已报名';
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