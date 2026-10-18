<?php
/**
 * AR体验管理API
 * 处理AR体验相关的CRUD操作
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
$prefixSegments = ['api', 'manage', 'ar_experiences'];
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
        if (isset($_GET['category_request']) || (isset($pathSegments[0]) && $pathSegments[0] === 'categories')) {
            getARCategories();
        }
        // 检查是否是获取统计信息
        else if (isset($pathSegments[0]) && $pathSegments[0] === 'stats') {
            getARStats($_GET);
        }
        // 检查是否是获取单个AR体验详情
        else if (isset($_GET['id'])) {
            getARExperienceDetail($_GET['id']);
        } 
        // 默认获取AR体验列表
        else {
            getARExperiencesList($params);
        }
        break;
        
    case 'POST':
        // 添加新AR体验
        addARExperience($params);
        break;
        
    case 'PUT':
        // 更新AR体验信息
        updateARExperience($params);
        break;
        
    case 'DELETE':
        // 删除AR体验
        if (!isset($_GET['id'])) {
            jsonResponse(400, '缺少AR体验ID参数');
        }
        deleteARExperience($_GET['id']);
        break;
        
    default:
        jsonResponse(405, '不支持的请求方法');
}

/**
 * 获取AR体验分类列表
 */
function getARCategories() {
    global $conn;
    
    try {
        // 查询所有分类
        $sql = "SELECT id, name, description, icon, color, sort_order FROM ar_categories WHERE status = 1 ORDER BY sort_order DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 更新每个分类的AR体验数量
        $countSql = "SELECT category, COUNT(*) as count FROM ar_experiences WHERE status = 1 GROUP BY category";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute();
        $counts = $countStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // 计算总AR体验数量
        $totalSql = "SELECT COUNT(*) as total FROM ar_experiences WHERE status = 1";
        $totalStmt = $conn->prepare($totalSql);
        $totalStmt->execute();
        $totalCount = $totalStmt->fetchColumn();
        
        // 添加总数分类
        array_unshift($categories, [
            'id' => 0,
            'name' => '全部',
            'description' => '所有AR体验',
            'icon' => '🌟',
            'color' => '#5DAE9E',
            'sort_order' => 999,
            'count' => $totalCount
        ]);
        
        // 更新分类数量
        foreach ($categories as &$category) {
            if ($category['name'] !== '全部') {
                $category['count'] = isset($counts[$category['name']]) ? $counts[$category['name']] : 0;
            }
        }
        
        jsonResponse(200, '获取AR体验分类成功', ['categories' => $categories]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取AR体验分类失败：' . $e->getMessage());
    }
}

/**
 * 获取AR体验列表
 * @param array $params 请求参数
 */
function getARExperiencesList($params) {
    global $conn;
    
    try {
        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['page_size']) ? intval($params['page_size']) : 10;
        $offset = ($page - 1) * $pageSize;
        
        // 分类过滤
        $categoryFilter = '';
        $categoryParams = [];
        if (isset($params['category']) && !empty($params['category']) && $params['category'] !== '全部') {
            $categoryFilter = 'WHERE category = :category';
            $categoryParams = [':category' => $params['category']];
        } else {
            $categoryFilter = 'WHERE status = 1';
        }
        
        // 搜索关键词
        if (isset($params['keyword']) && !empty($params['keyword'])) {
            $keyword = '%' . $params['keyword'] . '%';
            $categoryFilter .= $categoryFilter ? ' AND ' : 'WHERE ';
            $categoryFilter .= '(title LIKE :keyword OR description LIKE :keyword OR tag LIKE :keyword)';
            $categoryParams[':keyword'] = $keyword;
        }
        
        // 构建查询
        $sql = "SELECT * FROM ar_experiences 
                $categoryFilter 
                ORDER BY is_featured DESC, sort_order DESC, id DESC 
                LIMIT :offset, :limit";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $pageSize, PDO::PARAM_INT);
        
        // 绑定其他参数
        foreach ($categoryParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $experiences = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 获取总记录数
        $countSql = "SELECT COUNT(*) FROM ar_experiences $categoryFilter";
        $countStmt = $conn->prepare($countSql);
        
        // 绑定参数
        foreach ($categoryParams as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // 计算总页数
        $totalPages = ceil($total / $pageSize);
        
        jsonResponse(200, '获取AR体验列表成功', [
            'experiences' => $experiences,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取AR体验列表失败：' . $e->getMessage());
    }
}

/**
 * 获取AR体验详情
 * @param int $id AR体验ID
 */
function getARExperienceDetail($id) {
    global $conn;
    
    try {
        // 查询AR体验详情
        $sql = "SELECT * FROM ar_experiences WHERE id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $experience = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$experience) {
            jsonResponse(404, 'AR体验不存在');
        }
        
        // 更新浏览次数
        $updateSql = "UPDATE ar_experiences SET view_count = view_count + 1 WHERE id = :id";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $updateStmt->execute();
        
        // 获取相关AR体验（同分类的其他体验）
        $relatedSql = "SELECT id, title, image, category, rating 
                      FROM ar_experiences 
                      WHERE category = :category AND id != :id AND status = 1
                      ORDER BY is_featured DESC, rating DESC
                      LIMIT 4";
        
        $relatedStmt = $conn->prepare($relatedSql);
        $relatedStmt->bindParam(':category', $experience['category']);
        $relatedStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $relatedStmt->execute();
        
        $relatedExperiences = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '获取AR体验详情成功', [
            'experience' => $experience,
            'related_experiences' => $relatedExperiences
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取AR体验详情失败：' . $e->getMessage());
    }
}

/**
 * 获取AR体验统计信息
 * @param array $params 请求参数
 */
function getARStats($params) {
    global $conn;
    
    try {
        // 获取总体统计
        $statsSql = "SELECT 
                        COUNT(*) as total_experiences,
                        SUM(view_count) as total_views,
                        SUM(experience_count) as total_experiences_count,
                        AVG(rating) as avg_rating,
                        COUNT(CASE WHEN is_featured = 1 THEN 1 END) as featured_count
                     FROM ar_experiences 
                     WHERE status = 1";
        
        $statsStmt = $conn->prepare($statsSql);
        $statsStmt->execute();
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        // 获取分类统计
        $categorySql = "SELECT category, COUNT(*) as count FROM ar_experiences WHERE status = 1 GROUP BY category ORDER BY count DESC";
        $categoryStmt = $conn->prepare($categorySql);
        $categoryStmt->execute();
        $categoryStats = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
        
        jsonResponse(200, '获取AR体验统计成功', [
            'stats' => $stats,
            'category_stats' => $categoryStats
        ]);
    } catch (PDOException $e) {
        jsonResponse(500, '获取AR体验统计失败：' . $e->getMessage());
    }
}

/**
 * 添加新AR体验
 * @param array $params AR体验数据
 */
function addARExperience($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['title']) || empty($params['image']) || empty($params['url'])) {
        jsonResponse(400, '缺少必填字段：title, image, url');
    }
    
    try {
        // 插入AR体验数据
        $sql = "INSERT INTO ar_experiences (
                    title, description, image, url, tag, category, difficulty, duration,
                    rating, is_featured, status, sort_order
                ) VALUES (
                    :title, :description, :image, :url, :tag, :category, :difficulty, :duration,
                    :rating, :is_featured, :status, :sort_order
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':title', $params['title']);
        $stmt->bindParam(':description', $params['description'] ?? '');
        $stmt->bindParam(':image', $params['image']);
        $stmt->bindParam(':url', $params['url']);
        $stmt->bindParam(':tag', $params['tag'] ?? '体验说明');
        $stmt->bindParam(':category', $params['category'] ?? 'AR互动');
        $stmt->bindParam(':difficulty', $params['difficulty'] ?? 1);
        $stmt->bindParam(':duration', $params['duration'] ?? 0);
        $stmt->bindParam(':rating', $params['rating'] ?? 5.0);
        $stmt->bindParam(':is_featured', $params['is_featured'] ?? 0);
        $stmt->bindParam(':status', $params['status'] ?? 1);
        $stmt->bindParam(':sort_order', $params['sort_order'] ?? 0);
        
        $stmt->execute();
        $experienceId = $conn->lastInsertId();
        
        jsonResponse(201, '添加AR体验成功', ['id' => $experienceId]);
    } catch (PDOException $e) {
        jsonResponse(500, '添加AR体验失败：' . $e->getMessage());
    }
}

/**
 * 更新AR体验信息
 * @param array $params AR体验数据
 */
function updateARExperience($params) {
    global $conn;
    
    // 验证必填字段
    if (empty($params['id'])) {
        jsonResponse(400, '缺少AR体验ID');
    }
    
    try {
        // 检查AR体验是否存在
        $checkSql = "SELECT id FROM ar_experiences WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $params['id'], PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, 'AR体验不存在');
        }
        
        // 构建更新语句
        $updateFields = [];
        $bindParams = [':id' => $params['id']];
        
        // 处理体验次数增加
        if (isset($params['experience_count_increment'])) {
            $updateFields[] = "experience_count = experience_count + :experience_count_increment";
            $bindParams[":experience_count_increment"] = intval($params['experience_count_increment']);
        }
        
        // 定义可更新字段
        $allowedFields = [
            'title', 'description', 'image', 'url', 'tag', 'category', 'difficulty', 
            'duration', 'rating', 'is_featured', 'status', 'sort_order', 'experience_count'
        ];
        
        // 添加要更新的字段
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
        
        // 更新AR体验数据
        $sql = "UPDATE ar_experiences SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($sql);
        
        foreach ($bindParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        jsonResponse(200, '更新AR体验成功', ['id' => $params['id']]);
    } catch (PDOException $e) {
        jsonResponse(500, '更新AR体验失败：' . $e->getMessage());
    }
}

/**
 * 删除AR体验
 * @param int $id AR体验ID
 */
function deleteARExperience($id) {
    global $conn;
    
    try {
        // 检查AR体验是否存在
        $checkSql = "SELECT id FROM ar_experiences WHERE id = :id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        
        if (!$checkStmt->fetch()) {
            jsonResponse(404, 'AR体验不存在');
        }
        
        // 软删除AR体验（设置status为0）
        $sql = "UPDATE ar_experiences SET status = 0 WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        jsonResponse(200, '删除AR体验成功');
    } catch (PDOException $e) {
        jsonResponse(500, '删除AR体验失败：' . $e->getMessage());
    }
}