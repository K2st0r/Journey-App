<?php
/**
 * 商品分类API接口
 * 用于处理商品分类相关请求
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
$category_id = null;

// 检查路径是否包含分类ID
if(count($path_parts) > 3 && $path_parts[2] === 'categories' && is_numeric($path_parts[3])) {
    $category_id = intval($path_parts[3]);
}

// 处理不同的请求方法
switch ($method) {
    case 'GET':
        if ($category_id) {
            // 获取单个分类详情
            getCategoryDetail($category_id);
        } else {
            // 获取分类列表
            getCategories();
        }
        break;
    default:
        // 不支持的请求方法
        sendResponse(405, '不支持的请求方法');
        break;
}

/**
 * 获取商品分类列表
 */
function getCategories() {
    global $conn;
    
    try {
        // 查询启用状态的分类
        $sql = "SELECT id, name, image, sort FROM category WHERE status = 1 ORDER BY sort DESC, id ASC";
        $result = $conn->query($sql);
        
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        
        // 返回结果
        $response_data = [
            'code' => 200,
            'message' => '获取商品分类成功',
            'data' => $categories
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
}

/**
 * 获取单个分类详情
 */
function getCategoryDetail($id) {
    global $conn;
    
    try {
        // 查询分类信息
        $sql = "SELECT id, name, image FROM category WHERE id = ? AND status = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            sendResponse(404, ['code' => 404, 'message' => '分类不存在']);
            return;
        }
        
        $category = $result->fetch_assoc();
        
        // 添加一个空的description字段，保持API响应格式一致
        $category['description'] = '';
        
        // 查询该分类下的商品数量
        $count_sql = "SELECT COUNT(*) as product_count FROM product WHERE category_id = ? AND status = 1";
        $stmt = $conn->prepare($count_sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $product_count = $count_result->fetch_assoc()['product_count'];
        
        $category['product_count'] = $product_count;
        
        // 返回结果
        $response_data = [
            'code' => 200,
            'message' => '获取分类详情成功',
            'data' => $category
        ];
        
        sendResponse(200, $response_data);
        
    } catch (Exception $e) {
        sendResponse(500, ['code' => 500, 'message' => '服务器错误：' . $e->getMessage()]);
    }
} 