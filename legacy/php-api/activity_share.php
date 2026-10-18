<?php
/**
 * 文化活动分享页面
 * 当用户点击文化活动分享链接时，显示活动的详细信息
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
        $logFile = __DIR__ . '/logs/activity-share-' . date('Y-m-d') . '.log';
        $time = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = "[$time] [$level] $message $contextStr\n";
        
        @file_put_contents($logFile, $logLine, FILE_APPEND);
    }
}

// 获取活动ID
$activityId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($activityId <= 0) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>活动不存在</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                background: linear-gradient(135deg, #1E88E5 0%, #3498DB 100%);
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
            <h1>🎭 活动信息不存在</h1>
            <p>您访问的活动信息不存在或已被删除</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 连接数据库获取活动信息
try {
    $pdo = getDbConnection();
    
    // 查询活动详细信息
    $stmt = $pdo->prepare("
        SELECT 
            id, name, address, date_start, date_end, date_string,
            latitude, longitude, price, cover_image, images, tags,
            description, highlights, notices, cultural_background,
            type_id, city, status, created_at, updated_at
        FROM cultural_activities 
        WHERE id = ? AND status = 1
    ");
    $stmt->execute([$activityId]);
    $activity = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$activity) {
        http_response_code(404);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>活动不存在</title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body { 
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                    background: linear-gradient(135deg, #1E88E5 0%, #3498DB 100%);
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
                <h1>🎭 活动信息不存在</h1>
                <p>您访问的活动信息不存在或已被删除</p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // 处理图片URLs - 提前定义baseUrl
    $baseUrl = BASE_URL;
    
    // 查询相关活动（相同类型，排除当前活动）
    $relatedActivities = [];
    if ($activity['type_id']) {
        $relatedStmt = $pdo->prepare("
            SELECT id, name, cover_image, date_string, price
            FROM cultural_activities 
            WHERE type_id = ? AND id != ? AND status = 1
            ORDER BY created_at DESC 
            LIMIT 6
        ");
        $relatedStmt->execute([$activity['type_id'], $activityId]);
        $rawRelatedActivities = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 处理相关活动的图片URL
        foreach ($rawRelatedActivities as $related) {
            $processedRelated = $related;
            
            // 处理封面图片URL
            if (!empty($related['cover_image'])) {
                $imagePath = trim($related['cover_image']);
                
                if (strpos($imagePath, 'http') === 0) {
                    // 已经是完整URL
                    $processedRelated['processed_cover_image'] = $imagePath;
                } else {
                    // 本地路径，需要拼接BASE_URL
                    if (strpos($imagePath, '/') !== 0) {
                        $imagePath = '/' . $imagePath;
                    }
                    $processedRelated['processed_cover_image'] = $baseUrl . $imagePath;
                }
            } else {
                // 使用默认图片
                $processedRelated['processed_cover_image'] = 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=400&h=300&fit=crop&crop=center';
            }
            
            $relatedActivities[] = $processedRelated;
        }
        
        logMessage('DEBUG', '相关活动查询', [
            'type_id' => $activity['type_id'],
            'current_id' => $activityId,
            'related_count' => count($relatedActivities),
            'processed_images' => array_column($relatedActivities, 'processed_cover_image')
        ]);
    }
    
    // 处理主图片和图片集合
    $mainImage = '';
    
    // 处理封面图片
    if (!empty($activity['cover_image'])) {
        $imagePath = trim($activity['cover_image']);
        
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
        
        logMessage('DEBUG', '封面图片处理', [
            'original_path' => $activity['cover_image'],
            'processed_path' => $mainImage
        ]);
    }
    
    // 解析图片集合
    $imageGallery = [];
    if (!empty($activity['images'])) {
        try {
            // 处理可能的多重转义问题
            $imagesJson = $activity['images'];
            
            // 移除可能的多余转义字符
            $imagesJson = stripslashes($imagesJson);
            
            // 如果还有转义字符，再次处理
            if (strpos($imagesJson, '\\/') !== false) {
                $imagesJson = str_replace('\\/', '/', $imagesJson);
            }
            
            logMessage('DEBUG', 'JSON处理过程', [
                'original' => $activity['images'],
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
                'images' => $activity['images'], 
                'error' => $e->getMessage()
            ]);
            
            // 尝试直接处理为简单的逗号分隔字符串
            $imageString = trim($activity['images'], '[]"');
            $imageString = str_replace(['"', '\\/', '\\\\'], ['', '/', '/'], $imageString);
            $imageArray = explode(',', $imageString);
            
            foreach ($imageArray as $img) {
                $imgPath = trim($img);
                if (!empty($imgPath)) {
                    if (strpos($imgPath, 'http') === 0) {
                        $imageGallery[] = $imgPath;
                    } else {
                        if (strpos($imgPath, '/') !== 0) {
                            $imgPath = '/' . $imgPath;
                        }
                        $imageGallery[] = $baseUrl . $imgPath;
                    }
                }
            }
        }
    }
    
    // 如果封面图片为空但有图片集合，使用第一张
    if (empty($mainImage) && !empty($imageGallery)) {
        $mainImage = $imageGallery[0];
    }
    
    // 如果封面图片不为空但图片集合为空，添加封面图到集合
    if (!empty($mainImage) && empty($imageGallery)) {
        $imageGallery[] = $mainImage;
    }
    
    // 如果都为空，使用默认图片
    if (empty($mainImage) && empty($imageGallery)) {
        // 使用一个在线的默认图片，确保能正常显示
        $defaultImage = 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=800&h=600&fit=crop&crop=center';
        $mainImage = $defaultImage;
        $imageGallery[] = $defaultImage;
        
        logMessage('INFO', '使用默认图片', ['default_image' => $defaultImage]);
    }
    
    // 记录图片信息用于调试
    logMessage('DEBUG', '图片处理结果', [
        'activity_id' => $activityId,
        'activity_cover_image' => $activity['cover_image'],
        'activity_images' => $activity['images'],
        'main_image' => $mainImage,
        'gallery_count' => count($imageGallery),
        'gallery_images' => $imageGallery
    ]);
    
    // 处理活动标签
    $activityTags = [];
    if (!empty($activity['tags'])) {
        try {
            $tagsJson = $activity['tags'];
            $tagsJson = stripslashes($tagsJson);
            $tagsArray = json_decode($tagsJson, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($tagsArray)) {
                $activityTags = array_filter($tagsArray, function($tag) {
                    return !empty(trim($tag));
                });
            } else {
                $tagsString = str_replace(['[', ']', '"'], '', $activity['tags']);
                $tagsArray = explode(',', $tagsString);
                
                foreach ($tagsArray as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag)) {
                        $activityTags[] = $tag;
                    }
                }
            }
            
            logMessage('DEBUG', '标签处理', [
                'original_tags' => $activity['tags'],
                'processed_tags' => $activityTags,
                'tags_count' => count($activityTags)
            ]);
            
        } catch (Exception $e) {
            logMessage('WARNING', '标签解析失败', [
                'tags' => $activity['tags'], 
                'error' => $e->getMessage()
            ]);
        }
    }
    
    // 处理活动亮点
    $activityHighlights = [];
    if (!empty($activity['highlights'])) {
        try {
            $highlightsJson = $activity['highlights'];
            $highlightsJson = stripslashes($highlightsJson);
            $highlightsArray = json_decode($highlightsJson, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($highlightsArray)) {
                $activityHighlights = $highlightsArray;
            }
        } catch (Exception $e) {
            logMessage('WARNING', '亮点解析失败', [
                'highlights' => $activity['highlights'], 
                'error' => $e->getMessage()
            ]);
        }
    }
    
    // 处理注意事项
    $activityNotices = [];
    if (!empty($activity['notices'])) {
        try {
            $noticesJson = $activity['notices'];
            $noticesJson = stripslashes($noticesJson);
            $noticesArray = json_decode($noticesJson, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($noticesArray)) {
                $activityNotices = $noticesArray;
            }
        } catch (Exception $e) {
            logMessage('WARNING', '注意事项解析失败', [
                'notices' => $activity['notices'], 
                'error' => $e->getMessage()
            ]);
        }
    }
    
    // 处理价格信息
    $priceInfo = [
        'is_free' => false,
        'display' => '¥' . number_format($activity['price'], 0) . '/人'
    ];
    
    if ($activity['price'] <= 0) {
        $priceInfo['is_free'] = true;
        $priceInfo['display'] = '免费参与';
    }
    
    // 准备分享信息
    $shareTitle = $activity['name'] . ' - 智"绘"文化活动';
    $shareDescription = $activity['description'] ? mb_substr(strip_tags($activity['description']), 0, 120) . '...' : '发现智"绘"文化活动之美，感受传统文化魅力';
    $shareImage = $mainImage;
    $shareUrl = BASE_URL . '/activity_share.php?id=' . $activityId;
    
} catch (Exception $e) {
    logMessage('ERROR', '获取活动分享信息失败', ['error' => $e->getMessage(), 'id' => $activityId]);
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
            <p>获取活动信息时发生错误：<?php echo htmlspecialchars($e->getMessage()); ?></p>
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
    <meta name="referrer" content="no-referrer-when-downgrade">
    <title><?php echo htmlspecialchars($shareTitle); ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta name="keywords" content="智绘日照,文化活动,传统文化,<?php echo htmlspecialchars($activity['name']); ?>">
    <meta name="author" content="智"绘"文化活动">
    
    <!-- Open Graph Meta Tags (Facebook, LinkedIn) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($shareImage); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($shareUrl); ?>">
    <meta property="og:site_name" content="智"绘"文化活动">
    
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
            background: linear-gradient(135deg, #1E88E5 0%, #3498DB 50%, #00bcd4 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .page-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            min-height: 100vh;
            position: relative;
            box-shadow: 0 25px 50px rgba(30, 136, 229, 0.25);
        }
        
        .hero-section {
            position: relative;
            height: 45vh;
            background: linear-gradient(135deg, #1E88E5 0%, #3498DB 100%);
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
            filter: brightness(0.75) saturate(1.2);
            transform: scale(1.05);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .hero-background:hover {
            transform: scale(1.02);
            filter: brightness(0.85) saturate(1.3);
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(30, 136, 229, 0.3), rgba(52, 152, 219, 0.4));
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
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 8px 16px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            max-width: 90%;
        }
        
        .activity-name {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 12px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease 0.4s both;
            background: linear-gradient(135deg, #ffffff, #e0f7fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .activity-info-badges {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 12px;
            animation: fadeIn 1s ease 0.6s both;
        }
        
        .date-badge, .location-badge, .price-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(15px);
            padding: 10px 20px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.25);
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.2);
        }
        
        .price-badge.free {
            background: rgba(76, 175, 80, 0.2);
            border-color: rgba(76, 175, 80, 0.4);
            color: #e8f5e8;
        }
        
        .price-badge.paid {
            background: rgba(255, 160, 0, 0.2);
            border-color: rgba(255, 160, 0, 0.4);
            color: #fff3e0;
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
            color: #1E88E5;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .info-value.centered {
            justify-content: center;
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
        
        /* 活动标签样式 */
        .tags-section {
            margin-bottom: 30px;
            animation: fadeInUp 1s ease 0.6s both;
        }
        
        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        
        .tag-item {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            min-width: 80px;
            justify-content: center;
            background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
            color: #006064;
            border: 1px solid rgba(30, 136, 229, 0.2);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(30, 136, 229, 0.1);
        }
        
        .tag-item:hover {
            background: linear-gradient(135deg, #1E88E5 0%, #3498DB 100%);
            color: white;
            border-color: #1E88E5;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(30, 136, 229, 0.2);
        }
        
        /* 活动详细信息区域 */
        .info-section-simple {
            margin: 0 0 40px 0;
            animation: fadeInUp 1s ease 0.8s both;
            position: relative;
        }
        
        .info-section-simple::after {
            content: '← 滑动查看更多 →';
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 12px;
            color: #94a3b8;
            opacity: 0.8;
            white-space: nowrap;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        
        .info-section-simple:hover::after {
            opacity: 0.5;
        }
        
        .info-cards-grid {
            display: flex;
            overflow-x: auto;
            gap: 16px;
            padding: 0;
            background: transparent;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
        }
        
        .info-cards-grid::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }
        
        .info-card {
            min-width: 180px;
            max-width: 180px;
            padding: 16px 20px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            position: relative;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        
        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .info-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
        }
        
        .info-card-icon {
            font-size: 22px;
            display: block;
            flex-shrink: 0;
        }
        
        .info-card-title {
            font-size: 15px;
            color: #475569;
            font-weight: 600;
            line-height: 1.2;
            flex: 1;
        }
        
        .info-card-desc {
            font-size: 14px;
            color: #64748b;
            line-height: 1.3;
            word-break: break-word;
        }
        
        /* 免费活动特殊样式 */
        .info-card.free-price {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border: 1px solid #4caf50;
            box-shadow: 0 2px 8px rgba(76, 175, 80, 0.15);
        }
        
        .info-card.free-price .info-card-title {
            color: #2e7d32;
            font-weight: 700;
        }
        
        .info-card.free-price .info-card-desc {
            color: #1b5e20;
            font-weight: 600;
        }
        
        /* 付费活动样式 */
        .info-card.paid-price {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border: 1px solid #ff9800;
            box-shadow: 0 2px 8px rgba(255, 152, 0, 0.15);
        }
        
        .info-card.paid-price .info-card-title {
            color: #e65100;
            font-weight: 700;
        }
        
        .info-card.paid-price .info-card-desc {
            color: #bf360c;
            font-weight: 600;
        }
        
        /* 活动描述样式 */
        .description-section {
            background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #1E88E5;
            animation: fadeInUp 1s ease 1s both;
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.1);
        }
        
        .description-title {
            font-size: 22px;
            font-weight: 700;
            color: #1E88E5;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .description-title::before {
            content: '📝';
            font-size: 24px;
        }
        
        .description-content {
            font-size: 16px;
            line-height: 1.8;
            color: #004d40;
            text-align: justify;
            letter-spacing: 0.3px;
        }
        
        /* 亮点样式 */
        .highlights-section {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #ff9800;
            animation: fadeInUp 1s ease 1.1s both;
            box-shadow: 0 8px 25px rgba(255, 152, 0, 0.1);
        }
        
        .highlights-title {
            font-size: 22px;
            font-weight: 700;
            color: #e65100;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .highlights-title::before {
            content: '✨';
            font-size: 24px;
        }
        
        .highlight-item {
            display: flex;
            margin-bottom: 15px;
            background-color: rgba(255, 255, 255, 0.6);
            padding: 15px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .highlight-item:hover {
            background-color: rgba(255, 255, 255, 0.8);
            transform: translateX(5px);
        }
        
        .highlight-number {
            width: 28px;
            height: 28px;
            background-color: #ff9800;
            color: #fff;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            flex-shrink: 0;
        }
        
        .highlight-content {
            flex: 1;
        }
        
        .highlight-text {
            font-size: 15px;
            color: #bf360c;
            font-weight: 500;
            line-height: 1.5;
        }
        
        /* 注意事项样式 */
        .notices-section {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #f44336;
            animation: fadeInUp 1s ease 1.2s both;
            box-shadow: 0 8px 25px rgba(244, 67, 54, 0.1);
        }
        
        .notices-title {
            font-size: 22px;
            font-weight: 700;
            color: #c62828;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .notices-title::before {
            content: '⚠️';
            font-size: 24px;
        }
        
        .notice-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
            background-color: rgba(255, 255, 255, 0.6);
            padding: 12px;
            border-radius: 8px;
        }
        
        .notice-dot {
            color: #d32f2f;
            font-size: 16px;
            font-weight: bold;
            margin-right: 10px;
            margin-top: 2px;
            flex-shrink: 0;
        }
        
        .notice-text {
            font-size: 14px;
            color: #b71c1c;
            line-height: 1.5;
            flex: 1;
        }
        
        /* 文化背景样式 */
        .cultural-section {
            background: linear-gradient(135deg, #f3e5f5 0%, #e1bee7 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #9c27b0;
            animation: fadeInUp 1s ease 1.3s both;
            box-shadow: 0 8px 25px rgba(156, 39, 176, 0.1);
        }
        
        .cultural-title {
            font-size: 22px;
            font-weight: 700;
            color: #7b1fa2;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .cultural-title::before {
            content: '🏮';
            font-size: 24px;
        }
        
        .cultural-content {
            font-size: 16px;
            line-height: 1.8;
            color: #4a148c;
            text-align: justify;
            letter-spacing: 0.3px;
        }
        
        /* 相关活动样式 */
        .related-section {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #4caf50;
            animation: fadeInUp 1s ease 1.4s both;
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.1);
            position: relative;
        }
        
        .related-section::after {
            content: '← 滑动查看更多 →';
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 12px;
            color: #94a3b8;
            opacity: 0.8;
            white-space: nowrap;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        
        .related-section:hover::after {
            opacity: 0.5;
        }
        
        .related-title {
            font-size: 22px;
            font-weight: 700;
            color: #2e7d32;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .related-title::before {
            content: '🎭';
            font-size: 24px;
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
        
        .related-date {
            font-size: 12px;
            color: #1E88E5;
            font-weight: 500;
            margin-bottom: 4px;
        }
        
        .related-price {
            font-size: 12px;
            font-weight: 600;
        }
        
        .related-price.free {
            color: #4caf50;
        }
        
        .related-price.paid {
            color: #ff9800;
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
            background: linear-gradient(135deg, #1976D2 0%, #2196F3 100%);
            box-shadow: 0 4px 15px rgba(25, 118, 210, 0.3);
        }
        
        .btn-primary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(25, 118, 210, 0.4);
        }
        
        .btn-secondary-wrapper .btn-decorator {
            width: 50%;
            background: linear-gradient(135deg, #7B1FA2 0%, #9C27B0 100%);
            box-shadow: 0 4px 15px rgba(123, 31, 162, 0.3);
        }
        
        .btn-secondary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(123, 31, 162, 0.4);
        }
        
        .btn-navigation-wrapper .btn-decorator {
            width: 65%;
            background: linear-gradient(135deg, #388E3C 0%, #4CAF50 100%);
            box-shadow: 0 4px 15px rgba(56, 142, 60, 0.3);
        }
        
        .btn-navigation-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(56, 142, 60, 0.4);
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
            background: linear-gradient(135deg, #1E88E5 0%, #3498DB 100%);
            color: white;
        }
        
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(30, 136, 229, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
        }
        
        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(255, 152, 0, 0.4);
        }
        
        .btn-navigation {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
            color: white;
        }
        
        .btn-navigation:hover {
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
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
            background: linear-gradient(90deg, #1E88E5, #3498DB, #00bcd4);
            border-radius: 2px;
        }
        
        .footer-logo {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #1E88E5, #3498DB);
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
            background: linear-gradient(90deg, #1E88E5, #3498DB);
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
        
        /* 动画定义 */
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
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
            
            .activity-name {
                font-size: 2.2rem;
            }
            
            .content-section {
                padding: 30px 20px;
                border-radius: 20px 20px 0 0;
                margin-top: -15px;
            }
            
            .info-cards-grid {
                gap: 12px;
                padding: 0 0 6px 0;
            }
            
            .info-card {
                min-width: 150px;
                max-width: 150px;
            }
            
            .info-section-simple::after {
                display: none;
            }
            
            .description-section, .highlights-section, .notices-section, .cultural-section, .related-section {
                padding: 20px;
                margin-bottom: 30px;
            }
            
            .description-title, .highlights-title, .notices-title, .cultural-title, .related-title {
                font-size: 20px;
                margin-bottom: 12px;
            }
            
            .description-content, .cultural-content {
                font-size: 15px;
                line-height: 1.7;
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
            
            .related-date, .related-price {
                font-size: 11px;
            }
            
            .related-section::after {
                display: none;
            }
            
            .action-section {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .activity-name {
                font-size: 2rem;
            }
            
            .hero-content {
                padding: 15px 15px;
            }
            
            .app-title {
                font-size: 11px;
                padding: 6px 12px;
                margin-bottom: 6px;
                letter-spacing: 0.3px;
                max-width: 95%;
            }
            
            .content-section {
                padding: 30px 15px;
                border-radius: 18px 18px 0 0;
                margin-top: -12px;
            }
            
            .info-cards-grid {
                gap: 10px;
                padding: 0 0 5px 0;
            }
            
            .info-card {
                min-width: 140px;
                max-width: 140px;
                padding: 14px 16px;
            }
            
            .description-section, .highlights-section, .notices-section, .cultural-section, .related-section {
                padding: 18px;
                margin-bottom: 25px;
                border-radius: 16px;
            }
            
            .description-title, .highlights-title, .notices-title, .cultural-title, .related-title {
                font-size: 18px;
                margin-bottom: 10px;
            }
            
            .description-content, .cultural-content {
                font-size: 14px;
                line-height: 1.6;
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
            
            .related-date, .related-price {
                font-size: 10px;
            }
            
            .action-btn {
                height: 55px;
                font-size: 14px;
                border-radius: 14px;
                padding: 16px 18px;
            }
            
            .btn-decorator {
                width: 30%;
                height: 55px;
                border-radius: 11px;
            }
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
                <div class="app-title">智"绘"文化活动</div>
                <h1 class="activity-name"><?php echo htmlspecialchars($activity['name']); ?></h1>
                <div class="activity-info-badges">
                    <div class="date-badge">
                        <span>📅</span>
                        <?php echo htmlspecialchars($activity['date_string']); ?>
                    </div>
                    <?php if ($activity['address']): ?>
                    <div class="location-badge">
                        <span>📍</span>
                        <?php echo htmlspecialchars($activity['address']); ?>
                    </div>
                    <?php endif; ?>
                    <div class="price-badge <?php echo $priceInfo['is_free'] ? 'free' : 'paid'; ?>">
                        <span><?php echo $priceInfo['is_free'] ? '🆓' : '💰'; ?></span>
                        <?php echo htmlspecialchars($priceInfo['display']); ?>
                    </div>
                </div>
            </div>

        </div>
        
        <!-- Content Section -->
        <div class="content-section">
            <!-- 活动标签 -->
            <?php if (!empty($activityTags)): ?>
            <div class="tags-section">
                <div class="tags-container">
                    <?php foreach ($activityTags as $tag): ?>
                    <span class="tag-item"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            
            <!-- 活动描述 -->
            <?php if ($activity['description']): ?>
            <div class="description-section">
                <h3 class="description-title">活动详情</h3>
                <div class="description-content">
                    <?php echo nl2br(htmlspecialchars($activity['description'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 活动亮点 -->
            <?php if (!empty($activityHighlights)): ?>
            <div class="highlights-section">
                <h3 class="highlights-title">活动亮点</h3>
                <?php foreach ($activityHighlights as $index => $highlight): ?>
                <div class="highlight-item">
                    <div class="highlight-number"><?php echo $index + 1; ?></div>
                    <div class="highlight-content">
                        <div class="highlight-text">
                            <?php 
                            if (is_array($highlight) && isset($highlight['title'])) {
                                echo htmlspecialchars($highlight['title']);
                                if (!empty($highlight['description'])) {
                                    echo ' - ' . htmlspecialchars($highlight['description']);
                                }
                            } else {
                                echo htmlspecialchars($highlight);
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- 注意事项 -->
            <?php if (!empty($activityNotices)): ?>
            <div class="notices-section">
                <h3 class="notices-title">注意事项</h3>
                <?php foreach ($activityNotices as $notice): ?>
                <div class="notice-item">
                    <div class="notice-dot">•</div>
                    <div class="notice-text"><?php echo htmlspecialchars($notice); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- 文化背景 -->
            <?php if ($activity['cultural_background']): ?>
            <div class="cultural-section">
                <h3 class="cultural-title">文化背景</h3>
                <div class="cultural-content">
                    <?php echo nl2br(htmlspecialchars($activity['cultural_background'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 相关活动 -->
            <?php if (!empty($relatedActivities)): ?>
            <div class="related-section">
                <h3 class="related-title">相关活动</h3>
                <div class="related-grid">
                    <?php foreach ($relatedActivities as $related): ?>
                    <div class="related-item" onclick="window.open('<?php echo BASE_URL; ?>/activity_share.php?id=<?php echo $related['id']; ?>', '_blank')">
                        <div class="related-image" style="background-image: url('<?php echo htmlspecialchars($related['processed_cover_image'] ?? ''); ?>');"></div>
                        <div class="related-content">
                            <h4 class="related-name"><?php echo htmlspecialchars($related['name']); ?></h4>
                            <div class="related-date"><?php echo htmlspecialchars($related['date_string']); ?></div>
                            <div class="related-price <?php echo $related['price'] <= 0 ? 'free' : 'paid'; ?>">
                                <?php echo $related['price'] <= 0 ? '免费参与' : '¥' . number_format($related['price'], 0) . '/人'; ?>
                            </div>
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
                        🎭 参与文化活动
                    </a>
                </div>
                <div class="btn-wrapper btn-secondary-wrapper">
                    <div class="btn-decorator"></div>
                    <a href="#" class="action-btn btn-secondary" onclick="share()">
                        📤 分享活动
                    </a>
                </div>
                <?php if ($activity['latitude'] && $activity['longitude']): ?>
                <div class="btn-wrapper btn-navigation-wrapper">
                    <div class="btn-decorator"></div>
                    <button class="action-btn btn-navigation" onclick="openMap()">
                        🗺️ 查看位置
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">智"绘"日照</div>
            <div class="footer-text">传承文化·数字未来</div>
            <div class="footer-info">© 2025 智"绘"文化活动 · 让传统文化触手可及</div>
        </div>
    </div>
    
    <!-- 调试信息 -->
    <?php if (isset($_GET['debug'])): ?>
    <div id="debugInfo" style="position: fixed; bottom: 10px; left: 10px; background: rgba(0,0,0,0.9); color: white; padding: 15px; border-radius: 8px; font-size: 12px; max-width: 500px; z-index: 9999; max-height: 400px; overflow-y: auto; font-family: monospace;">
        <h4 style="margin: 0 0 10px 0; color: #4CAF50;">🔍 活动图片调试信息</h4>
        
        <div style="margin-bottom: 10px; padding: 8px; background: rgba(255,255,255,0.1); border-radius: 4px;">
            <strong>📋 基本信息:</strong><br>
            <span style="color: #81C784;">活动ID:</span> <?php echo $activityId; ?><br>
            <span style="color: #81C784;">BASE_URL:</span> <small><?php echo htmlspecialchars(BASE_URL); ?></small><br>
        </div>
        
        <div style="margin-bottom: 10px; padding: 8px; background: rgba(255,255,255,0.1); border-radius: 4px;">
            <strong>🖼️ 数据库原始数据:</strong><br>
            <span style="color: #FFB74D;">cover_image:</span> <br><small style="word-break: break-all; color: #E0E0E0;"><?php echo htmlspecialchars($activity['cover_image'] ?? '空'); ?></small><br>
            <span style="color: #FFB74D;">images:</span> <br><small style="word-break: break-all; color: #E0E0E0;"><?php echo htmlspecialchars($activity['images'] ?? '空'); ?></small><br>
        </div>
        
        <div style="margin-bottom: 10px; padding: 8px; background: rgba(255,255,255,0.1); border-radius: 4px;">
            <strong>🔧 处理结果:</strong><br>
            <span style="color: #64B5F6;">主图片URL:</span> <br><small style="word-break: break-all; color: #E0E0E0;"><?php echo htmlspecialchars($mainImage ?? '空'); ?></small><br>
            <span style="color: #64B5F6;">图片集合数量:</span> <?php echo count($imageGallery); ?><br>
            <?php if (!empty($imageGallery)): ?>
                <span style="color: #64B5F6;">图片集合:</span><br>
                <?php foreach ($imageGallery as $index => $img): ?>
                    <small style="color: #E0E0E0;">[<?php echo $index; ?>] <?php echo htmlspecialchars($img); ?></small><br>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div style="margin-bottom: 10px; padding: 8px; background: rgba(255,255,255,0.1); border-radius: 4px;">
            <strong>🔧 BASE_URL测试:</strong><br>
            <select id="baseUrlSelect" style="width: 100%; margin: 5px 0; padding: 4px; border-radius: 3px; background: #333; color: white; border: 1px solid #555;">
                <option value="https://api.zwolno.icu/api">https://api.zwolno.icu/api (当前)</option>
                <option value="https://api.zwolno.icu">https://api.zwolno.icu (根目录)</option>
                <option value="https://api.zwolno.icu/uploads">https://api.zwolno.icu/uploads (直接)</option>
            </select>
            <button onclick="testWithCustomBaseUrl()" style="background: #FF9800; color: white; border: none; padding: 4px 8px; border-radius: 3px; cursor: pointer; font-size: 11px; width: 100%; margin-top: 3px;">🔄 用此BASE_URL重新测试</button>
        </div>
        
        <div style="margin-top: 15px; text-align: center;">
            <button onclick="testImageLoad()" style="background: #4CAF50; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; margin-right: 5px;">🧪 测试图片加载</button>
            <button onclick="testAllImages()" style="background: #2196F3; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer;">🔍 测试所有图片</button>
        </div>
        <div id="imageTestResult" style="margin-top: 10px; padding: 8px; background: rgba(255,255,255,0.05); border-radius: 4px; min-height: 20px;"></div>
    </div>
    <?php endif; ?>
    
    <script>
        // 图片数据
        const images = <?php echo json_encode($imageGallery); ?>;
        let currentImageIndex = 0;
        
        // 页面加载完成后的处理
        document.addEventListener('DOMContentLoaded', function() {
            console.log('========================================');
            console.log('🎭 文化活动分享页面调试信息');
            console.log('========================================');
            console.log('📋 基本信息:');
            console.log('  - 活动ID:', <?php echo $activityId; ?>);
            console.log('  - BASE_URL:', '<?php echo addslashes(BASE_URL); ?>');
            console.log('');
            console.log('🖼️ 数据库原始数据:');
            console.log('  - cover_image:', '<?php echo addslashes($activity['cover_image'] ?? '空'); ?>');
            console.log('  - images:', '<?php echo addslashes($activity['images'] ?? '空'); ?>');
            console.log('');
            console.log('🔧 PHP处理结果:');
            console.log('  - 主图片URL:', '<?php echo addslashes($mainImage ?? '空'); ?>');
            console.log('  - 图片集合数量:', <?php echo count($imageGallery); ?>);
            <?php if (!empty($imageGallery)): ?>
            console.log('  - 图片集合:');
            <?php foreach ($imageGallery as $index => $img): ?>
            console.log('    [<?php echo $index; ?>] <?php echo addslashes($img); ?>');
            <?php endforeach; ?>
            <?php endif; ?>
            console.log('');
            console.log('📦 JavaScript图片数组:');
            console.log('  - images数组:', images);
            console.log('  - 数组长度:', images.length);
            console.log('  - 第一张图片:', images[0] || '无');
            console.log('');
            
            // 设置背景图片
            const heroBackground = document.getElementById('heroBackground');
            console.log('🎨 开始设置背景图片:');
            console.log('  - heroBackground元素:', heroBackground ? '✅ 找到' : '❌ 未找到');
            
            if (heroBackground && images[0]) {
                console.log('  - 目标图片URL:', images[0]);
                console.log('  - 开始预加载图片...');
                setBackgroundImage(heroBackground, images[0]);
            } else if (heroBackground) {
                console.log('  - ⚠️ 没有图片，使用默认背景');
                heroBackground.style.background = 'linear-gradient(135deg, #1E88E5 0%, #3498DB 100%)';
            } else {
                console.error('  - ❌ 未找到heroBackground元素');
            }
            console.log('========================================');
            
            // 添加滚动视差效果
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const heroBackground = document.getElementById('heroBackground');
                if (heroBackground) {
                    heroBackground.style.transform = `translateY(${scrolled * 0.5}px) scale(1.05)`;
                }
            });
            
            // 页面加载动画
            document.body.classList.add('loading');
            
            // 处理相关活动图片加载错误
            const relatedImages = document.querySelectorAll('.related-image');
            relatedImages.forEach(imageDiv => {
                const bgImage = imageDiv.style.backgroundImage;
                if (bgImage && bgImage !== 'none') {
                    const imageUrl = bgImage.slice(5, -2); // 移除 url(" ") 包装
                    const img = new Image();
                    img.onerror = function() {
                        console.warn('相关活动图片加载失败:', imageUrl);
                        imageDiv.style.background = 'linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%)';
                        imageDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #64748b; font-size: 14px;">图片加载失败</div>';
                    };
                    img.src = imageUrl;
                }
            });
        });
        
        // 设置背景图片并处理加载错误
        function setBackgroundImage(element, imageUrl) {
            console.log('setBackgroundImage调用:', imageUrl);
            
            if (!element) {
                console.error('element为空');
                return;
            }
            
            if (!imageUrl) {
                console.warn('imageUrl为空，使用默认背景');
                element.style.background = 'linear-gradient(135deg, #1E88E5 0%, #3498DB 100%)';
                return;
            }
            
            const img = new Image();
            img.onload = function() {
                console.log('图片加载成功:', imageUrl);
                element.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
                element.style.backgroundImage = `url('${imageUrl}')`;
                element.style.backgroundSize = 'cover';
                element.style.backgroundPosition = 'center';
            };
            img.onerror = function() {
                console.error('图片预加载失败:', imageUrl);
                element.style.background = 'linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%)';
                // 在调试模式下显示错误信息
                if (window.location.search.includes('debug')) {
                    element.innerHTML = `<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: white; font-size: 14px; text-align: center; padding: 20px;">图片加载失败<br><small style="word-break: break-all;">${imageUrl}</small></div>`;
                }
            };
            img.src = imageUrl;
        }
        
        // 测试图片加载功能
        function testImageLoad() {
            const resultDiv = document.getElementById('imageTestResult');
            if (!images || images.length === 0) {
                resultDiv.innerHTML = '<p style="color: red;">❌ 没有图片可测试</p>';
                return;
            }
            
            resultDiv.innerHTML = '<p style="color: yellow;">🔄 正在测试主图片加载...</p>';
            
            const testUrl = images[0];
            console.log('🧪 测试图片URL:', testUrl);
            
            const img = new Image();
            const startTime = Date.now();
            
            img.onload = function() {
                const loadTime = Date.now() - startTime;
                console.log('✅ 图片加载成功，耗时:', loadTime, 'ms');
                resultDiv.innerHTML = `
                    <div style="border: 1px solid #4CAF50; padding: 8px; border-radius: 4px; background: rgba(76, 175, 80, 0.1);">
                        <p style="color: #4CAF50; margin: 0 0 5px 0;">✅ 主图片加载成功!</p>
                        <p style="margin: 2px 0; font-size: 11px;">🖼️ 尺寸: ${img.width} x ${img.height}</p>
                        <p style="margin: 2px 0; font-size: 11px;">⏱️ 耗时: ${loadTime}ms</p>
                        <p style="margin: 2px 0; font-size: 11px;">🔗 URL: <span style="word-break: break-all;">${testUrl}</span></p>
                        <img src="${testUrl}" style="width: 120px; height: 80px; object-fit: cover; border-radius: 4px; margin-top: 8px; border: 2px solid #4CAF50;" />
                    </div>
                `;
            };
            
            img.onerror = function() {
                const loadTime = Date.now() - startTime;
                console.error('❌ 图片加载失败，耗时:', loadTime, 'ms');
                
                // 分析失败原因
                let errorReason = '';
                if (testUrl.includes('undefined') || testUrl.includes('null')) {
                    errorReason = '🚫 URL包含无效值 (undefined/null)';
                } else if (!testUrl.startsWith('http')) {
                    errorReason = '🌐 不是有效的HTTP/HTTPS URL';
                } else if (testUrl.includes('localhost') || testUrl.includes('127.0.0.1')) {
                    errorReason = '🏠 本地路径无法在生产环境访问';
                } else {
                    errorReason = '🔍 图片不存在或服务器拒绝访问';
                }
                
                resultDiv.innerHTML = `
                    <div style="border: 1px solid #f44336; padding: 8px; border-radius: 4px; background: rgba(244, 67, 54, 0.1);">
                        <p style="color: #f44336; margin: 0 0 5px 0;">❌ 主图片加载失败!</p>
                        <p style="margin: 2px 0; font-size: 11px;">⏱️ 耗时: ${loadTime}ms</p>
                        <p style="margin: 2px 0; font-size: 11px;">🔗 URL: <span style="word-break: break-all;">${testUrl}</span></p>
                        <p style="margin: 5px 0; font-size: 11px; color: #ff9800;">🔍 分析: ${errorReason}</p>
                        <div style="margin-top: 8px; padding: 6px; background: rgba(255,255,255,0.1); border-radius: 3px;">
                            <p style="margin: 0; font-size: 10px; color: #ccc;">可能原因：</p>
                            <p style="margin: 2px 0; font-size: 10px; color: #ccc;">• 图片文件不存在或路径错误</p>
                            <p style="margin: 2px 0; font-size: 10px; color: #ccc;">• 服务器防盗链限制</p>
                            <p style="margin: 2px 0; font-size: 10px; color: #ccc;">• CORS跨域访问限制</p>
                            <p style="margin: 2px 0; font-size: 10px; color: #ccc;">• 网络连接问题</p>
                        </div>
                    </div>
                `;
            };
            
            img.src = testUrl;
        }
        
        // 测试所有图片功能
        function testAllImages() {
            const resultDiv = document.getElementById('imageTestResult');
            if (!images || images.length === 0) {
                resultDiv.innerHTML = '<p style="color: red;">❌ 没有图片可测试</p>';
                return;
            }
            
            resultDiv.innerHTML = '<p style="color: yellow;">🔄 正在测试所有图片，请稍候...</p>';
            
            let results = [];
            let completedTests = 0;
            const totalImages = images.length;
            
            console.log(`🧪 开始测试 ${totalImages} 张图片`);
            
            images.forEach((testUrl, index) => {
                const img = new Image();
                const startTime = Date.now();
                
                img.onload = function() {
                    const loadTime = Date.now() - startTime;
                    console.log(`✅ 图片 ${index + 1} 加载成功:`, testUrl);
                    results[index] = {
                        success: true,
                        url: testUrl,
                        loadTime: loadTime,
                        size: { width: img.width, height: img.height },
                        index: index + 1
                    };
                    
                    completedTests++;
                    updateTestResults();
                };
                
                img.onerror = function() {
                    const loadTime = Date.now() - startTime;
                    console.error(`❌ 图片 ${index + 1} 加载失败:`, testUrl);
                    results[index] = {
                        success: false,
                        url: testUrl,
                        loadTime: loadTime,
                        index: index + 1
                    };
                    
                    completedTests++;
                    updateTestResults();
                };
                
                img.src = testUrl;
            });
            
            function updateTestResults() {
                if (completedTests === totalImages) {
                    // 所有测试完成，显示结果
                    const successCount = results.filter(r => r.success).length;
                    const failCount = totalImages - successCount;
                    
                    let html = `
                        <div style="border: 1px solid ${successCount === totalImages ? '#4CAF50' : '#ff9800'}; padding: 10px; border-radius: 4px; background: rgba(${successCount === totalImages ? '76, 175, 80' : '255, 152, 0'}, 0.1);">
                            <p style="margin: 0 0 8px 0; font-weight: bold; color: ${successCount === totalImages ? '#4CAF50' : '#ff9800'};">
                                📊 测试完成: ${successCount}/${totalImages} 张图片加载成功
                            </p>
                    `;
                    
                    results.forEach(result => {
                        if (result.success) {
                            html += `
                                <div style="margin: 5px 0; padding: 6px; background: rgba(76, 175, 80, 0.1); border-radius: 3px; border-left: 3px solid #4CAF50;">
                                    <p style="margin: 0; font-size: 11px; color: #4CAF50;">✅ 图片 ${result.index}: 成功</p>
                                    <p style="margin: 1px 0; font-size: 10px; color: #ccc;">尺寸: ${result.size.width}x${result.size.height} | 耗时: ${result.loadTime}ms</p>
                                    <p style="margin: 1px 0; font-size: 9px; color: #999; word-break: break-all;">URL: ${result.url}</p>
                                </div>
                            `;
                        } else {
                            html += `
                                <div style="margin: 5px 0; padding: 6px; background: rgba(244, 67, 54, 0.1); border-radius: 3px; border-left: 3px solid #f44336;">
                                    <p style="margin: 0; font-size: 11px; color: #f44336;">❌ 图片 ${result.index}: 失败</p>
                                    <p style="margin: 1px 0; font-size: 10px; color: #ccc;">耗时: ${result.loadTime}ms</p>
                                    <p style="margin: 1px 0; font-size: 9px; color: #999; word-break: break-all;">URL: ${result.url}</p>
                                </div>
                            `;
                        }
                    });
                    
                    html += '</div>';
                    resultDiv.innerHTML = html;
                    
                    console.log(`🎯 图片测试总结: ${successCount}/${totalImages} 张成功`);
                } else {
                    // 显示进度
                    resultDiv.innerHTML = `
                        <p style="color: yellow;">🔄 测试进度: ${completedTests}/${totalImages} 张图片已完成</p>
                        <div style="background: rgba(255,255,255,0.1); border-radius: 10px; height: 6px; margin: 5px 0;">
                            <div style="background: #4CAF50; height: 100%; border-radius: 10px; width: ${(completedTests / totalImages) * 100}%; transition: width 0.3s ease;"></div>
                        </div>
                    `;
                }
            }
        }
        
        // 打开App
        function openApp() {
            const appUrl = `jinzhongheritage://activity/${<?php echo $activityId; ?>}`;
            const fallbackUrl = 'https://www.zwolno.icu/archives/134/';
            
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = appUrl;
            document.body.appendChild(iframe);
            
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
                navigator.share({
                    title: '<?php echo addslashes($shareTitle); ?>',
                    text: '<?php echo addslashes($shareDescription); ?>',
                    url: '<?php echo $shareUrl; ?>'
                }).catch(err => console.log('分享失败:', err));
            } else {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText('<?php echo $shareUrl; ?>').then(() => {
                        showNotification('链接已复制到剪贴板！', 'success');
                    });
                } else {
                    prompt('请复制以下链接分享：', '<?php echo $shareUrl; ?>');
                }
            }
        }
        
        // 打开地图
        function openMap() {
            const lat = <?php echo $activity['latitude'] ?: 0; ?>;
            const lng = <?php echo $activity['longitude'] ?: 0; ?>;
            const activityAddress = '<?php echo addslashes($activity['address'] ?? $activity['name']); ?>';
            
            if (!lat || !lng) {
                showNotification('暂无位置信息', 'error');
                return;
            }
            
            const amapUrl = `https://uri.amap.com/navigation?to=${lng},${lat},${encodeURIComponent(activityAddress)}&mode=car&policy=1&src=webapp&coordinate=gaode&callnative=0`;
            
            showNotification('正在跳转到高德地图...', 'info');
            
            setTimeout(() => {
                window.open(amapUrl, '_blank');
            }, 500);
        }
        
        // 通知功能
        function showNotification(message, type = 'info', duration = 3000) {
            const notification = document.createElement('div');
            
            const colors = {
                success: '#10b981',
                error: '#ef4444',
                warning: '#f59e0b',
                info: '#1E88E5'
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
            
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (document.body.contains(notification)) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, duration);
            
            notification.addEventListener('click', () => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (document.body.contains(notification)) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            });
        }
    </script>
</body>
</html>
