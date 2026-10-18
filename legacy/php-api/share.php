<?php
/**
 * 景点分享页面
 * 当用户点击分享链接时，显示景点的详细信息
 */

// 直接定义数据库配置，避免加载config.php导致的JSON header问题
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_zwolno_icu');
define('DB_USER', 'api_zwolno_icu');
define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');
define('DB_CHARSET', 'utf8mb4');
// 根据测试结果选择正确的BASE_URL
define('BASE_URL', 'https://api.zwolno.icu/api');  // 当前配置（如果/api/uploads可访问）
// define('BASE_URL', 'https://api.zwolno.icu');   // 如果复制文件到根目录后使用这个

/**
 * 获取数据库连接
 */
if (!function_exists('getDbConnection')) {
    function getDbConnection() {
        static $pdo = null;
        
        if ($pdo === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                throw new Exception('数据库连接失败: ' . $e->getMessage());
            }
        }
        
        return $pdo;
    }
}

/**
 * 简化的日志记录函数
 */
if (!function_exists('logMessage')) {
    function logMessage($level, $message, $context = []) {
        $logFile = __DIR__ . '/logs/share-' . date('Y-m-d') . '.log';
        $time = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = "[$time] [$level] $message $contextStr\n";
        
        @file_put_contents($logFile, $logLine, FILE_APPEND);
    }
}

// 获取分享类型和ID
$shareType = isset($_GET['type']) ? trim($_GET['type']) : 'building';
$shareId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 如果是文物类型，重定向到专门的文物分享页面
if ($shareType === 'heritage') {
    $heritageShareUrl = BASE_URL . '/heritage_share.php?id=' . $shareId;
    header('Location: ' . $heritageShareUrl);
    exit;
}

// 如果是文化活动类型，重定向到专门的活动分享页面
if ($shareType === 'activity') {
    $activityShareUrl = BASE_URL . '/activity_share.php?id=' . $shareId;
    header('Location: ' . $activityShareUrl);
    exit;
}

// 以下是景点分享的原有逻辑
$buildingId = $shareId;

if ($buildingId <= 0) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>景点不存在</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0; padding: 0; height: 100vh; display: flex; align-items: center; justify-content: center;
            }
            .error-container { 
                background: white; padding: 40px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); 
                text-align: center; max-width: 400px;
            }
            h1 { color: #333; margin-bottom: 10px; }
            p { color: #666; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1>🏛️ 景点信息不存在</h1>
            <p>您访问的景点信息不存在或已被删除</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 连接数据库获取景点信息
try {
    $pdo = getDbConnection();
    
    // 查询景点详细信息
    $stmt = $pdo->prepare("
        SELECT 
            id, name, description, image, images, location, 
            longitude, latitude, ar_model, visit_count,
            create_time, update_time, rating, category_id, period,
            is_featured, tags, features, opening_hours, ticket_price,
            suggested_visit_time, best_season
        FROM buildings 
        WHERE id = ? AND status = 1
    ");
    $stmt->execute([$buildingId]);
    $building = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$building) {
        http_response_code(404);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>景点不存在</title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body { 
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    margin: 0; padding: 0; height: 100vh; display: flex; align-items: center; justify-content: center;
                }
                .error-container { 
                    background: white; padding: 40px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); 
                    text-align: center; max-width: 400px;
                }
                h1 { color: #333; margin-bottom: 10px; }
                p { color: #666; }
            </style>
        </head>
        <body>
            <div class="error-container">
                <h1>🏛️ 景点信息不存在</h1>
                <p>您访问的景点信息不存在或已被删除</p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // 更新访问量
    $updateStmt = $pdo->prepare("UPDATE buildings SET visit_count = visit_count + 1 WHERE id = ?");
    $updateStmt->execute([$buildingId]);
    
    // 处理图片URLs - 提前定义baseUrl
    $baseUrl = BASE_URL;
    
    // 查询相关景点（相同分类，排除当前景点）
    $relatedBuildings = [];
    if ($building['category_id']) {
        $relatedStmt = $pdo->prepare("
            SELECT id, name, image, rating, visit_count
            FROM buildings 
            WHERE category_id = ? AND id != ? AND status = 1
            ORDER BY visit_count DESC, rating DESC 
            LIMIT 6
        ");
        $relatedStmt->execute([$building['category_id'], $buildingId]);
        $rawRelatedBuildings = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 处理相关景点的图片URL
        foreach ($rawRelatedBuildings as $related) {
            $processedRelated = $related;
            
            // 处理图片URL
            if (!empty($related['image'])) {
                $imagePath = trim($related['image']);
                
                if (strpos($imagePath, 'http') === 0) {
                    // 已经是完整URL
                    $processedRelated['processed_image'] = $imagePath;
                } else {
                    // 本地路径，需要拼接BASE_URL
                    if (strpos($imagePath, '/') !== 0) {
                        $imagePath = '/' . $imagePath;
                    }
                    $processedRelated['processed_image'] = $baseUrl . $imagePath;
                }
            } else {
                // 使用默认图片
                $processedRelated['processed_image'] = 'https://images.unsplash.com/photo-1555400082-c52d4d86f0fd?w=400&h=300&fit=crop&crop=center';
            }
            
            $relatedBuildings[] = $processedRelated;
        }
        
        logMessage('DEBUG', '相关景点查询', [
            'category_id' => $building['category_id'],
            'current_id' => $buildingId,
            'related_count' => count($relatedBuildings),
            'processed_images' => array_column($relatedBuildings, 'processed_image')
        ]);
    }
    
    // 处理主图片和图片集合
    $mainImage = '';
    
    // 处理主图片
    if (!empty($building['image'])) {
        $imagePath = trim($building['image']);
        
        if (strpos($imagePath, 'http') === 0) {
            // 已经是完整URL
            $mainImage = $imagePath;
        } else {
            // 本地路径，需要拼接BASE_URL
            // 确保路径以 / 开头
            if (strpos($imagePath, '/') !== 0) {
                $imagePath = '/' . $imagePath;
            }
            $mainImage = $baseUrl . $imagePath;
        }
        
        logMessage('DEBUG', '主图片处理', [
            'original_path' => $building['image'],
            'processed_path' => $mainImage
        ]);
    }
    
    // 解析图片集合
    $imageGallery = [];
    if (!empty($building['images'])) {
        try {
            // 处理可能的多重转义问题
            $imagesJson = $building['images'];
            
            // 移除可能的多余转义字符
            $imagesJson = stripslashes($imagesJson);
            
            // 如果还有转义字符，再次处理
            if (strpos($imagesJson, '\\/') !== false) {
                $imagesJson = str_replace('\\/', '/', $imagesJson);
            }
            
            logMessage('DEBUG', 'JSON处理过程', [
                'original' => $building['images'],
                'after_stripslashes' => $imagesJson
            ]);
            
            $imageArray = json_decode($imagesJson, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON解析错误: ' . json_last_error_msg());
            }
            
            if (is_array($imageArray)) {
                foreach ($imageArray as $img) {
                    if (!empty($img)) {
                        $imgPath = trim($img);
                        
                        // 清理路径中的多余转义字符
                        $imgPath = str_replace(['\\/', '\\\\'], ['/', '/'], $imgPath);
                        
                        if (strpos($imgPath, 'http') === 0) {
                            // 已经是完整URL
                            $imageGallery[] = $imgPath;
                        } else {
                            // 本地路径，需要拼接BASE_URL
                            if (strpos($imgPath, '/') !== 0) {
                                $imgPath = '/' . $imgPath;
                            }
                            $imageGallery[] = $baseUrl . $imgPath;
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // JSON解析失败，尝试其他方法
            logMessage('WARNING', '图片集合JSON解析失败，尝试备用方案', [
                'images' => $building['images'], 
                'error' => $e->getMessage()
            ]);
            
            // 尝试直接处理为简单的逗号分隔字符串
            $imageString = trim($building['images'], '[]"');
            $imageString = str_replace(['"', '\\/', '\\\\'], ['', '/', '/'], $imageString);
            $imageArray = explode(',', $imageString);
            
            foreach ($imageArray as $img) {
                $imgPath = trim($img);
                if (!empty($imgPath)) {
                    if (strpos($imgPath, '/') !== 0) {
                        $imgPath = '/' . $imgPath;
                    }
                    $imageGallery[] = $baseUrl . $imgPath;
                }
            }
        }
    }
    
    // 如果主图片为空但有图片集合，使用第一张
    if (empty($mainImage) && !empty($imageGallery)) {
        $mainImage = $imageGallery[0];
    }
    
    // 如果主图片不为空但图片集合为空，添加主图到集合
    if (!empty($mainImage) && empty($imageGallery)) {
        $imageGallery[] = $mainImage;
    }
    
    // 如果都为空，使用默认图片
    if (empty($mainImage) && empty($imageGallery)) {
        // 使用一个在线的默认图片，确保能正常显示
        $defaultImage = 'https://images.unsplash.com/photo-1555400082-c52d4d86f0fd?w=800&h=600&fit=crop&crop=center';
        $mainImage = $defaultImage;
        $imageGallery[] = $defaultImage;
        
        logMessage('INFO', '使用默认图片', ['default_image' => $defaultImage]);
    }
    
    // 记录图片信息用于调试
    logMessage('DEBUG', '图片处理结果', [
        'building_id' => $buildingId,
        'building_image' => $building['image'],
        'building_images' => $building['images'],
        'main_image' => $mainImage,
        'gallery_count' => count($imageGallery),
        'gallery_images' => $imageGallery
    ]);
    
    // 处理分类信息
    $categoryNames = [
        0 => '综合景点',
        1 => '海滨景观', 
        2 => '历史古迹',
        3 => '山水风光',
        4 => '文化场馆',
        5 => '宗教建筑',
        6 => '乡村旅游',
        7 => '现代建筑'
    ];
    $categoryName = isset($categoryNames[$building['category_id']]) ? $categoryNames[$building['category_id']] : '综合景点';
    
    // 处理门票信息
    $ticketInfo = [
        'is_free' => false,
        'title' => '门票信息',
        'content' => $building['ticket_price']
    ];
    
    if (!empty($building['ticket_price'])) {
        $ticketPrice = trim($building['ticket_price']);
        // 检测是否为免费（检测常见的免费表达方式）
        $freeKeywords = ['免费', '0元', '0.00', '无需', '不收费', '开放', '无门票', '免票', '0¥', '￥0'];
        $isFree = false;
        
        // 检查是否包含免费关键词
        foreach ($freeKeywords as $keyword) {
            if (stripos($ticketPrice, $keyword) !== false) {
                $isFree = true;
                break;
            }
        }
        
        // 检查是否只是数字0（包括各种格式）
        if (preg_match('/^[¥￥]?0+(\.0+)?[元]?$/', trim($ticketPrice))) {
            $isFree = true;
        }
        
        // 检查是否为空或者只有符号
        if (empty($ticketPrice) || $ticketPrice === '0' || $ticketPrice === '-') {
            $isFree = true;
        }
        
        if ($isFree) {
            $ticketInfo['is_free'] = true;
            $ticketInfo['title'] = '免费开放';
            $ticketInfo['content'] = '无需购票';
        }
        
        // 记录门票信息处理结果
        logMessage('DEBUG', '门票信息处理', [
            'original_price' => $building['ticket_price'],
            'processed_price' => $ticketPrice,
            'is_free' => $ticketInfo['is_free'],
            'title' => $ticketInfo['title'],
            'content' => $ticketInfo['content']
        ]);
}

// 处理景点标签
$spotTags = [];
if (!empty($building['tags'])) {
    try {
        // 处理可能的JSON格式标签
        $tagsJson = $building['tags'];
        
        // 移除可能的转义字符
        $tagsJson = stripslashes($tagsJson);
        
        $tagsArray = json_decode($tagsJson, true);
        
        if (json_last_error() === JSON_ERROR_NONE && is_array($tagsArray)) {
            // JSON格式解析成功
            $spotTags = array_filter($tagsArray, function($tag) {
                return !empty(trim($tag));
            });
        } else {
            // 如果不是JSON，尝试按逗号分隔
            $tagsString = str_replace(['[', ']', '"'], '', $building['tags']);
            $tagsArray = explode(',', $tagsString);
            
            foreach ($tagsArray as $tag) {
                $tag = trim($tag);
                if (!empty($tag)) {
                    $spotTags[] = $tag;
                }
            }
        }
        
        // 记录标签处理结果
        logMessage('DEBUG', '标签处理', [
            'original_tags' => $building['tags'],
            'processed_tags' => $spotTags,
            'tags_count' => count($spotTags)
        ]);
        
    } catch (Exception $e) {
        logMessage('WARNING', '标签解析失败', [
            'tags' => $building['tags'], 
            'error' => $e->getMessage()
        ]);
    }
}
    
    // 准备分享信息
    $shareTitle = $building['name'] . ' - 智"绘"景点';
    $shareDescription = $building['description'] ? mb_substr(strip_tags($building['description']), 0, 120) . '...' : '发现智"绘"景点之美，开启AR导览体验';
    $shareImage = $mainImage;
    $shareUrl = $baseUrl . '/share.php?id=' . $buildingId;
    
} catch (Exception $e) {
    logMessage('ERROR', '获取景点分享信息失败', ['error' => $e->getMessage(), 'id' => $buildingId]);
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>服务器错误</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                background: linear-gradient(135deg, #ff7b7b 0%, #ff9999 100%);
                margin: 0; padding: 0; height: 100vh; display: flex; align-items: center; justify-content: center;
            }
            .error-container { 
                background: white; padding: 40px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); 
                text-align: center; max-width: 400px;
            }
            h1 { color: #333; margin-bottom: 10px; }
            p { color: #666; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1>⚠️ 服务器错误</h1>
            <p>获取景点信息时发生错误：<?php echo htmlspecialchars($e->getMessage()); ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shareTitle); ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta name="keywords" content="智绘日照,景点,AR导览,<?php echo htmlspecialchars($building['name']); ?>">
    <meta name="author" content="智"绘"景点">
    
    <!-- Open Graph Meta Tags (Facebook, LinkedIn) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($shareImage); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($shareUrl); ?>">
    <meta property="og:site_name" content="智"绘"景点">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($shareImage); ?>">
    
    <!-- WeChat/QQ Share Meta Tags -->
    <meta itemprop="name" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta itemprop="description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta itemprop="image" content="<?php echo htmlspecialchars($shareImage); ?>">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #1e293b;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 50%, #1e40af 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .page-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            min-height: 100vh;
            position: relative;
            box-shadow: 0 25px 50px rgba(30, 64, 175, 0.25);
        }
        
        .hero-section {
            position: relative;
            height: 40vh;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            filter: brightness(0.7) saturate(1.1);
            transform: scale(1.05);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .hero-background:hover {
            transform: scale(1.02);
            filter: brightness(0.8) saturate(1.2);
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(14, 165, 233, 0.3), rgba(59, 130, 246, 0.4));
        }
        
        .hero-content {
            position: relative;
            z-index: 10;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px 20px;
            color: white;
        }
        
        .app-title {
            font-size: 14px;
            font-weight: 300;
            opacity: 0.95;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
            animation: fadeInDown 1s ease 0.2s both;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 6px 12px;
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            max-width: 90%;
        }
        
        .building-name {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 12px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease 0.4s both;
            background: linear-gradient(135deg, #ffffff, #f0f9ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .location-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(15px);
            padding: 12px 24px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.25);
            animation: fadeIn 1s ease 0.6s both;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.2);
        }
        
        .gallery-navigation {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            z-index: 15;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 6px 12px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        
        .gallery-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }
        
        .gallery-dot::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: all 0.3s ease;
        }
        
        .gallery-dot.active {
            background: rgba(255, 255, 255, 0.9);
            transform: scale(1.4);
            border-color: rgba(255,255,255,0.8);
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.4);
        }
        
        .gallery-dot.active::before {
            width: 100%;
            height: 100%;
        }
        
        .gallery-dot:hover {
            transform: scale(1.3);
            background: rgba(255, 255, 255, 0.7);
        }
        
        /* 滑动手势指示器 */
        .swipe-indicator {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 12;
            opacity: 0.6;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        
        .swipe-indicator.left {
            left: 15px;
        }
        
        .swipe-indicator.right {
            right: 15px;
        }
        
        .swipe-indicator.hidden {
            opacity: 0;
        }
        
        .swipe-arrow {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.6; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        
        /* 悬浮信息卡片 */
        .floating-info {
            position: absolute;
            z-index: 20;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            padding: 8px 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #1e293b;
            font-size: 13px;
            font-weight: 500;
            animation: fadeIn 1s ease 0.8s both;
            transition: all 0.3s ease;
        }
        
        .floating-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.2);
            background: rgba(255, 255, 255, 0.98);
        }
        
        .floating-info.top-left {
            top: 20px;
            left: 20px;
        }
        
        .floating-info.top-right {
            top: 20px;
            right: 20px;
        }
        
        .floating-info.bottom-left {
            bottom: 80px;
            left: 20px;
        }
        
        .floating-info.bottom-right {
            bottom: 80px;
            right: 20px;
        }
        
        .info-label {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 14px;
            font-weight: 600;
            color: #0ea5e9;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .info-value.centered {
            justify-content: center;
        }
        
        .info-icon {
            font-size: 16px;
        }
        
        .featured-badge {
            background: rgba(255, 107, 107, 0.2);
            backdrop-filter: blur(10px);
            color: #dc2626;
            padding: 8px 16px;
            border-radius: 18px;
            font-size: 16px;
            font-weight: 500;
            border: 1px solid rgba(255, 107, 107, 0.4);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 20px;
            position: relative;
            top: -13px;
            animation: fadeInDown 1s ease 0.5s both;
        }
        
        .content-section {
            padding: 40px 40px;
            background: white;
            border-radius: 25px 25px 0 0;
            position: relative;
            margin-top: -20px;
            z-index: 10;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .description-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 40px;
            border-radius: 25px;
            margin-bottom: 40px;
            border-left: 5px solid #0ea5e9;
            position: relative;
            animation: fadeInLeft 1s ease 1s both;
            box-shadow: 0 10px 30px rgba(14, 165, 233, 0.1);
        }
        
        /* 弹窗样式 */
        .info-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 99999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .info-modal.show {
            opacity: 1;
            visibility: visible;
        }
        
        .info-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }
        
        .info-modal-content {
            position: absolute;
            top: 50%;
            left: 47%;
            transform: translate(-50%, -50%) scale(0.9);
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 25px;
            border-left: 5px solid #0ea5e9;
            box-shadow: 0 20px 60px rgba(14, 165, 233, 0.2);
            max-width: 90%;
            height: 55vh;
            max-height: 55vh;
            overflow: hidden;
            transition: transform 0.3s ease;
            min-width: 500px;
            display: flex;
            flex-direction: column;
        }
        
        .info-modal.show .info-modal-content {
            transform: translate(-50%, -50%) scale(1);
        }
        
        .info-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 40px 20px;
            border-bottom: 1px solid rgba(14, 165, 233, 0.1);
            flex-shrink: 0;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 25px 25px 0 0;
        }
        
        .info-modal-header h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #0ea5e9;
            background: linear-gradient(135deg, #0ea5e9, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .info-modal-close {
            width: 40px;
            height: 40px;
            border: none;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            font-size: 24px;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .info-modal-close:hover {
            background: rgba(255, 255, 255, 1);
            color: #334155;
            transform: scale(1.1);
        }
        
        .info-modal-body {
            padding: 20px 40px 40px;
            flex: 1;
            overflow-y: auto;
            position: relative;
        }
        
        .info-modal-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            padding: 20px;
            margin-bottom: 15px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 16px;
            border: 1px solid rgba(14, 165, 233, 0.1);
            transition: all 0.3s ease;
        }
        
        .info-modal-item:hover {
            background: rgba(255, 255, 255, 0.8);
            border-color: rgba(14, 165, 233, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.1);
        }
        
        .info-modal-item:last-child {
            margin-bottom: 0;
        }
        
        .info-modal-icon {
            font-size: 32px;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%);
            border-radius: 16px;
            border: 1px solid rgba(14, 165, 233, 0.1);
            flex-shrink: 0;
        }
        
        .info-modal-text {
            flex: 1;
        }
        
        .info-modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #0ea5e9;
            margin-bottom: 8px;
            line-height: 1.3;
        }
        
        .info-modal-desc {
            font-size: 16px;
            color: #334155;
            line-height: 1.6;
        }
        
        /* 弹窗中免费门票特殊样式 */
        .info-modal-item.free-ticket-modal {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1px solid #10b981;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.15);
        }
        
        .info-modal-item.free-ticket-modal .info-modal-title {
            color: #047857;
            font-weight: 700;
        }
        
        .info-modal-item.free-ticket-modal .info-modal-desc {
            color: #065f46;
            font-weight: 600;
        }
        
        .info-modal-item.free-ticket-modal .info-modal-icon {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        /* 弹窗中付费门票样式 */
        .info-modal-item.paid-ticket-modal {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #f59e0b;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.15);
        }
        
        .info-modal-item.paid-ticket-modal .info-modal-title {
            color: #92400e;
            font-weight: 600;
        }
        
        .info-modal-item.paid-ticket-modal .info-modal-desc {
            color: #78350f;
            font-weight: 500;
        }
        
        .info-modal-item.paid-ticket-modal .info-modal-icon {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }
        
        /* 景点标签样式 */
        .tags-section {
            margin-bottom: 30px;
            animation: fadeInUp 1s ease 0.6s both;
        }
        
        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
        }
        
        .tag-item {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            min-width: 80px;
            justify-content: center;
            background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%);
            color: #0369a1;
            border: 1px solid rgba(14, 165, 233, 0.2);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);
        }
        
        .tag-item:hover {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            color: white;
            border-color: #0ea5e9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.2);
        }
        
        /* 悬浮按钮样式 */
        .info-modal-float-btn {
            flex-shrink: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(240, 249, 255, 0.95) 30%, rgba(240, 249, 255, 1) 100%);
            padding: 15px 40px 25px;
            backdrop-filter: blur(10px);
            border-radius: 0 0 25px 25px;
            z-index: 10;
            margin-top: auto;
        }
        
        .description-toggle-btn {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 15px;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .description-toggle-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .description-toggle-btn:hover::before {
            left: 100%;
        }
        
        .description-toggle-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(14, 165, 233, 0.4);
        }
        
        .description-toggle-btn:active {
            transform: translateY(0);
        }
        
        .btn-icon {
            font-size: 20px;
            transition: transform 0.3s ease;
        }
        
        .btn-text {
            position: relative;
            z-index: 2;
        }
        
        .description-toggle-btn.expanded .btn-icon {
            transform: rotate(180deg);
        }
        
        /* 简介展开动画 */
        .info-modal-description {
            animation: slideDown 0.5s cubic-bezier(0.4, 0, 0.2, 1) forwards;
            overflow: hidden;
        }
        
        .info-modal-description.hiding {
            animation: slideUp 0.3s ease forwards;
        }
        
        @keyframes slideDown {
            from {
                max-height: 0;
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                max-height: 800px;
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideUp {
            from {
                max-height: 800px;
                opacity: 1;
                transform: translateY(0);
            }
            to {
                max-height: 0;
                opacity: 0;
                transform: translateY(-10px);
            }
        }
        
        .info-section-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 0 0 40px 0;
            animation: fadeInUp 1s ease 0.8s both;
            position: relative;
        }

        .info-section-wrapper::after {
            content: '';
            position: absolute;
            top: 0;
            right: 45px;
            width: 8px;
            height: 100%;
            background: linear-gradient(to left, rgba(0, 0, 0, 0.10), transparent);
            pointer-events: none;
            z-index: 10;
        }
        
        .info-horizontal-list {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 15px;
            flex: 1;
            background: #ffffff !important;
            scrollbar-width: none;
            -ms-overflow-style: none;
            max-width: calc(100% - 70px);
        }
        
        .info-horizontal-list::-webkit-scrollbar {
            display: none;
        }
        
        .info-expand-btn {
            width: 50px;
            height: 50px;
            border: none;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid rgba(14, 165, 233, 0.15);
            box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        
        .info-expand-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.2);
            border-color: rgba(14, 165, 233, 0.25);
        }
        
        .arrow-icon {
            font-size: 20px;
            font-weight: bold;
            color: #0ea5e9;
            display: block;
            line-height: 1;
        }
        
        .info-card {
            width: calc(52% - 5px);
            flex-shrink: 0;
            padding: 12px 16px;
            background: #f1f3f4;
            border-radius: 6px;
            border: none;
            position: relative;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            z-index: 1;
        }
        
        .info-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        
        .info-card-icon {
            font-size: 20px;
            display: block;
            flex-shrink: 0;
        }
        
        .info-card-title {
            font-size: 15px;
            color: #495057;
            font-weight: 600;
            line-height: 1.2;
            flex: 1;
        }
        
        .info-card-desc {
            font-size: 14px;
            color: #6c757d;
            line-height: 1.3;
            word-break: break-word;
        }
        
        /* 免费门票特殊样式 */
        .info-card.free-ticket {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1px solid #10b981;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.15);
        }
        
        .info-card.free-ticket .info-card-title {
            color: #047857;
            font-weight: 700;
        }
        
        .info-card.free-ticket .info-card-desc {
            color: #065f46;
            font-weight: 600;
        }
        
        /* 付费门票样式 */
        .info-card.paid-ticket {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #f59e0b;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.15);
        }
        
        .info-card.paid-ticket .info-card-title {
            color: #92400e;
            font-weight: 600;
        }
        
        .info-card.paid-ticket .info-card-desc {
            color: #78350f;
            font-weight: 500;
        }
        
        .action-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 40px;
            animation: fadeInUp 1s ease 1.2s both;
        }
        
        .btn-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-decorator {
            width: 30%;
            height: 60px;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary-wrapper .btn-decorator {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); /* 橙色 - 与蓝色按钮形成对比 */
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
        }
        
        .btn-primary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
        }
        
        .btn-secondary-wrapper .btn-decorator {
            width: 50%;
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); /* 紫色 - 与青色按钮形成对比 */
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }
        
        .btn-secondary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.4);
        }
        
        .btn-navigation-wrapper .btn-decorator {
            width: 65%;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); /* 红色 - 与绿色按钮形成对比 */
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .btn-navigation-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        
        /* 点击变色效果 */
        .btn-decorator {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .btn-decorator::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: all 0.4s ease;
            pointer-events: none;
        }
        
        .btn-decorator:active::after {
            width: 100px;
            height: 100px;
        }
        
        /* 装饰矩形专属点击动画 */
        .btn-decorator.clicked-animation {
            animation: decoratorClick 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        @keyframes decoratorClick {
            0% { 
                transform: scale(1) rotate(0deg);
            }
            25% { 
                transform: scale(0.95) rotate(-2deg);
            }
            50% { 
                transform: scale(1.05) rotate(1deg);
            }
            75% { 
                transform: scale(0.98) rotate(-0.5deg);
            }
            100% { 
                transform: scale(1) rotate(0deg);
            }
        }
        
        /* 加强版涟漪效果 */
        .btn-decorator.ripple-effect::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            animation: rippleExpand 0.8s ease-out;
            pointer-events: none;
            z-index: 1;
        }
        
        @keyframes rippleExpand {
            0% {
                width: 0;
                height: 0;
                opacity: 1;
            }
            100% {
                width: 120px;
                height: 120px;
                opacity: 0;
            }
        }
        
        .btn-primary-wrapper.clicked .btn-decorator {
            background: linear-gradient(135deg, #db2777 0%, #be185d 100%); /* 粉红色 - 第7种颜色 */
            box-shadow: 0 4px 15px rgba(219, 39, 119, 0.4);
        }
        
        .btn-primary-wrapper.clicked:hover .btn-decorator {
            box-shadow: 0 6px 20px rgba(219, 39, 119, 0.5);
        }
        
        .btn-secondary-wrapper.clicked .btn-decorator {
            background: linear-gradient(135deg, #84cc16 0%, #65a30d 100%); /* 青绿色 - 第8种颜色 */
            box-shadow: 0 4px 15px rgba(132, 204, 22, 0.4);
        }
        
        .btn-secondary-wrapper.clicked:hover .btn-decorator {
            box-shadow: 0 6px 20px rgba(132, 204, 22, 0.5);
        }
        
        .btn-navigation-wrapper.clicked .btn-decorator {
            background: linear-gradient(135deg, #0891b2 0%, #0e7490 100%); /* 深青色 - 第9种颜色 */
            box-shadow: 0 4px 15px rgba(8, 145, 178, 0.4);
        }
        
        .btn-navigation-wrapper.clicked:hover .btn-decorator {
            box-shadow: 0 6px 20px rgba(8, 145, 178, 0.5);
        }
        
        .btn-wrapper .action-btn {
            width: 70%;
            flex: none;
        }
        
        .btn-secondary-wrapper .action-btn {
            width: 50%;
        }
        
        .btn-navigation-wrapper .action-btn {
            width: 35%;
        }
        
        .action-btn {
            padding: 18px 20px;
            border: none;
            border-radius: 16px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            height: 60px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            color: white;
        }
        

        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }
        
        .action-btn:active {
            transform: translateY(1px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            color: white;
        }
        
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
            color: white;
        }
        
        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(6, 182, 212, 0.4);
        }
        
        .btn-navigation {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .btn-navigation:hover {
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }
        
        .footer {
            background: #ffffff;
            color: #1e293b;
            text-align: center;
            padding: 50px 20px;
            position: relative;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.02);
        }
        
        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, #0ea5e9, #3b82f6, #06b6d4);
            border-radius: 2px;
        }
        
        .footer-logo {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #0ea5e9, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }
        
        .footer-logo::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, #0ea5e9, #3b82f6);
            border-radius: 1px;
            opacity: 0.3;
        }
        
        .footer-text {
            font-size: 15px;
            color: #64748b;
            letter-spacing: 0.5px;
            font-weight: 500;
            margin-bottom: 20px;
        }
        
        .footer-info {
            font-size: 13px;
            color: #94a3b8;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(226, 232, 240, 0.5);
            display: inline-block;
        }
        
        .footer-decorative {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            opacity: 0.4;
        }
        
        /* 相关景点样式 */
        .related-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #0ea5e9;
            animation: fadeInUp 1s ease 1.2s both;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.1);
            position: relative;
        }
        

        
        .related-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
        }
        
        .related-title {
            font-size: 22px;
            font-weight: 700;
            color: #0c4a6e;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        
        .related-title::before {
            content: '🏛️';
            font-size: 24px;
        }
        
        .related-swipe-hint {
            font-size: 12px;
            color: #94a3b8;
            opacity: 0.8;
            white-space: nowrap;
            font-weight: 500;
            transition: opacity 0.3s ease;
            animation: subtlePulse 3s ease-in-out infinite;
        }
        
        .related-swipe-hint:hover {
            opacity: 1;
        }
        
        @keyframes subtlePulse {
            0%, 100% { opacity: 0.8; }
            50% { opacity: 0.6; }
        }
        
        .related-grid {
            display: flex;
            overflow-x: auto;
            gap: 16px;
            padding: 0 0 8px 0;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
        }
        
        .related-grid::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }
        
        .related-item {
            min-width: 200px;
            max-width: 200px;
            flex-shrink: 0;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        
        .related-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
        }
        
        .related-image {
            height: 120px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            background-color: #f1f5f9;
        }
        
        .related-content {
            padding: 12px;
        }
        
        .related-name {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin: 0 0 6px 0;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .related-category {
            font-size: 12px;
            color: #64748b;
            background: #f1f5f9;
            padding: 3px 6px;
            border-radius: 6px;
            display: inline-block;
        }
        
        .footer-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: linear-gradient(45deg, #0ea5e9, #3b82f6);
            animation: footerPulse 3s ease-in-out infinite;
        }
        
        .footer-dot:nth-child(2) {
            animation-delay: 0.3s;
        }
        
        .footer-dot:nth-child(3) {
            animation-delay: 0.6s;
        }
        
        @keyframes footerPulse {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.2); }
        }
        
        /* Footer 移动端响应式 */
        @media (max-width: 768px) {
            .footer {
                padding: 40px 15px;
            }
            
            .footer-logo {
                font-size: 22px;
                margin-bottom: 10px;
            }
            
            .footer-text {
                font-size: 14px;
                margin-bottom: 15px;
            }
            
            .footer-info {
                font-size: 12px;
                margin-top: 12px;
                padding-top: 12px;
            }
            
            .footer-decorative {
                margin-top: 15px;
                gap: 6px;
            }
            
            .footer-dot {
                width: 5px;
                height: 5px;
            }
        }
        
        @media (max-width: 480px) {
            .footer {
                padding: 35px 15px;
            }
            
            .footer-logo {
                font-size: 20px;
                margin-bottom: 8px;
            }
            
            .footer-text {
                font-size: 13px;
                margin-bottom: 12px;
            }
            
            .footer-info {
                font-size: 11px;
                margin-top: 10px;
                padding-top: 10px;
                line-height: 1.4;
            }
            
            .footer::before {
                width: 50px;
                height: 3px;
            }
            
            .footer-logo::after {
                width: 30px;
                height: 1.5px;
            }
        }
        
        /* 动画定义 */
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        @keyframes fadeInRight {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* 响应式设计 */
        @media (max-width: 768px) {
            .page-container {
                margin: 0;
                box-shadow: none;
            }
            
            .hero-section {
                height: 40vh;
            }
            
            .building-name {
                font-size: 2.2rem;
            }
            
            .featured-badge {
                padding: 6px 12px;
                font-size: 14px;
                margin-left: 15px;
                top: -11px;
                gap: 3px;
            }
            
            .content-section {
                padding: 30px 20px;
                border-radius: 20px 20px 0 0;
                margin-top: -15px;
            }
            
            .floating-info {
                padding: 6px 10px;
                font-size: 11px;
                border-radius: 8px;
            }
            
            .floating-info.top-left {
                top: 15px;
                left: 15px;
            }
            
            .floating-info.top-right {
                top: 15px;
                right: 15px;
            }
            
            .floating-info.bottom-left {
                bottom: 70px;
                left: 15px;
            }
            
            .floating-info.bottom-right {
                bottom: 70px;
                right: 15px;
            }
            
            .info-value {
                font-size: 12px;
            }
            
            .info-icon {
                font-size: 14px;
            }
            
            .info-section-wrapper {
                gap: 12px;
                margin: 0 0 30px 0;
            }
            
            .info-horizontal-list {
                gap: 12px;
                padding: 12px;
                max-width: calc(100% - 60px);
            }
            
            .info-expand-btn {
                width: 45px;
                height: 45px;
            }
            
            .arrow-icon {
                font-size: 18px;
            }
            
            .info-card {
                min-width: 160px;
                padding: 10px 14px;
            }
            
            .info-card-header {
                gap: 6px;
                margin-bottom: 3px;
            }
            
            .info-card-icon {
                font-size: 18px;
            }
            
            .info-card-title {
                font-size: 14px;
            }
            
            .info-card-desc {
                font-size: 13px;
            }
            
            .action-section {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .related-section {
                padding: 20px;
                margin-bottom: 30px;
            }
            
            .related-header {
                margin-bottom: 16px;
                gap: 10px;
            }
            
            .related-title {
                font-size: 20px;
                margin: 0;
            }
            
            .related-swipe-hint {
                font-size: 11px;
            }
            
            .related-grid {
                gap: 12px;
                padding: 0 0 6px 0;
            }
            
            .related-item {
                min-width: 160px;
                max-width: 160px;
            }
            
            .related-image {
                height: 100px;
            }
            
            .related-content {
                padding: 10px;
            }
            
            .related-name {
                font-size: 13px;
                margin-bottom: 5px;
            }
            
            .related-category {
                font-size: 11px;
                padding: 2px 5px;
            }
            

            
            .tags-section {
                margin-bottom: 25px;
            }
            
            .tags-container {
                gap: 16px;
            }
            
            .tag-item {
                padding: 6px 12px;
                font-size: 12px;
                min-width: 70px;
            }
            
            .btn-decorator {
                width: 30%;
            }
            
            .btn-wrapper .action-btn {
                width: 70%;
            }
            
            .btn-secondary-wrapper .btn-decorator {
                width: 50%;
            }
            
            .btn-secondary-wrapper .action-btn {
                width: 50%;
            }
            
            .btn-navigation-wrapper .btn-decorator {
                width: 65%;
            }
            
            .btn-navigation-wrapper .action-btn {
                width: 35%;
            }
        }
        
        @media (max-width: 480px) {
            .building-name {
                font-size: 2rem;
            }
            
            .hero-content {
                padding: 15px 15px;
            }
            
            .app-title {
                font-size: 11px;
                padding: 4px 8px;
                margin-bottom: 6px;
                letter-spacing: 0.3px;
                max-width: 95%;
            }
            
            .floating-info {
                padding: 5px 8px;
                font-size: 10px;
            }
            
            .info-value {
                font-size: 11px;
            }
            
            .info-icon {
                font-size: 13px;
            }
            
            .featured-badge {
                padding: 4px 8px;
                font-size: 12px;
                margin-left: 12px;
                top: -9px;
                gap: 2px;
            }
            
            .info-section-wrapper {
                gap: 10px;
                margin: 0 0 25px 0;
            }
            
            .info-horizontal-list {
                gap: 10px;
                padding: 10px;
                max-width: calc(100% - 50px);
            }
            
            .info-expand-btn {
                width: 40px;
                height: 40px;
            }
            
            .arrow-icon {
                font-size: 16px;
            }
            
            .info-card {
                min-width: 140px;
                padding: 8px 12px;
            }
            
            .info-card-header {
                gap: 5px;
                margin-bottom: 3px;
            }
            
            .info-card-icon {
                font-size: 16px;
            }
            
            .info-card-title {
                font-size: 13px;
            }
            
            .info-card-desc {
                font-size: 12px;
            }
            
            .content-section {
                padding: 30px 15px;
                border-radius: 18px 18px 0 0;
                margin-top: -12px;
            }
            
            .tags-section {
                margin-bottom: 20px;
            }
            
            .tags-container {
                gap: 12px;
            }
            
            .tag-item {
                padding: 5px 10px;
                font-size: 11px;
                border-radius: 16px;
                min-width: 60px;
            }
            
            .action-btn {
                height: 55px;
                font-size: 14px;
                border-radius: 14px;
            }
            
            .action-btn {
                padding: 16px 18px;
                font-size: 14px;
                height: 55px;
            }
            
            .btn-decorator {
                width: 30%;
                height: 55px;
                border-radius: 11px;
            }
            
            .btn-wrapper {
                gap: 6px;
            }
            
            .btn-wrapper .action-btn {
                width: 70%;
            }
            
            .btn-secondary-wrapper .btn-decorator {
                width: 50%;
            }
            
            .btn-secondary-wrapper .action-btn {
                width: 50%;
            }
            
            .btn-navigation-wrapper .btn-decorator {
                width: 65%;
            }
            
            .btn-navigation-wrapper .action-btn {
                width: 35%;
            }
            
            .action-section {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .related-section {
                padding: 18px;
                margin-bottom: 25px;
                border-radius: 16px;
            }
            
            .related-header {
                margin-bottom: 14px;
                gap: 8px;
            }
            
            .related-title {
                font-size: 18px;
                margin: 0;
            }
            
            .related-swipe-hint {
                font-size: 10px;
            }
            
            .related-grid {
                gap: 10px;
                padding: 0 0 5px 0;
            }
            
            .related-item {
                min-width: 140px;
                max-width: 140px;
            }
            
            .related-image {
                height: 80px;
            }
            
            .related-content {
                padding: 8px;
            }
            
            .related-name {
                font-size: 12px;
                margin-bottom: 4px;
            }
            
            .related-category {
                font-size: 10px;
                padding: 2px 4px;
            }
        }
        
        @media (max-width: 360px) {
            .floating-info {
                padding: 4px 6px;
                font-size: 9px;
            }
            
            .floating-info.top-left,
            .floating-info.top-right {
                top: 12px;
            }
            
            .floating-info.top-left,
            .floating-info.bottom-left {
                left: 12px;
            }
            
            .floating-info.top-right,
            .floating-info.bottom-right {
                right: 12px;
            }
            
            .floating-info.bottom-left,
            .floating-info.bottom-right {
                bottom: 60px;
            }
            
            .info-value {
                font-size: 10px;
            }
            
            .info-icon {
                font-size: 12px;
            }
            
            .featured-badge {
                padding: 3px 6px;
                font-size: 10px;
                margin-left: 8px;
                top: -6px;
                gap: 2px;
            }
            
            .info-section-wrapper {
                gap: 8px;
                margin: 0 0 20px 0;
            }
            
            .info-horizontal-list {
                gap: 8px;
                padding: 8px;
                max-width: calc(100% - 45px);
            }
            
            .info-expand-btn {
                width: 35px;
                height: 35px;
            }
            
            .arrow-icon {
                font-size: 14px;
            }
            
            .info-card {
                min-width: 120px;
                padding: 6px 10px;
            }
            
            .info-card-header {
                gap: 4px;
                margin-bottom: 2px;
            }
            
            .info-card-icon {
                font-size: 14px;
            }
            
            .info-card-title {
                font-size: 12px;
            }
            
            .info-card-desc {
                font-size: 11px;
            }
            
            .tags-section {
                margin-bottom: 18px;
            }
            
            .related-header {
                margin-bottom: 12px;
                gap: 6px;
                flex-wrap: wrap;
            }
            
            .related-title {
                font-size: 16px;
            }
            
            .related-title::before {
                font-size: 18px;
            }
            
            .related-swipe-hint {
                font-size: 9px;
                opacity: 0.7;
            }
            
            .tags-container {
                gap: 10px;
            }
            
            .tag-item {
                padding: 4px 8px;
                font-size: 10px;
                border-radius: 14px;
                min-width: 50px;
            }
            
            .action-btn {
                padding: 14px 16px;
                height: 50px;
                font-size: 13px;
                border-radius: 12px;
            }
            
            .btn-decorator {
                width: 30%;
                height: 50px;
                border-radius: 10px;
            }
            
            .btn-wrapper {
                gap: 5px;
            }
            
            .btn-wrapper .action-btn {
                width: 70%;
            }
            
            .btn-secondary-wrapper .btn-decorator {
                width: 50%;
            }
            
            .btn-secondary-wrapper .action-btn {
                width: 50%;
            }
            
            .btn-navigation-wrapper .btn-decorator {
                width: 65%;
            }
            
            .btn-navigation-wrapper .action-btn {
                width: 35%;
            }
            
            .action-section {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
        
        /* 弹窗移动端响应式 */
        @media (max-width: 768px) {
            .info-modal-content {
                min-width: auto;
                width: 95%;
                max-width: 95%;
                height: 60vh;
                max-height: 60vh;
                margin: 20px;
            }
            
            .info-modal-float-btn {
                padding: 12px 25px 20px;
                border-radius: 0 0 20px 20px;
                margin-top: auto;
            }
            
            .description-toggle-btn {
                padding: 12px 18px;
                font-size: 15px;
                gap: 8px;
                border-radius: 12px;
            }
            
            .btn-icon {
                font-size: 18px;
            }
            
            .info-modal-header {
                padding: 20px 25px 15px;
                border-radius: 20px 20px 0 0;
            }
            
            .info-modal-header h3 {
                font-size: 20px;
            }
            
            .info-modal-close {
                width: 35px;
                height: 35px;
                font-size: 20px;
            }
            
            .info-modal-body {
                padding: 15px 25px 25px;
            }
            
            .info-modal-item {
                gap: 15px;
                padding: 15px;
            }
            
            .info-modal-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
            
            .info-modal-title {
                font-size: 16px;
            }
            
            .info-modal-desc {
                font-size: 14px;
            }
        }
        
        @media (max-width: 480px) {
            .info-modal-content {
                width: 98%;
                height: 65vh;
                max-height: 65vh;
                margin: 10px;
            }
            
            .info-modal-float-btn {
                padding: 10px 20px 18px;
                border-radius: 0 0 18px 18px;
                margin-top: auto;
            }
            
            .description-toggle-btn {
                padding: 10px 15px;
                font-size: 14px;
                gap: 6px;
                border-radius: 10px;
            }
            
            .btn-icon {
                font-size: 16px;
            }
            
            .info-modal-header {
                padding: 15px 20px 12px;
                border-radius: 18px 18px 0 0;
            }
            
            .info-modal-header h3 {
                font-size: 18px;
            }
            
            .info-modal-close {
                width: 30px;
                height: 30px;
                font-size: 18px;
            }
            
            .info-modal-body {
                padding: 12px 20px 20px;
            }
            
            .info-modal-item {
                gap: 12px;
                padding: 12px;
            }
            
            .info-modal-icon {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
            
            .info-modal-title {
                font-size: 14px;
                margin-bottom: 6px;
            }
            
            .info-modal-desc {
                font-size: 13px;
            }
            
            .info-modal-float-btn {
                padding: 12px 25px 20px;
            }
            
            .description-toggle-btn {
                padding: 12px 18px;
                font-size: 15px;
                gap: 8px;
            }
            
            .btn-icon {
                font-size: 18px;
            }
        }
        
        /* 加载动画 */
        .loading {
            opacity: 0;
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* 悬停效果 */
        .hover-lift {
            transition: transform 0.3s ease;
        }
        
        .hover-lift:hover {
            transform: translateY(-2px);
        }
        

        

    </style>
</head>
<body>
    <div class="page-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-background" id="heroBackground"></div>
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <div class="app-title">智"绘"景点·<strong><?php echo htmlspecialchars($categoryName); ?></strong></div>
                <div style="display: flex; align-items: center; flex-wrap: wrap; justify-content: center; gap: 0; position: relative;">
                    <h1 class="building-name"><?php echo htmlspecialchars($building['name']); ?></h1>
                    <?php if ($building['is_featured']): ?>
                    <div class="featured-badge">
                        <span>🔥</span>
                        <span><?php 
                            $rating = isset($building['rating']) && $building['rating'] ? 
                                     number_format($building['rating'], 1) : '4.8';
                            echo $rating;
                        ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($building['location']): ?>
                <div class="location-badge">
                    <span>📍</span>
                    <?php echo htmlspecialchars($building['location']); ?>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (count($imageGallery) > 1): ?>
            <div class="gallery-navigation">
                <?php foreach ($imageGallery as $index => $image): ?>
                <div class="gallery-dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="changeBackground(<?php echo $index; ?>)"></div>
                <?php endforeach; ?>
            </div>
            
            <!-- 滑动指示器 -->
            <div class="swipe-indicator left" id="swipeLeft">
                <div class="swipe-arrow">‹</div>
            </div>
            <div class="swipe-indicator right" id="swipeRight">
                <div class="swipe-arrow">›</div>
            </div>
            <?php endif; ?>
            
            <!-- 悬浮信息卡片 -->
            <div class="floating-info top-right">
                <div class="info-label">阅读量</div>
                <div class="info-value centered">
                    <span><?php echo number_format($building['visit_count'] + 1); ?></span>
                </div>
            </div>
            
        </div>
        
        <!-- Content Section -->
        <div class="content-section">
            <!-- 景点标签 -->
            <?php if (!empty($spotTags)): ?>
            <div class="tags-section">
                <div class="tags-container">
                    <?php foreach ($spotTags as $tag): ?>
                    <span class="tag-item"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 景点详细信息 -->
            <?php if ($building['opening_hours'] || $building['ticket_price'] || $building['suggested_visit_time'] || $building['best_season']): ?>
            <div class="info-section-wrapper">
                <div class="info-horizontal-list">
                    <?php if ($building['opening_hours']): ?>
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">🕐</div>
                            <div class="info-card-title">开放时间</div>
                        </div>
                        <div class="info-card-desc"><?php echo htmlspecialchars($building['opening_hours']); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($building['ticket_price']): ?>
                    <div class="info-card <?php echo $ticketInfo['is_free'] ? 'free-ticket' : 'paid-ticket'; ?>">
                        <div class="info-card-header">
                            <div class="info-card-icon"><?php echo $ticketInfo['is_free'] ? '🆓' : '🎫'; ?></div>
                            <div class="info-card-title"><?php echo htmlspecialchars($ticketInfo['title']); ?></div>
                        </div>
                        <div class="info-card-desc"><?php echo htmlspecialchars($ticketInfo['content']); ?></div>
                    </div>
                    <?php endif; ?>

                </div>
                <button class="info-expand-btn" onclick="toggleInfoModal()">
                    <span class="arrow-icon">›</span>
                </button>
            </div>
            
            <!-- 景点信息弹窗 -->
            <div class="info-modal" id="infoModal">
                <div class="info-modal-overlay" onclick="closeInfoModal()"></div>
                <div class="info-modal-content">
                    <div class="info-modal-header">
                        <h3>景点详细信息</h3>
                        <button class="info-modal-close" onclick="closeInfoModal()">×</button>
                    </div>
                    <div class="info-modal-body">
                        <?php if ($building['opening_hours']): ?>
                        <div class="info-modal-item">
                            <div class="info-modal-icon">🕐</div>
                            <div class="info-modal-text">
                                <div class="info-modal-title">开放时间</div>
                                <div class="info-modal-desc"><?php echo htmlspecialchars($building['opening_hours']); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($building['ticket_price']): ?>
                        <div class="info-modal-item <?php echo $ticketInfo['is_free'] ? 'free-ticket-modal' : 'paid-ticket-modal'; ?>">
                            <div class="info-modal-icon"><?php echo $ticketInfo['is_free'] ? '🆓' : '🎫'; ?></div>
                            <div class="info-modal-text">
                                <div class="info-modal-title"><?php echo htmlspecialchars($ticketInfo['title']); ?></div>
                                <div class="info-modal-desc"><?php echo htmlspecialchars($ticketInfo['content']); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($building['suggested_visit_time']): ?>
                        <div class="info-modal-item">
                            <div class="info-modal-icon">⏰</div>
                            <div class="info-modal-text">
                                <div class="info-modal-title">建议游玩时间</div>
                                <div class="info-modal-desc"><?php echo htmlspecialchars($building['suggested_visit_time']); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($building['best_season']): ?>
                        <div class="info-modal-item">
                            <div class="info-modal-icon">🌸</div>
                            <div class="info-modal-text">
                                <div class="info-modal-title">最佳游览季节</div>
                                <div class="info-modal-desc"><?php echo htmlspecialchars($building['best_season']); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- 景点简介区域 -->
                        <?php if ($building['description']): ?>
                        <div class="info-modal-description" id="modalDescription" style="display: none;">
                            <div class="info-modal-item" style="border: none; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); margin-top: 20px; border-radius: 15px; padding: 25px; position: relative;">
                                <div class="info-modal-icon" style="background: linear-gradient(135deg, #0ea5e9, #3b82f6); color: white; border-radius: 12px; font-size: 28px;">📖</div>
                                <div class="info-modal-text">
                                    <div class="info-modal-title" style="color: #0ea5e9; font-size: 20px; margin-bottom: 12px;">景点简介</div>
                                    <div class="info-modal-desc" style="line-height: 1.8; font-size: 15px; text-align: justify; color: #334155;"><?php echo nl2br(htmlspecialchars($building['description'])); ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                    
                    <!-- 悬浮按钮 -->
                    <?php if ($building['description']): ?>
                    <div class="info-modal-float-btn">
                        <button class="description-toggle-btn" id="descriptionToggleBtn" onclick="toggleDescription()">
                            <span class="btn-icon">📖</span>
                            <span class="btn-text">查看简介</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            

            
            <!-- 相关景点 -->
            <?php if (!empty($relatedBuildings)): ?>
            <div class="related-section">
                <div class="related-header">
                    <h3 class="related-title">相关景点</h3>
                    <span class="related-swipe-hint">← 左滑查看更多</span>
                </div>
                <div class="related-grid">
                    <?php foreach ($relatedBuildings as $related): ?>
                    <div class="related-item" onclick="window.open('<?php echo BASE_URL; ?>/share.php?id=<?php echo $related['id']; ?>', '_blank')">
                        <div class="related-image" style="background-image: url('<?php echo htmlspecialchars($related['processed_image'] ?? ''); ?>');"></div>
                        <div class="related-content">
                            <h4 class="related-name"><?php echo htmlspecialchars($related['name']); ?></h4>
                            <div class="related-category"><?php echo htmlspecialchars($categoryName); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="action-section">
                <div class="btn-wrapper btn-primary-wrapper">
                    <div class="btn-decorator"></div>
                    <a href="#" class="action-btn btn-primary" onclick="openApp()">
                        🔍 开启AR导览体验
                    </a>
                </div>
                <div class="btn-wrapper btn-secondary-wrapper">
                    <div class="btn-decorator"></div>
                    <a href="#" class="action-btn btn-secondary" onclick="share()">
                        📤 分享给朋友
                    </a>
                </div>
                <?php if ($building['longitude'] && $building['latitude']): ?>
                <div class="btn-wrapper btn-navigation-wrapper">
                    <div class="btn-decorator"></div>
                    <button class="action-btn btn-navigation" onclick="openMap()">
                        🧭 前往这里
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">智"绘"日照</div>
            <div class="footer-text">虚实共生·智绘日照</div>
            <div class="footer-info">© 2025 智"绘"景点 · 让历史文化触手可及</div>
            <div class="footer-decorative">
                <div class="footer-dot"></div>
                <div class="footer-dot"></div>
                <div class="footer-dot"></div>
            </div>
        </div>
    </div>
    
    <script>
        // 图片数据
        const images = <?php echo json_encode($imageGallery); ?>;
        let currentImageIndex = 0;
        let touchStartX = 0;
        let touchEndX = 0;
        let isTransitioning = false;
        
        // 页面加载完成后的处理
        document.addEventListener('DOMContentLoaded', function() {
            // 记录页面访问
            console.log('景点分享页面加载完成:', <?php echo $buildingId; ?>);
            
            // 调试图片信息
            console.log('图片调试信息:');
            console.log('主图片:', images.length > 0 ? images[0] : '无图片');
            console.log('图片集合:', images);
            console.log('图片数量:', images.length);
            
            // 设置初始背景图片
            const heroBackground = document.getElementById('heroBackground');
            if (heroBackground) {
                if (images.length > 0) {
                    console.log('开始设置背景图片:', images[0]);
                    setBackgroundImage(heroBackground, images[0]);
                    
                    // 初始化触摸事件
                    initTouchEvents();
                    
                    // 延迟隐藏滑动指示器
                    setTimeout(hideSwipeIndicators, 3000);
                } else {
                    console.log('没有图片，使用默认背景');
                    heroBackground.style.background = 'linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%)';
                }
            } else {
                console.error('未找到heroBackground元素');
            }
            
            // 测试图片是否可访问
            if (images.length > 0) {
                testImageAccess(images[0]);
            }
            
            // 添加滚动视差效果
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const heroBackground = document.getElementById('heroBackground');
                if (heroBackground) {
                    heroBackground.style.transform = `translateY(${scrolled * 0.5}px) scale(1.05)`;
                }
            });
            
            // 检测微信浏览器
            if (navigator.userAgent.toLowerCase().includes('micromessenger')) {
                console.log('检测到微信浏览器');
            }
            
            // 初始化按钮点击变色效果
            initButtonColorEffects();
            
            // 页面加载动画
            document.body.classList.add('loading');
            
            // 处理相关景点图片加载错误
            const relatedImages = document.querySelectorAll('.related-image');
            relatedImages.forEach(imageDiv => {
                const bgImage = imageDiv.style.backgroundImage;
                if (bgImage && bgImage !== 'none') {
                    const imageUrl = bgImage.slice(5, -2); // 移除 url(" ") 包装
                    const img = new Image();
                    img.onerror = function() {
                        console.warn('相关景点图片加载失败:', imageUrl);
                        imageDiv.style.background = 'linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%)';
                        imageDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #64748b; font-size: 14px;">图片加载失败</div>';
                    };
                    img.src = imageUrl;
                }
            });
        });
        
        // 初始化按钮点击变色效果
        function initButtonColorEffects() {
            const buttonWrappers = document.querySelectorAll('.btn-wrapper');
            
            buttonWrappers.forEach((wrapper, index) => {
                // 为装饰矩形单独添加点击事件
                const decorator = wrapper.querySelector('.btn-decorator');
                if (decorator) {
                    // 点击事件 - 颜色切换和动画
                    decorator.addEventListener('click', function(e) {
                        e.preventDefault(); // 阻止默认行为
                        e.stopPropagation(); // 阻止事件冒泡到按钮
                        e.stopImmediatePropagation(); // 停止事件传播
                        
                        // 触发装饰矩形专属动画
                        triggerDecoratorAnimation(decorator, wrapper, index);
                        
                        return false; // 确保不触发其他事件
                    });
                    
                    // 鼠标按下事件 - 按压效果
                    decorator.addEventListener('mousedown', function(e) {
                        e.stopPropagation();
                        decorator.style.transform = 'scale(0.95)';
                    });
                    
                    // 鼠标松开事件 - 恢复
                    decorator.addEventListener('mouseup', function(e) {
                        e.stopPropagation();
                        setTimeout(() => {
                            if (!decorator.classList.contains('clicked-animation')) {
                                decorator.style.transform = '';
                            }
                        }, 100);
                    });
                    
                    // 鼠标离开事件 - 恢复
                    decorator.addEventListener('mouseleave', function(e) {
                        if (!decorator.classList.contains('clicked-animation')) {
                            decorator.style.transform = '';
                        }
                    });
                    
                    // 移动端触摸支持
                    decorator.addEventListener('touchstart', function(e) {
                        e.stopPropagation();
                        decorator.style.transform = 'scale(0.95)';
                    }, { passive: true });
                    
                    decorator.addEventListener('touchend', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        
                        // 触发装饰矩形专属动画
                        triggerDecoratorAnimation(decorator, wrapper, index);
                        
                        return false;
                    });
                    
                    decorator.addEventListener('touchcancel', function(e) {
                        e.stopPropagation();
                        if (!decorator.classList.contains('clicked-animation')) {
                            decorator.style.transform = '';
                        }
                    });
                    
                    // 添加鼠标悬停提示效果
                    decorator.style.cursor = 'pointer';
                    decorator.title = '点击切换颜色和动画';
                }
                
                // 确保右侧按钮功能不受影响
                const actionBtn = wrapper.querySelector('.action-btn');
                if (actionBtn) {
                    // 阻止装饰矩形点击事件影响按钮
                    actionBtn.addEventListener('click', function(e) {
                        // 如果点击来自装饰矩形，则阻止
                        if (e.target.closest('.btn-decorator')) {
                            e.stopPropagation();
                            return false;
                        }
                        // 正常的按钮点击逻辑继续执行
                    });
                }
            });
        }
        
        // 触发装饰矩形专属动画
        function triggerDecoratorAnimation(decorator, wrapper, index) {
            // 添加涟漪效果
            addRippleEffect(decorator);
            
            // 添加点击动画
            decorator.classList.add('clicked-animation');
            
            // 切换颜色状态
            const isClicked = wrapper.classList.contains('clicked');
            
            if (isClicked) {
                // 恢复原始颜色
                wrapper.classList.remove('clicked');
                showColorChangeNotification('已恢复原始颜色', 'info');
            } else {
                // 应用新颜色
                wrapper.classList.add('clicked');
                const colorNames = ['粉红色', '青绿色', '深青色'];
                showColorChangeNotification(`已切换至${colorNames[index]}主题`, 'success');
            }
            
            // 触觉反馈（支持的设备）
            if (navigator.vibrate) {
                navigator.vibrate([30, 10, 30]); // 双重震动
            }
            
            // 移除动画类
            setTimeout(() => {
                decorator.classList.remove('clicked-animation');
                decorator.style.transform = ''; // 确保变换状态清除
            }, 600);
        }
        
        // 添加涟漪效果
        function addRippleEffect(decorator) {
            // 移除之前的涟漪效果
            decorator.classList.remove('ripple-effect');
            
            // 强制重绘
            void decorator.offsetWidth;
            
            // 添加涟漪效果
            decorator.classList.add('ripple-effect');
            
            // 移除涟漪效果类
            setTimeout(() => {
                decorator.classList.remove('ripple-effect');
            }, 800);
        }
        
        // 切换按钮装饰矩形颜色（简化版，用于其他地方）
        function toggleButtonColor(wrapper, index) {
            const isClicked = wrapper.classList.contains('clicked');
            
            if (isClicked) {
                // 恢复原始颜色
                wrapper.classList.remove('clicked');
                showColorChangeNotification('已恢复原始颜色', 'info');
            } else {
                // 应用新颜色
                wrapper.classList.add('clicked');
                const colorNames = ['粉红色', '青绿色', '深青色'];
                showColorChangeNotification(`已切换至${colorNames[index]}主题`, 'success');
            }
        }
        
        // 显示颜色变化通知
        function showColorChangeNotification(message, type) {
            // 创建小型通知
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 80px;
                right: 20px;
                padding: 8px 15px;
                background: ${type === 'success' ? '#10b981' : '#6b7280'};
                color: white;
                border-radius: 20px;
                font-size: 13px;
                font-weight: 500;
                z-index: 9999;
                transform: translateX(100%);
                transition: transform 0.3s ease, opacity 0.3s ease;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                max-width: 200px;
                text-align: center;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            // 显示动画
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 50);
            
            // 自动隐藏
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                notification.style.opacity = '0';
                setTimeout(() => {
                    if (document.body.contains(notification)) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, 2000);
        }
        
        // 初始化触摸事件
        function initTouchEvents() {
            const heroSection = document.querySelector('.hero-section');
            if (!heroSection || images.length <= 1) return;
            
            // 触摸开始
            heroSection.addEventListener('touchstart', function(e) {
                touchStartX = e.changedTouches[0].screenX;
                showSwipeIndicators();
            }, { passive: true });
            
            // 触摸移动
            heroSection.addEventListener('touchmove', function(e) {
                // 阻止默认滚动行为，如果是水平滑动
                const touchCurrentX = e.changedTouches[0].screenX;
                const deltaX = Math.abs(touchCurrentX - touchStartX);
                const deltaY = Math.abs(e.changedTouches[0].screenY - (e.changedTouches[0].screenY || touchStartX));
                
                if (deltaX > deltaY) {
                    e.preventDefault();
                }
            }, { passive: false });
            
            // 触摸结束
            heroSection.addEventListener('touchend', function(e) {
                touchEndX = e.changedTouches[0].screenX;
                handleSwipe();
                setTimeout(hideSwipeIndicators, 1000);
            }, { passive: true });
            
            // 鼠标事件（桌面端）
            heroSection.addEventListener('mousedown', function(e) {
                touchStartX = e.screenX;
                showSwipeIndicators();
            });
            
            heroSection.addEventListener('mouseup', function(e) {
                touchEndX = e.screenX;
                handleSwipe();
                setTimeout(hideSwipeIndicators, 1000);
            });
            
            // 键盘事件
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    changeBackgroundDirection('prev');
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    changeBackgroundDirection('next');
                }
            });
        }
        
        // 处理滑动手势
        function handleSwipe() {
            if (isTransitioning) return;
            
            const minSwipeDistance = 50;
            const deltaX = touchEndX - touchStartX;
            
            if (Math.abs(deltaX) > minSwipeDistance) {
                if (deltaX > 0) {
                    // 向右滑动 - 上一张
                    changeBackgroundDirection('prev');
                } else {
                    // 向左滑动 - 下一张
                    changeBackgroundDirection('next');
                }
            }
        }
        
        // 改变背景图片方向
        function changeBackgroundDirection(direction) {
            if (isTransitioning || images.length <= 1) return;
            
            let newIndex;
            if (direction === 'next') {
                newIndex = (currentImageIndex + 1) % images.length;
            } else {
                newIndex = currentImageIndex === 0 ? images.length - 1 : currentImageIndex - 1;
            }
            
            changeBackground(newIndex);
        }
        
        // 显示滑动指示器
        function showSwipeIndicators() {
            const leftIndicator = document.getElementById('swipeLeft');
            const rightIndicator = document.getElementById('swipeRight');
            
            if (leftIndicator) leftIndicator.classList.remove('hidden');
            if (rightIndicator) rightIndicator.classList.remove('hidden');
        }
        
        // 隐藏滑动指示器
        function hideSwipeIndicators() {
            const leftIndicator = document.getElementById('swipeLeft');
            const rightIndicator = document.getElementById('swipeRight');
            
            if (leftIndicator) leftIndicator.classList.add('hidden');
            if (rightIndicator) rightIndicator.classList.add('hidden');
        }
        
        // 设置背景图片并处理加载错误
        function setBackgroundImage(element, imageUrl) {
            console.log('setBackgroundImage调用:', imageUrl);
            
            if (!element) {
                console.error('元素不存在，无法设置背景图片');
                return;
            }
            
            if (!imageUrl) {
                console.error('图片URL为空');
                element.style.background = 'linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%)';
                return;
            }
            
            // 创建一个新的Image对象来预加载图片
            const img = new Image();
            img.onload = function() {
                console.log('✅ 图片预加载成功:', imageUrl);
                // 添加平滑过渡效果
                element.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
                element.style.backgroundImage = `url('${imageUrl}')`;
                element.style.backgroundSize = 'cover';
                element.style.backgroundPosition = 'center';
                console.log('✅ 背景图片设置完成');
            };
            img.onerror = function() {
                console.error('❌ 图片预加载失败:', imageUrl);
                // 图片加载失败时使用渐变背景
                element.style.background = 'linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%)';
            };
            img.src = imageUrl;
        }
        
        // 切换背景图片
        function changeBackground(index) {
            if (index >= 0 && index < images.length && !isTransitioning) {
                isTransitioning = true;
                currentImageIndex = index;
                
                const heroBackground = document.getElementById('heroBackground');
                if (heroBackground) {
                    // 添加淡出效果
                    heroBackground.style.opacity = '0.8';
                    
                    setTimeout(() => {
                        setBackgroundImage(heroBackground, images[index]);
                        
                        // 恢复透明度
                        setTimeout(() => {
                            heroBackground.style.opacity = '1';
                            isTransitioning = false;
                        }, 200);
                    }, 200);
                }
                
                // 更新导航点
                const dots = document.querySelectorAll('.gallery-dot');
                dots.forEach((dot, i) => {
                    dot.classList.toggle('active', i === index);
                });
                
                // 触觉反馈（支持的设备）
                if (navigator.vibrate) {
                    navigator.vibrate(50);
                }
            }
        }
        
        // 自动轮播
        if (images.length > 1) {
            setInterval(() => {
                currentImageIndex = (currentImageIndex + 1) % images.length;
                changeBackground(currentImageIndex);
            }, 6000);
        }
        
        // 打开App
        function openApp() {
            // 尝试打开App的深度链接
            const appUrl = 'jinzhongheritage://spot/<?php echo $buildingId; ?>';
            const fallbackUrl = 'https://www.zwolno.icu/archives/134/';
            
            // 创建隐藏的iframe尝试打开App
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = appUrl;
            document.body.appendChild(iframe);
            
            // 延迟后移除iframe并检查是否需要跳转到下载页面
            setTimeout(() => {
                document.body.removeChild(iframe);
                if (confirm('未检测到已安装的应用，是否前往下载页面？')) {
                    window.open(fallbackUrl, '_blank');
                }
            }, 1000);
        }
        
        // 分享功能
        function share() {
            if (navigator.share) {
                // 使用原生分享API
                navigator.share({
                    title: '<?php echo addslashes($shareTitle); ?>',
                    text: '<?php echo addslashes($shareDescription); ?>',
                    url: '<?php echo $shareUrl; ?>'
                }).catch(err => console.log('分享失败:', err));
            } else {
                // 复制链接到剪贴板
                if (navigator.clipboard) {
                    navigator.clipboard.writeText('<?php echo $shareUrl; ?>').then(() => {
                        showNotification('链接已复制到剪贴板！', 'success');
                    });
                } else {
                    // 降级方案
                    prompt('请复制以下链接分享：', '<?php echo $shareUrl; ?>');
                }
            }
        }
        
        // 打开地图 - 直接跳转高德地图
        function openMap() {
            const lat = <?php echo $building['latitude'] ?: 0; ?>;
            const lng = <?php echo $building['longitude'] ?: 0; ?>;
            const buildingName = '<?php echo addslashes($building['name']); ?>';
            
            if (!lat || !lng) {
                showNotification('暂无位置信息', 'error');
                return;
            }
            
            // 直接跳转到高德地图网页版
            const amapUrl = `https://uri.amap.com/navigation?to=${lng},${lat},${encodeURIComponent(buildingName)}&mode=car&policy=1&src=webapp&coordinate=gaode&callnative=0`;
            
            // 显示跳转提示
            showNotification('正在跳转到高德地图...', 'info');
            
            // 延迟跳转，让用户看到提示
            setTimeout(() => {
                window.open(amapUrl, '_blank');
            }, 500);
        }
        

        
        // 复制坐标功能
        function copyLocation() {
            const lat = <?php echo $building['latitude'] ?: 0; ?>;
            const lng = <?php echo $building['longitude'] ?: 0; ?>;
            const buildingName = '<?php echo addslashes($building['name']); ?>';
            
            if (!lat || !lng) {
                showNotification('无坐标信息可复制', 'error');
                return;
            }
            
            const locationText = `${buildingName}\n经度：${lng}\n纬度：${lat}\n坐标：${lat},${lng}`;
            
            if (navigator.clipboard) {
                navigator.clipboard.writeText(locationText).then(() => {
                    showNotification('坐标信息已复制到剪贴板！', 'success');
                }).catch(() => {
                    fallbackCopyToClipboard(locationText);
                });
            } else {
                fallbackCopyToClipboard(locationText);
            }
        }
        
        // 降级复制方案
        function fallbackCopyToClipboard(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showNotification('坐标信息已复制到剪贴板！', 'success');
                } else {
                    throw new Error('复制失败');
                }
            } catch (err) {
                // 最后的降级方案：显示弹窗让用户手动复制
                prompt('请手动复制以下坐标信息：', text);
            }
            
            document.body.removeChild(textArea);
        }
        
        // 增强通知功能，支持更多类型
        function showNotification(message, type = 'info', duration = 3000) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            const colors = {
                success: '#10b981',
                error: '#ef4444',
                warning: '#f59e0b',
                info: '#3b82f6'
            };
            
            const icons = {
                success: '✅',
                error: '❌',
                warning: '⚠️',
                info: 'ℹ️'
            };
            
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                background: ${colors[type] || colors.info};
                color: white;
                border-radius: 10px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                z-index: 9999;
                font-weight: 500;
                transform: translateX(100%);
                transition: transform 0.3s ease;
                max-width: 300px;
                display: flex;
                align-items: center;
                gap: 8px;
            `;
            
            notification.innerHTML = `
                <span style="font-size: 16px;">${icons[type] || icons.info}</span>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            // 显示动画
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // 自动隐藏
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (document.body.contains(notification)) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, duration);
            
            // 点击关闭
            notification.addEventListener('click', () => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (document.body.contains(notification)) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            });
        }
        
        // 测试图片是否可访问
        function testImageAccess(imageUrl) {
            const img = new Image();
            img.onload = function() {
                console.log('✅ 图片加载成功:', imageUrl);
                console.log('图片尺寸:', this.naturalWidth, 'x', this.naturalHeight);
            };
            img.onerror = function() {
                console.error('❌ 图片加载失败:', imageUrl);
                console.log('请检查图片路径是否正确');
                
                // 尝试分析路径
                if (imageUrl.includes('undefined') || imageUrl.includes('null')) {
                    console.error('图片路径包含无效值');
                } else if (!imageUrl.startsWith('http')) {
                    console.error('图片路径可能不是完整URL');
                } else {
                    console.error('图片可能不存在或无法访问');
                }
            };
            img.src = imageUrl;
        }
        
        // 弹窗控制函数
        function toggleInfoModal() {
            const modal = document.getElementById('infoModal');
            if (modal.classList.contains('show')) {
                closeInfoModal();
            } else {
                openInfoModal();
            }
        }
        
        function openInfoModal() {
            const modal = document.getElementById('infoModal');
            const galleryNav = document.querySelector('.gallery-navigation');
            
            modal.classList.add('show');
            document.body.style.overflow = 'hidden'; // 禁止背景滚动
            
            // 隐藏图片指示器
            if (galleryNav) {
                galleryNav.style.opacity = '0';
                galleryNav.style.visibility = 'hidden';
            }
        }
        
        function closeInfoModal() {
            const modal = document.getElementById('infoModal');
            const galleryNav = document.querySelector('.gallery-navigation');
            
            modal.classList.remove('show');
            document.body.style.overflow = ''; // 恢复背景滚动
            
            // 恢复图片指示器显示
            if (galleryNav) {
                galleryNav.style.opacity = '1';
                galleryNav.style.visibility = 'visible';
            }
            
            // 重置简介状态
            resetDescriptionState();
        }
        
        // 按ESC键关闭弹窗
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeInfoModal();
            }
        });
        
        // 控制简介的显示隐藏
        function toggleDescription() {
            const description = document.getElementById('modalDescription');
            const toggleBtn = document.getElementById('descriptionToggleBtn');
            const btnText = toggleBtn.querySelector('.btn-text');
            const btnIcon = toggleBtn.querySelector('.btn-icon');
            
            if (!description) return;
            
            if (description.style.display === 'none' || description.style.display === '') {
                // 显示简介
                description.style.display = 'block';
                description.classList.remove('hiding');
                toggleBtn.classList.add('expanded');
                btnText.textContent = '收起简介';
                btnIcon.textContent = '📖';
                
                // 等待展开动画完成后再滚动
                setTimeout(() => {
                    // 获取弹窗主体滚动容器
                    const modalBody = description.closest('.info-modal-body');
                    if (modalBody) {
                        // 获取简介在主体容器中的位置
                        const descriptionOffsetTop = description.offsetTop;
                        const modalBodyHeight = modalBody.offsetHeight;
                        
                        // 计算让简介标题显示在弹窗顶部附近的滚动位置
                        // 增加更多滚动距离，确保简介能完全滚动到顶部
                        const extraScroll = 70; // 额外增加100px的滚动距离
                        const targetScrollTop = descriptionOffsetTop - (modalBodyHeight * 0.1) + extraScroll; // 让简介出现在上方10%的位置并额外滚动
                        
                        console.log('增强滚动调试信息:', {
                            descriptionOffsetTop,
                            modalBodyHeight,
                            extraScroll,
                            targetScrollTop,
                            currentScrollTop: modalBody.scrollTop,
                            scrollDistance: targetScrollTop - modalBody.scrollTop,
                            totalScrollHeight: modalBody.scrollHeight
                        });
                        
                        // 滚动到目标位置
                        modalBody.scrollTo({
                            top: Math.max(0, targetScrollTop),
                            behavior: 'smooth'
                        });
                    }
                }, 375); // 在动画进行到75%时开始滚动，创造平滑移动效果
            } else {
                // 隐藏简介
                description.classList.add('hiding');
                toggleBtn.classList.remove('expanded');
                btnText.textContent = '查看简介';
                btnIcon.textContent = '📖';
                
                // 动画结束后隐藏元素
                setTimeout(() => {
                    description.style.display = 'none';
                    description.classList.remove('hiding');
                }, 300);
            }
        }
        
        // 重置简介状态（关闭弹窗时）
        function resetDescriptionState() {
            const description = document.getElementById('modalDescription');
            const toggleBtn = document.getElementById('descriptionToggleBtn');
            
            if (description && toggleBtn) {
                description.style.display = 'none';
                description.classList.remove('hiding');
                toggleBtn.classList.remove('expanded');
                
                const btnText = toggleBtn.querySelector('.btn-text');
                const btnIcon = toggleBtn.querySelector('.btn-icon');
                if (btnText) btnText.textContent = '查看简介';
                if (btnIcon) btnIcon.textContent = '📖';
            }
        }
    </script>
</body>
</html>