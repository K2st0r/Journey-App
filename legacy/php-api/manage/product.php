<?php
/**
 * 商品API接口
 * 用于处理商品相关请求
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    // 输出错误信息
    logMessage('ERROR', '数据库连接失败', [
        'error' => mysqli_connect_error()
    ]);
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
$product_id = null;

// 检查路径是否包含商品ID
if(count($path_parts) > 3 && $path_parts[2] === 'products' && is_numeric($path_parts[3])) {
    $product_id = intval($path_parts[3]);
}

// 处理不同的请求方法
switch ($method) {
    case 'GET':
        if ($product_id) {
            // 获取单个商品详情
            getProductDetail($product_id);
        } else {
            // 获取商品列表
            getProducts();
        }
        break;
    default:
        // 不支持的请求方法
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取商品列表
 */
function getProducts() {
    global $conn;
    
    try {
        // 获取查询参数
        $category_id = isset($_GET['categoryId']) ? intval($_GET['categoryId']) : 0;
        $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $page_size = isset($_GET['pageSize']) ? intval($_GET['pageSize']) : 10;
        $featured = isset($_GET['featured']) ? intval($_GET['featured']) : 0;
        $type = isset($_GET['type']) ? $_GET['type'] : ''; // hot, new, feature
        
        // 计算偏移量
        $offset = ($page - 1) * $page_size;
        
        // 构建SQL WHERE条件
        $where_conditions = ["status = 1"]; // 只查询上架的商品
        $params = [];
        
        if ($category_id > 0) {
            $where_conditions[] = "category_id = ?";
            $params[] = $category_id;
        }
        
        if ($keyword) {
            $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }
        
        // 特定类型的商品查询
        switch($type) {
            case 'hot':
                $order_by = "sales DESC"; // 热门商品按销量排序
                break;
            case 'new':
                $order_by = "create_time DESC"; // 新品按创建时间排序
                break;
            case 'feature':
                $where_conditions[] = "is_featured = 1"; // 特色商品需要标记
                $order_by = "sort_order DESC, id DESC";
                break;
            default:
                $order_by = "sort_order DESC, id DESC"; // 默认排序
        }
        
        // 构建WHERE子句
        $where_clause = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";
        
        // 计算总记录数
        $count_sql = "SELECT COUNT(*) as total FROM product $where_clause";
        $stmt = $conn->prepare($count_sql);
        
        // 绑定参数
        if (count($params) > 0) {
            $types = str_repeat('s', count($params)); // 假设所有参数都是字符串
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        // 查询商品列表
        $sql = "SELECT id, name, price, original_price, sales, image, description, rating 
                FROM product 
                $where_clause
                ORDER BY $order_by 
                LIMIT ?, ?";
                
        $stmt = $conn->prepare($sql);
        
        // 添加LIMIT参数
        $params[] = $offset;
        $params[] = $page_size;
        
        // 绑定参数
        if (count($params) > 0) {
            $types = str_repeat('s', count($params) - 2) . 'ii'; // 最后两个参数是整数
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        // 返回结果
        $response_data = [
            'code' => 200,
            'message' => '获取商品列表成功',
            'data' => [
                'list' => $products,
                'page' => $page,
                'pageSize' => $page_size,
                'total' => $total,
                'totalPages' => ceil($total / $page_size)
            ]
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取单个商品详情
 */
function getProductDetail($id) {
    global $conn;
    
    try {
        // 查询商品基本信息
        $sql = "SELECT id, name, category_id, price, original_price, stock, sales, 
                       image, images, description, details, rating 
                FROM product 
                WHERE id = ? AND status = 1";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '商品不存在']);
            return;
        }
        
        $product = $result->fetch_assoc();
        
        // 处理商品图片
        if ($product['images']) {
            $product['imageList'] = json_decode($product['images'], true);
        } else {
            $product['imageList'] = [$product['image']];
        }
        
        // 查询商品分类信息
        $category_sql = "SELECT id, name FROM category WHERE id = ?";
        $stmt = $conn->prepare($category_sql);
        $stmt->bind_param('i', $product['category_id']);
        $stmt->execute();
        $category_result = $stmt->get_result();
        $category = $category_result->fetch_assoc();
        
        $product['category'] = $category;
        
        // 返回结果
        $response_data = [
            'code' => 200,
            'message' => '获取商品详情成功',
            'data' => $product
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
} 