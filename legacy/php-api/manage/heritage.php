<?php
/**
 * 文物管理API
 * 处理文物相关的CRUD操作
 */

// 引入配置和数据库连接
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 创建数据库连接
$conn = getDbConnection();

// 解析请求URL路径
$requestUri = $_SERVER['REQUEST_URI'];
$pathSegments = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));
// 移除前缀路径段
$prefixSegments = ['api', 'manage', 'heritage'];
foreach ($prefixSegments as $segment) {
    if (in_array($segment, $pathSegments)) {
        $index = array_search($segment, $pathSegments);
        if ($index !== false) {
            array_splice($pathSegments, 0, $index + 1);
            break;
        }
    }
}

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

// 根据请求方法和参数处理不同的操作
switch ($method) {
    case 'GET':
        // 检查是否是请求分类列表
        if (isset($_GET['category_request']) || (isset($pathSegments[2]) && $pathSegments[2] === 'categories')) {
            getHeritageCategories();
        } 
        // 检查是否是获取同一地区的文物
        else if (isset($pathSegments[2]) && $pathSegments[2] === 'nearby') {
            getNearbyHeritages($_GET);
        }
        // 检查是否是获取同一分类的相关文物
        else if (isset($pathSegments[2]) && $pathSegments[2] === 'related') {
            getRelatedHeritages($_GET);
        }
        // 检查是否是获取单个文物详情
        else if (isset($_GET['id'])) {
            getHeritageDetail($_GET['id']);
        } 
        // 默认获取文物列表
        else {
            getHeritageList($params);
        }
        break;
        
    case 'POST':
        // 添加新文物
        addHeritage($params);
        break;
        
    case 'PUT':
        // 更新文物信息
        updateHeritage($params);
        break;
        
    case 'DELETE':
        // 删除文物
        if (!isset($_GET['id'])) {
            jsonResponse(400, '缺少文物ID参数');
        }
        deleteHeritage($_GET['id']);
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 获取文物分类列表
 */
function getHeritageCategories() {
    global $conn;
    
    try {
        // 查询所有分类
        $sql = "SELECT id, name, count, sort_order FROM heritage_category ORDER BY sort_order ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 更新每个分类的文物数量
        $countSql = "SELECT category_id, COUNT(*) as count FROM heritage GROUP BY category_id";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute();
        $counts = $countStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // 计算总文物数量
        $totalSql = "SELECT COUNT(*) as total FROM heritage";
        $totalStmt = $conn->prepare($totalSql);
        $totalStmt->execute();
        $totalCount = $totalStmt->fetchColumn();
        
        // 更新分类数量
        foreach ($categories as &$category) {
            if ($category['name'] === '全部') {
                $category['count'] = $totalCount;
            } else if (isset($counts[$category['id']])) {
                $category['count'] = $counts[$category['id']];
            } else {
                $category['count'] = 0;
            }
        }
        
        jsonResponse(200, '获取文物分类成功', ['categories' => $categories]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取文物分类失败：' . $e->getMessage());
    }
}

/**
 * 获取文物列表
 * @param array $params 请求参数
 */
function getHeritageList($params) {
    global $conn;
    
    try {
        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 分类过滤
        $categoryFilter = '';
        $categoryParams = [];
        if (isset($params['category_id']) && $params['category_id'] > 0) {
            $categoryFilter = 'WHERE h.category_id = :category_id';
            $categoryParams = [':category_id' => $params['category_id']];
        }
        
        // 搜索关键词
        if (isset($params['keyword']) && !empty($params['keyword'])) {
            $keyword = '%' . $params['keyword'] . '%';
            $categoryFilter = $categoryFilter ? $categoryFilter . ' AND ' : 'WHERE ';
            $categoryFilter .= '(h.name LIKE :keyword OR h.period LIKE :keyword OR h.description LIKE :keyword OR h.location LIKE :keyword)';
            $categoryParams[':keyword'] = $keyword;
        }
        
        // 构建查询
        $sql = "SELECT h.*, c.name as category_name 
                FROM heritage h 
                LEFT JOIN heritage_category c ON h.category_id = c.id 
                $categoryFilter 
                ORDER BY h.id DESC 
                LIMIT :offset, :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        
        // 绑定其他参数
        foreach ($categoryParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $heritages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 处理JSON字段
        foreach ($heritages as &$heritage) {
            if (isset($heritage['images']) && !empty($heritage['images'])) {
                $heritage['images'] = json_decode($heritage['images']);
            }
            if (isset($heritage['tags']) && !empty($heritage['tags'])) {
                $heritage['tags'] = json_decode($heritage['tags']);
            }
            if (isset($heritage['coordinates']) && !empty($heritage['coordinates'])) {
                $heritage['coordinates'] = json_decode($heritage['coordinates']);
            }
        }
        
        // 获取总记录数
        $countSql = "SELECT COUNT(*) FROM heritage h $categoryFilter";
        $countStmt = $conn->prepare($countSql);
        
        // 绑定参数
        foreach ($categoryParams as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 计算总页数
        $totalPages = ceil($total / $pageSize);
        
        jsonResponse(200, '获取文物列表成功', [
            'heritages' => $heritages,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取文物列表失败：' . $e->getMessage());
    }
}

/**
 * 获取文物详情
 * @param int $id 文物ID
 */
function getHeritageDetail($id) {
    global $conn;
    
    try {
        // 查询文物详情
        $sql = "SELECT h.*, c.name as category_name 
                FROM heritage h 
                LEFT JOIN heritage_category c ON h.category_id = c.id 
                WHERE h.id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $heritage = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$heritage) {
            jsonResponse(404, '文物不存在');
        }
        
        // 处理JSON字段
        if (isset($heritage['images']) && !empty($heritage['images'])) {
            $heritage['images'] = json_decode($heritage['images']);
        }
        if (isset($heritage['tags']) && !empty($heritage['tags'])) {
            $heritage['tags'] = json_decode($heritage['tags']);
        }
        if (isset($heritage['coordinates']) && !empty($heritage['coordinates'])) {
            $heritage['coordinates'] = json_decode($heritage['coordinates']);
        }
        
        // 更新浏览次数
        $updateSql = "UPDATE heritage SET view_count = view_count + 1 WHERE id = :id";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $updateStmt->execute();
        
        // 获取相关文物（同分类的其他文物）
        $relatedSql = "SELECT id, name, image, period, location 
                      FROM heritage 
                      WHERE category_id = :category_id AND id != :id 
                      ORDER BY RAND() 
                      LIMIT 4";
        
        $relatedStmt = $conn->prepare($relatedSql);
        $relatedStmt->bindParam(':category_id', $heritage['category_id'], PDO::PARAM_INT);
        $relatedStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $relatedStmt->execute();
        
        $relatedHeritages = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '获取文物详情成功', [
            'heritage' => $heritage,
            'related_heritages' => $relatedHeritages
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取文物详情失败：' . $e->getMessage());
    }
}

/**
 * 添加新文物
 * @param array $params 文物数据
 */
function addHeritage($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['name']) || empty($params['image']) || empty($params['category_id'])) {
        jsonResponse(400, '缺少必填字段：name, image, category_id');
    }
    
    try {
        // 处理JSON字段
        $images = isset($params['images']) ? json_encode($params['images']) : null;
        $tags = isset($params['tags']) ? json_encode($params['tags']) : null;
        $coordinates = isset($params['coordinates']) ? json_encode($params['coordinates']) : null;
        
        // 插入文物数据
        $sql = "INSERT INTO heritage (
                    name, image, images, period, description, location, category_id, tags,
                    rating, historical_value, artistic_value, preservation_state,
                    is_new, is_featured, coordinates
                ) VALUES (
                    :name, :image, :images, :period, :description, :location, :category_id, :tags,
                    :rating, :historical_value, :artistic_value, :preservation_state,
                    :is_new, :is_featured, :coordinates
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':name', $params['name']);
        $stmt->bindParam(':image', $params['image']);
        $stmt->bindParam(':images', $images);
        $stmt->bindParam(':period', $params['period']);
        $stmt->bindParam(':description', $params['description']);
        $stmt->bindParam(':location', $params['location']);
        $stmt->bindParam(':category_id', $params['category_id']);
        $stmt->bindParam(':tags', $tags);
        $stmt->bindParam(':rating', $params['rating'] ?? 4.5);
        $stmt->bindParam(':historical_value', $params['historical_value'] ?? 4.0);
        $stmt->bindParam(':artistic_value', $params['artistic_value'] ?? 4.0);
        $stmt->bindParam(':preservation_state', $params['preservation_state'] ?? 4.0);
        $stmt->bindParam(':is_new', $params['is_new'] ?? 0);
        $stmt->bindParam(':is_featured', $params['is_featured'] ?? 0);
        $stmt->bindParam(':coordinates', $coordinates);
        
        $stmt->execute();
        $heritageId = $conn->lastInsertId();
        
        jsonResponse(201, '添加文物成功', ['id' => $heritageId]);
    } catch (PDOException $e) {
        jsonResponse(500, '添加文物失败：' . $e->getMessage());
    }
}

/**
 * 更新文物信息
 * @param array $params 文物数据
 */
function updateHeritage($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['id'])) {
        jsonResponse(400, '缺少文物ID');
    }
    
    try {
        // 检查文物是否存在
        $checkSql = "SELECT id FROM heritage WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $params['id'], PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '文物不存在');
        }
        
        // 处理JSON字段
        $images = isset($params['images']) ? json_encode($params['images']) : null;
        $tags = isset($params['tags']) ? json_encode($params['tags']) : null;
        $coordinates = isset($params['coordinates']) ? json_encode($params['coordinates']) : null;
        
        // 构建更新语句
        $updateFields = [];
        $bindParams = [':id' => $params['id']];
        
        // 定义可更新字段
        $allowedFields = [
            'name', 'image', 'period', 'description', 'location', 'category_id',
            'rating', 'historical_value', 'artistic_value', 'preservation_state',
            'is_new', 'is_featured'
        ];
        
        // 添加普通字段
        foreach ($allowedFields as $field) {
            if (isset($params[$field])) {
                $updateFields[] = "$field = :$field";
                $bindParams[":$field"] = $params[$field];
            }
        }
        
        // 添加JSON字段
        if (isset($params['images'])) {
            $updateFields[] = "images = :images";
            $bindParams[':images'] = $images;
        }
        
        if (isset($params['tags'])) {
            $updateFields[] = "tags = :tags";
            $bindParams[':tags'] = $tags;
        }
        
        if (isset($params['coordinates'])) {
            $updateFields[] = "coordinates = :coordinates";
            $bindParams[':coordinates'] = $coordinates;
        }
        
        // 如果没有要更新的字段，返回成功
        if (empty($updateFields)) {
            jsonResponse(200, '没有字段需要更新');
        }
        
        // 更新文物数据
        $sql = "UPDATE heritage SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        foreach ($bindParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        jsonResponse(200, '更新文物成功', ['id' => $params['id']]);
    } catch (PDOException $e) {
        jsonResponse(500, '更新文物失败：' . $e->getMessage());
    }
}

/**
 * 删除文物
 * @param int $id 文物ID
 */
function deleteHeritage($id) {
    global $conn;
    
    try {
        // 检查文物是否存在
        $checkSql = "SELECT id FROM heritage WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, '文物不存在');
        }
        
        // 删除文物
        $sql = "DELETE FROM heritage WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        jsonResponse(200, '删除文物成功');
    } catch (PDOException $e) {
        jsonResponse(500, '删除文物失败：' . $e->getMessage());
    }
}

/**
 * 获取同一地区的文物列表
 * @param array $params 请求参数
 */
function getNearbyHeritages($params) {
    global $conn;
    
    try {
        // 检查必要参数
        if (!isset($params['location']) || empty($params['location'])) {
            jsonResponse(400, '缺少位置参数');
            return;
        }
        
        $location = $params['location'];
        // 如果需要分割地区名称，仅使用第一部分（如"山西太原" -> "山西"）
        $locationParts = explode(' ', $location);
        $mainLocation = $locationParts[0];
        
        // 如果提供了当前文物ID，需要排除该文物
        $currentId = isset($params['current_id']) ? intval($params['current_id']) : 0;
        
        // 限制返回数量
        $limit = isset($params['limit']) ? intval($params['limit']) : 4;
        
        // 查询同一地区的其他文物
        $sql = "SELECT h.id, h.name, h.image, h.period, h.location 
                FROM heritage h 
                WHERE h.location LIKE :location AND h.id != :current_id 
                ORDER BY h.id DESC 
                LIMIT :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':location', '%' . $mainLocation . '%', PDO::PARAM_STR);
        $stmt->bindValue(':current_id', $currentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $nearbyHeritages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 返回结果
        jsonResponse(200, '获取同区域文物成功', $nearbyHeritages);
    } catch (PDOException $e) {
        jsonResponse(500, '获取同区域文物失败: ' . $e->getMessage());
    }
}

/**
 * 获取同一分类的相关文物列表
 * @param array $params 请求参数
 */
function getRelatedHeritages($params) {
    global $conn;
    
    try {
        // 检查必要参数
        if (!isset($params['category']) || empty($params['category'])) {
            jsonResponse(400, '缺少分类参数');
            return;
        }
        
        $category = $params['category'];
        
        // 如果提供了当前文物ID，需要排除该文物
        $currentId = isset($params['current_id']) ? intval($params['current_id']) : 0;
        
        // 限制返回数量
        $limit = isset($params['limit']) ? intval($params['limit']) : 4;
        
        // 判断category是数字ID还是分类名称
        if (is_numeric($category)) {
            // 按分类ID查询
            $sql = "SELECT h.id, h.name, h.image, h.period, h.location, c.name as category_name 
                    FROM heritage h 
                    LEFT JOIN heritage_category c ON h.category_id = c.id 
                    WHERE h.category_id = :category_id AND h.id != :current_id 
                    ORDER BY h.id DESC 
                    LIMIT :limit";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_id', intval($category), PDO::PARAM_INT);
        } else {
            // 按分类名称查询
            $sql = "SELECT h.id, h.name, h.image, h.period, h.location, c.name as category_name 
                    FROM heritage h 
                    LEFT JOIN heritage_category c ON h.category_id = c.id 
                    WHERE c.name = :category_name AND h.id != :current_id 
                    ORDER BY h.id DESC 
                    LIMIT :limit";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_name', $category, PDO::PARAM_STR);
        }
        
        $stmt->bindValue(':current_id', $currentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $relatedHeritages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 返回结果
        jsonResponse(200, '获取相关文物成功', $relatedHeritages);
    } catch (PDOException $e) {
        jsonResponse(500, '获取相关文物失败: ' . $e->getMessage());
    }
} 