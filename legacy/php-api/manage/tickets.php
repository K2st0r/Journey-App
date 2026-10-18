<?php
/**
 * 门票管理API
 * 处理门票相关的CRUD操作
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
// 移除前缀路径段
$prefixSegments = ['api', 'manage', 'tickets'];
foreach ($prefixSegments as $segment) {
    if (in_array($segment, $pathSegments)) {
        $index = array_search($segment, $pathSegments);
        if ($index !== false) {
            array_splice($pathSegments, 0, $index + 1);
            break;
        }
    }
}

// 根据请求方法和参数处理不同的操作
switch ($method) {
    case 'GET':
        // 检查是否是请求分类列表
        if (isset($_GET['category_request']) || (isset($pathSegments[0]) && $pathSegments[0] === 'categories')) {
            getTicketCategories();
        } 
        // 检查是否是获取单个门票详情
        else if (isset($_GET['id'])) {
            getTicketDetail($_GET['id']);
        } 
        // 默认获取门票列表
        else {
            getTicketList($params);
        }
        break;
        
    case 'POST':
        // 添加新门票
        addTicket($params);
        break;
        
    case 'PUT':
        // 更新门票信息
        updateTicket($params);
        break;
        
    case 'DELETE':
        // 删除门票
        if (!isset($_GET['id'])) {
            jsonResponse(400, '缺少门票ID参数');
        }
        deleteTicket($_GET['id']);
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 获取门票分类列表
 */
function getTicketCategories() {
    global $conn;
    
    try {
        // 查询所有分类
        $sql = "SELECT id, name, type, sort_order FROM ticket_category ORDER BY sort_order ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '获取门票分类成功', $categories);
    } catch (PDOException $e) {
        jsonResponse(500, '获取门票分类失败：' . $e->getMessage());
    }
}

/**
 * 获取门票列表
 * @param array $params 请求参数
 */
function getTicketList($params) {
    global $conn;
    
    try {
        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 筛选条件
        $where = [];
        $bindParams = [];
        
        // 分类过滤
        if (isset($params['category_id']) && $params['category_id'] > 0) {
            $where[] = 't.category_id = :category_id';
            $bindParams[':category_id'] = $params['category_id'];
        }
        
        // 关键词搜索
        if (isset($params['keyword']) && !empty($params['keyword'])) {
            $keyword = '%' . $params['keyword'] . '%';
            $where[] = '(t.name LIKE :keyword OR t.description LIKE :keyword_desc)';
            $bindParams[':keyword'] = $keyword;
            $bindParams[':keyword_desc'] = $keyword;
        }
        
        // 状态筛选 (默认只显示在售的门票)
        if (!isset($params['show_all']) || !$params['show_all']) {
            $where[] = 't.status = 1';
        }
        
        // 构建WHERE子句
        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }
        
        // 构建查询
        $sql = "SELECT t.*, c.name as category_name, c.type as category_type 
                FROM tickets t 
                LEFT JOIN ticket_category c ON t.category_id = c.id 
                $whereClause 
                ORDER BY t.id ASC 
                LIMIT :offset, :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        
        // 绑定其他参数
        foreach ($bindParams as $key => $value) {
            if (strpos($key, 'keyword') !== false) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 获取总记录数
        $countSql = "SELECT COUNT(*) FROM tickets t LEFT JOIN ticket_category c ON t.category_id = c.id $whereClause";
        $countStmt = $conn->prepare($countSql);
        
        // 绑定参数
        foreach ($bindParams as $key => $value) {
            if (strpos($key, 'keyword') !== false) {
                $countStmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $countStmt->bindValue($key, $value);
            }
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 计算总页数
        $totalPages = ceil($total / $pageSize);
        
        jsonResponse(200, '获取门票列表成功', [
            'tickets' => $tickets,  // 保持原有字段，兼容现有功能
            'list' => $tickets,  // 同时添加list字段，支持搜索功能
            'total' => $total,  // 添加到根级别，匹配前端期望
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取门票列表失败：' . $e->getMessage());
    }
}

/**
 * 获取门票详情
 * @param int $id 门票ID
 */
function getTicketDetail($id) {
    global $conn;
    
    try {
        // 查询门票详情
        $sql = "SELECT t.*, c.name as category_name, c.type as category_type 
                FROM tickets t 
                LEFT JOIN ticket_category c ON t.category_id = c.id 
                WHERE t.id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$ticket) {
            jsonResponse(404, '门票不存在');
        }
        
        jsonResponse(200, '获取门票详情成功', $ticket);
    } catch (PDOException $e) {
        jsonResponse(500, '获取门票详情失败：' . $e->getMessage());
    }
}

/**
 * 添加新门票
 * @param array $params 门票数据
 */
function addTicket($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['name']) || !isset($params['price'])) {
        jsonResponse(400, '缺少必填字段：name, price');
    }
    
    try {
        // 插入门票数据
        $sql = "INSERT INTO tickets (
                    name, category_id, price, description, stock, daily_limit, 
                    status, badge, is_vip, is_discount, is_holiday, 
                    start_date, end_date
                ) VALUES (
                    :name, :category_id, :price, :description, :stock, :daily_limit, 
                    :status, :badge, :is_vip, :is_discount, :is_holiday, 
                    :start_date, :end_date
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':name', $params['name']);
        $stmt->bindParam(':category_id', $params['category_id']);
        $stmt->bindParam(':price', $params['price']);
        $stmt->bindParam(':description', $params['description']);
        $stmt->bindParam(':stock', $params['stock'] ?? 0);
        $stmt->bindParam(':daily_limit', $params['daily_limit'] ?? 0);
        $stmt->bindParam(':status', $params['status'] ?? 1);
        $stmt->bindParam(':badge', $params['badge'] ?? null);
        $stmt->bindParam(':is_vip', $params['is_vip'] ?? 0);
        $stmt->bindParam(':is_discount', $params['is_discount'] ?? 0);
        $stmt->bindParam(':is_holiday', $params['is_holiday'] ?? 0);
        $stmt->bindParam(':start_date', $params['start_date'] ?? null);
        $stmt->bindParam(':end_date', $params['end_date'] ?? null);
        
        $stmt->execute();
        $ticketId = $conn->lastInsertId();
        
        jsonResponse(201, '添加门票成功', ['id' => $ticketId]);
    } catch (PDOException $e) {
        jsonResponse(500, '添加门票失败：' . $e->getMessage());
    }
}

/**
 * 更新门票信息
 * @param array $params 门票数据
 */
function updateTicket($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['id'])) {
        jsonResponse(400, '缺少门票ID');
    }
    
    try {
        // 检查门票是否存在
        $checkSql = "SELECT id FROM tickets WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $params['id'], PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '门票不存在');
        }
        
        // 构建更新语句
        $updateFields = [];
        $bindParams = [':id' => $params['id']];
        
        // 定义可更新字段
        $allowedFields = [
            'name', 'category_id', 'price', 'description', 'stock', 'daily_limit',
            'status', 'badge', 'is_vip', 'is_discount', 'is_holiday',
            'start_date', 'end_date'
        ];
        
        // 添加字段
        foreach ($allowedFields as $field) {
            if (isset($params[$field])) {
                $updateFields[] = "$field = :$field";
                $bindParams[":$field"] = $params[$field];
            }
        }
        
        // 如果没有要更新的字段，返回成功
        if (empty($updateFields)) {
            jsonResponse(200, '没有字段需要更新');
        }
        
        // 更新门票数据
        $sql = "UPDATE tickets SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        foreach ($bindParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        jsonResponse(200, '更新门票成功', ['id' => $params['id']]);
    } catch (PDOException $e) {
        jsonResponse(500, '更新门票失败：' . $e->getMessage());
    }
}

/**
 * 删除门票
 * @param int $id 门票ID
 */
function deleteTicket($id) {
    global $conn;
    
    try {
        // 检查门票是否存在
        $checkSql = "SELECT id FROM tickets WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '门票不存在');
        }
        
        // 删除门票
        $sql = "DELETE FROM tickets WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        jsonResponse(200, '删除门票成功');
    } catch (PDOException $e) {
        jsonResponse(500, '删除门票失败：' . $e->getMessage());
    }
} 