<?php
/**
 * 文物分享页面
 * 当用户点击文物分享链接时，显示文物的详细信息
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
        $logFile = __DIR__ . '/logs/heritage-share-' . date('Y-m-d') . '.log';
        $time = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = "[$time] [$level] $message $contextStr\n";
        
        @file_put_contents($logFile, $logLine, FILE_APPEND);
    }
}

// 获取文物ID
$heritageId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($heritageId <= 0) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>文物不存在</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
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
            <h1>🏺 文物信息不存在</h1>
            <p>您访问的文物信息不存在或已被删除</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 连接数据库获取文物信息
try {
    $pdo = getDbConnection();
    
    // 查询文物详细信息
    $stmt = $pdo->prepare("
        SELECT 
            id, name, description, image, images, location, period,
            coordinates, category_id, tags, rating, historical_value,
            artistic_value, preservation_state, is_featured, is_new,
            view_count, favorite_count, created_at, updated_at
        FROM heritage 
        WHERE id = ?
    ");
    $stmt->execute([$heritageId]);
    $heritage = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$heritage) {
        http_response_code(404);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>文物不存在</title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body { 
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
                    background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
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
                <h1>🏺 文物信息不存在</h1>
                <p>您访问的文物信息不存在或已被删除</p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // 更新浏览量
    $updateStmt = $pdo->prepare("UPDATE heritage SET view_count = view_count + 1 WHERE id = ?");
    $updateStmt->execute([$heritageId]);
    
    // 查询相关文物（相同分类，排除当前文物）
    $relatedHeritages = [];
    if ($heritage['category_id']) {
        $relatedStmt = $pdo->prepare("
            SELECT id, name, image, rating, view_count, category_id
            FROM heritage 
            WHERE category_id = ? AND id != ? 
            ORDER BY view_count DESC, rating DESC 
            LIMIT 6
        ");
        $relatedStmt->execute([$heritage['category_id'], $heritageId]);
        $relatedHeritages = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 处理相关文物的数据，确保ID有效和图片URL正确
        foreach ($relatedHeritages as $key => $related) {
            // 验证ID是否有效
            if (empty($related['id']) || !is_numeric($related['id'])) {
                logMessage('WARNING', '相关文物ID无效', ['related_data' => $related]);
                unset($relatedHeritages[$key]);
                continue;
            }
            
            // 处理图片URL
            if (!empty($related['image'])) {
                $imageUrl = trim($related['image']);
                // 如果是相对路径，添加BASE_URL前缀
                if (!preg_match('/^https?:\/\//', $imageUrl)) {
                    $relatedHeritages[$key]['processed_image'] = BASE_URL . '/' . ltrim($imageUrl, '/');
                } else {
                    $relatedHeritages[$key]['processed_image'] = $imageUrl;
                }
            } else {
                // 如果没有图片，使用默认图片
                $relatedHeritages[$key]['processed_image'] = 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=400&h=300&fit=crop&crop=center';
            }
            
            logMessage('DEBUG', '相关文物数据处理', [
                'id' => $related['id'],
                'name' => $related['name'],
                'original_image' => $related['image'],
                'processed_image' => $relatedHeritages[$key]['processed_image']
            ]);
        }
        
        // 重新索引数组
        $relatedHeritages = array_values($relatedHeritages);
        
        logMessage('DEBUG', '相关文物查询结果', [
            'category_id' => $heritage['category_id'],
            'current_id' => $heritageId,
            'related_count' => count($relatedHeritages),
            'related_ids' => array_column($relatedHeritages, 'id')
        ]);
    }
    
    // 简化图片处理 - 只使用image字段
    $mainImage = '';
    
    // 直接使用数据库中的image字段
    if (!empty($heritage['image'])) {
        $mainImage = trim($heritage['image']);
        
        logMessage('DEBUG', '图片处理', [
            'heritage_id' => $heritageId,
            'image_url' => $mainImage
        ]);
    } else {
        // 如果没有图片，使用默认图片
        $mainImage = 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&h=600&fit=crop&crop=center';
        
        logMessage('INFO', '使用默认图片', ['default_image' => $mainImage]);
    }
    
    // 只创建包含一张图片的数组，简化JavaScript处理
    $imageGallery = [$mainImage];
    
    // 处理坐标信息
    $latitude = 0;
    $longitude = 0;
    if (!empty($heritage['coordinates'])) {
        try {
            $coordinates = json_decode($heritage['coordinates'], true);
            if (is_array($coordinates)) {
                $latitude = isset($coordinates['latitude']) ? floatval($coordinates['latitude']) : 0;
                $longitude = isset($coordinates['longitude']) ? floatval($coordinates['longitude']) : 0;
            }
        } catch (Exception $e) {
            logMessage('WARNING', '坐标信息解析失败', [
                'coordinates' => $heritage['coordinates'], 
                'error' => $e->getMessage()
            ]);
        }
    }
    
    // 记录图片信息用于调试
    logMessage('DEBUG', '图片处理结果', [
        'heritage_id' => $heritageId,
        'heritage_image' => $heritage['image'],
        'heritage_images' => $heritage['images'],
        'main_image' => $mainImage,
        'gallery_count' => count($imageGallery),
        'gallery_images' => $imageGallery
    ]);
    
    // 处理分类信息
    $categoryNames = [
        1 => '全部',
        2 => '古建筑', 
        3 => '革命遗产',
        4 => '陶瓷器',
        5 => '青铜器'
    ];
    $categoryName = isset($categoryNames[$heritage['category_id']]) ? $categoryNames[$heritage['category_id']] : '全部';
    
    // 处理景点标签
    $heritageTags = [];
    if (!empty($heritage['tags'])) {
        try {
            // 处理可能的JSON格式标签
            $tagsJson = $heritage['tags'];
            
            // 移除可能的转义字符
            $tagsJson = stripslashes($tagsJson);
            
            $tagsArray = json_decode($tagsJson, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($tagsArray)) {
                // JSON格式解析成功
                $heritageTags = array_filter($tagsArray, function($tag) {
                    return !empty(trim($tag));
                });
            } else {
                // 如果不是JSON，尝试按逗号分隔
                $tagsString = str_replace(['[', ']', '"'], '', $heritage['tags']);
                $tagsArray = explode(',', $tagsString);
                
                foreach ($tagsArray as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag)) {
                        $heritageTags[] = $tag;
                    }
                }
            }
            
            // 记录标签处理结果
            logMessage('DEBUG', '标签处理', [
                'original_tags' => $heritage['tags'],
                'processed_tags' => $heritageTags,
                'tags_count' => count($heritageTags)
            ]);
            
        } catch (Exception $e) {
            logMessage('WARNING', '标签解析失败', [
                'tags' => $heritage['tags'], 
                'error' => $e->getMessage()
            ]);
        }
    }
        
    // 准备分享信息
    $shareTitle = $heritage['name'] . ' - 智"绘"文物';
    $shareDescription = $heritage['description'] ? mb_substr(strip_tags($heritage['description']), 0, 120) . '...' : '发现智"绘"文物之美，感受历史文化魅力';
    $shareImage = $mainImage;
    $shareUrl = BASE_URL . '/heritage_share.php?id=' . $heritageId;
    
} catch (Exception $e) {
    logMessage('ERROR', '获取文物分享信息失败', ['error' => $e->getMessage(), 'id' => $heritageId]);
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
            <p>获取文物信息时发生错误：<?php echo htmlspecialchars($e->getMessage()); ?></p>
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
    <meta name="keywords" content="智绘日照,文物,文化遗产,<?php echo htmlspecialchars($heritage['name']); ?>">
    <meta name="author" content="智"绘"文物">
    
    <!-- Open Graph Meta Tags (Facebook, LinkedIn) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($shareTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($shareDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($shareImage); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($shareUrl); ?>">
    <meta property="og:site_name" content="智"绘"文物">
    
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
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 50%, #dc2626 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .page-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            min-height: 100vh;
            position: relative;
            box-shadow: 0 25px 50px rgba(194, 65, 12, 0.25);
        }
        
        .hero-section {
            position: relative;
            height: 45vh;
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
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
            background: linear-gradient(45deg, rgba(194, 65, 12, 0.3), rgba(234, 88, 12, 0.4));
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
        
        .heritage-name {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 12px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease 0.4s both;
            background: linear-gradient(135deg, #ffffff, #fef3c7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .period-location-badge {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 12px;
            animation: fadeIn 1s ease 0.6s both;
        }
        
        .period-badge, .location-badge {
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
            box-shadow: 0 8px 25px rgba(194, 65, 12, 0.2);
        }
        
        /* 图片导航样式已移除，因为只有一张图片 */
        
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
            color: #c2410c;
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
        
        /* 文物特色标签样式 */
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
            background: linear-gradient(135deg, #fed7aa 0%, #ffedd5 100%);
            color: #c2410c;
            border: 1px solid rgba(194, 65, 12, 0.2);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(194, 65, 12, 0.1);
        }
        
        .tag-item:hover {
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
            color: white;
            border-color: #c2410c;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(194, 65, 12, 0.2);
        }
        
        /* 文物详细信息区域 - 简化版本 */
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
        
        .rating-card {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #f59e0b;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.15);
        }
        
        .rating-card .info-card-title {
            color: #92400e;
            font-weight: 700;
        }
        
        .rating-card .info-card-desc {
            color: #78350f;
            font-weight: 600;
        }
        
        /* 文物描述样式 */
        .description-section {
            background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border-left: 5px solid #c2410c;
            animation: fadeInUp 1s ease 1s both;
            box-shadow: 0 8px 25px rgba(194, 65, 12, 0.1);
        }
        
        .description-title {
            font-size: 22px;
            font-weight: 700;
            color: #c2410c;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .description-title::before {
            content: '📖';
            font-size: 24px;
        }
        
        .description-content {
            font-size: 16px;
            line-height: 1.8;
            color: #451a03;
            text-align: justify;
            letter-spacing: 0.3px;
        }
        
        /* 相关文物样式 */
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
            content: '🔗';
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
        
        .related-overlay {
            display: none; /* 隐藏评分和浏览量 */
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
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            box-shadow: 0 4px 15px rgba(30, 64, 175, 0.3);
        }
        
        .btn-primary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 64, 175, 0.4);
        }
        
        .btn-secondary-wrapper .btn-decorator {
            width: 50%;
            background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        
        .btn-secondary-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 58, 237, 0.4);
        }
        
        .btn-navigation-wrapper .btn-decorator {
            width: 65%;
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
        }
        
        .btn-navigation-wrapper:hover .btn-decorator {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(5, 150, 105, 0.4);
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
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
            color: white;
        }
        
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(194, 65, 12, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
            color: white;
        }
        
        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
        }
        
        .btn-navigation {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
        }
        
        .btn-navigation:hover {
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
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
            background: linear-gradient(90deg, #c2410c, #ea580c, #f59e0b);
            border-radius: 2px;
        }
        
        .footer-logo {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #c2410c, #ea580c);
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
            background: linear-gradient(90deg, #c2410c, #ea580c);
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
            
            .heritage-name {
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
            
            .description-section {
                padding: 20px;
                margin-bottom: 30px;
            }
            
            .description-title {
                font-size: 20px;
                margin-bottom: 12px;
            }
            
            .description-content {
                font-size: 15px;
                line-height: 1.7;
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
            
            .related-section::after {
                display: none;
            }
            
            .action-section {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .heritage-name {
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
            
            .info-section-simple::after {
                display: none;
            }
            
            .description-section {
                padding: 18px;
                margin-bottom: 25px;
                border-radius: 16px;
            }
            
            .description-title {
                font-size: 18px;
                margin-bottom: 10px;
            }
            
            .description-content {
                font-size: 14px;
                line-height: 1.6;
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
            
            .related-section::after {
                display: none;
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
                <div class="app-title">智"绘"文物·<strong><?php echo htmlspecialchars($categoryName); ?></strong></div>
                <h1 class="heritage-name"><?php echo htmlspecialchars($heritage['name']); ?></h1>
                <div class="period-location-badge">
                    <?php if ($heritage['period']): ?>
                    <div class="period-badge">
                        <span>🏛️</span>
                        <?php echo htmlspecialchars($heritage['period']); ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($heritage['location']): ?>
                    <div class="location-badge">
                        <span>📍</span>
                        <?php echo htmlspecialchars($heritage['location']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 图片导航已移除，因为只有一张图片 -->
            
            <!-- 悬浮信息卡片 -->
            <div class="floating-info top-right">
                <div class="info-label">浏览量</div>
                <div class="info-value centered">
                    <span><?php echo number_format($heritage['view_count'] + 1); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Content Section -->
        <div class="content-section">
            <!-- 文物特色标签 -->
            <?php if (!empty($heritageTags)): ?>
            <div class="tags-section">
                <div class="tags-container">
                    <?php foreach ($heritageTags as $tag): ?>
                    <span class="tag-item"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 文物详细信息 -->
            <div class="info-section-simple">
                <div class="info-cards-grid">
                    <?php if ($heritage['rating']): ?>
                    <div class="info-card rating-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">⭐</div>
                            <div class="info-card-title">综合评分</div>
                        </div>
                        <div class="info-card-desc"><?php echo number_format($heritage['rating'], 1); ?> 分</div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($heritage['historical_value']): ?>
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">📜</div>
                            <div class="info-card-title">历史价值</div>
                        </div>
                        <div class="info-card-desc"><?php echo number_format($heritage['historical_value'], 1); ?> 分</div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($heritage['artistic_value']): ?>
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">🎨</div>
                            <div class="info-card-title">艺术价值</div>
                        </div>
                        <div class="info-card-desc"><?php echo number_format($heritage['artistic_value'], 1); ?> 分</div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($heritage['preservation_state']): ?>
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">🛡️</div>
                            <div class="info-card-title">保存状况</div>
                        </div>
                        <div class="info-card-desc"><?php echo number_format($heritage['preservation_state'], 1); ?> 分</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 文物描述 -->
            <?php if ($heritage['description']): ?>
            <div class="description-section">
                <h3 class="description-title">文物介绍</h3>
                <div class="description-content">
                    <?php echo nl2br(htmlspecialchars($heritage['description'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 相关文物 -->
            <?php if (!empty($relatedHeritages)): ?>
            <div class="related-section">
                <div class="related-header">
                    <h3 class="related-title">相关文物</h3>
                    <span class="related-swipe-hint">← 左滑查看更多</span>
                </div>
                <div class="related-grid">
                    <?php foreach ($relatedHeritages as $related): ?>
                    <?php 
                        // 确保ID有效
                        $relatedId = intval($related['id']);
                        $relatedUrl = BASE_URL . '/heritage_share.php?id=' . $relatedId;
                        $relatedImage = htmlspecialchars($related['processed_image'] ?? '');
                        $relatedName = htmlspecialchars($related['name'] ?? '未知文物');
                        
                        // 简化后的相关文物处理（与 activity_share.php 保持一致）
                    ?>
                    <?php if ($relatedId > 0): ?>
                    <div class="related-item" onclick="window.open('<?php echo BASE_URL; ?>/heritage_share.php?id=<?php echo $relatedId; ?>', '_blank')">
                        <div class="related-image" style="background-image: url('<?php echo $relatedImage; ?>');"></div>
                        <div class="related-content">
                            <h4 class="related-name"><?php echo $relatedName; ?></h4>
                            <div class="related-category"><?php echo htmlspecialchars($categoryName); ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- 跳过无效的相关文物 -->
                    <script>console.warn('跳过无效的相关文物ID:', <?php echo json_encode($related); ?>);</script>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="action-section">
                <div class="btn-wrapper btn-primary-wrapper">
                    <div class="btn-decorator"></div>
                    <a href="#" class="action-btn btn-primary" onclick="openApp()">
                        🏺 体验文物AR
                    </a>
                </div>
                <div class="btn-wrapper btn-secondary-wrapper">
                    <div class="btn-decorator"></div>
                    <a href="#" class="action-btn btn-secondary" onclick="share()">
                        📤 分享文物
                    </a>
                </div>
                <?php if ($latitude && $longitude): ?>
                <div class="btn-wrapper btn-navigation-wrapper">
                    <div class="btn-decorator"></div>
                    <button class="action-btn btn-navigation" onclick="openMap()">
                        🗺️ 地图
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">智"绘"日照</div>
            <div class="footer-text">传承历史·数字未来</div>
            <div class="footer-info">© 2025 智"绘"文物 · 让历史文化触手可及</div>
        </div>
    </div>
    
    <!-- 调试信息 -->
    <?php if (isset($_GET['debug'])): ?>
    <div id="debugInfo" style="position: fixed; bottom: 10px; left: 10px; background: rgba(0,0,0,0.8); color: white; padding: 10px; border-radius: 5px; font-size: 12px; max-width: 400px; z-index: 9999; max-height: 400px; overflow-y: auto;">
        <h4>调试信息:</h4>
        <p><strong>文物ID:</strong> <?php echo $heritageId; ?></p>
        <p><strong>分类ID:</strong> <?php echo $heritage['category_id'] ?? '空'; ?></p>
        <p><strong>分类名称:</strong> <?php echo htmlspecialchars($categoryName); ?></p>
        <p><strong>图片字段内容:</strong> <br><small style="word-break: break-all;"><?php echo htmlspecialchars($heritage['image'] ?? '空'); ?></small></p>
        <p><strong>最终图片URL:</strong> <br><small style="word-break: break-all;"><?php echo htmlspecialchars($mainImage ?? '空'); ?></small></p>
        
        <?php if (!empty($relatedHeritages)): ?>
        <hr style="border: 1px solid #666; margin: 10px 0;">
        <p><strong>相关文物数量:</strong> <?php echo count($relatedHeritages); ?></p>
        <div style="max-height: 150px; overflow-y: auto; margin-top: 5px;">
            <?php foreach ($relatedHeritages as $index => $related): ?>
            <div style="background: rgba(255,255,255,0.1); padding: 5px; margin: 3px 0; border-radius: 3px;">
                <p style="margin: 2px 0;"><strong>相关文物 #<?php echo ($index + 1); ?>:</strong></p>
                <p style="margin: 1px 0; font-size: 11px;">ID: <?php echo intval($related['id']); ?></p>
                <p style="margin: 1px 0; font-size: 11px;">名称: <?php echo htmlspecialchars($related['name']); ?></p>
                <p style="margin: 1px 0; font-size: 11px;">图片: <span style="word-break: break-all;"><?php echo htmlspecialchars($related['processed_image'] ?? '空'); ?></span></p>
                <button onclick="window.open('<?php echo BASE_URL; ?>/heritage_share.php?id=<?php echo intval($related['id']); ?>', '_blank')" 
                        style="background: #2196F3; color: white; border: none; padding: 2px 5px; border-radius: 2px; cursor: pointer; font-size: 10px; margin-top: 2px;">
                    测试跳转
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <hr style="border: 1px solid #666; margin: 10px 0;">
        <p><strong>相关文物:</strong> 无相关文物</p>
        <?php endif; ?>
        
        <hr style="border: 1px solid #666; margin: 10px 0;">
        <div style="margin-top: 10px;">
            <button onclick="testImageLoad()" style="background: #4CAF50; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; margin-right: 5px;">测试图片加载</button>
            <button onclick="console.log('当前页面信息:', {id: <?php echo $heritageId; ?>, name: '<?php echo addslashes($heritage['name']); ?>', category: '<?php echo addslashes($categoryName); ?>'})" 
                    style="background: #FF9800; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">
                输出页面信息
            </button>
        </div>
        <div id="imageTestResult" style="margin-top: 10px;"></div>
    </div>
    <?php endif; ?>
    
    <script>
        // 图片数据
        const images = <?php echo json_encode($imageGallery); ?>;
        let currentImageIndex = 0;
        
        // 页面加载完成后的处理
        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== 文物分享页面调试信息 ===');
            console.log('文物ID:', <?php echo $heritageId; ?>);
            console.log('图片字段内容:', '<?php echo addslashes($heritage['image'] ?? ''); ?>');
            console.log('最终图片URL:', images[0]);
            console.log('相关文物数量:', <?php echo count($relatedHeritages); ?>);
            <?php if (!empty($relatedHeritages)): ?>
            console.log('相关文物列表:', <?php echo json_encode(array_map(function($item) {
                return ['id' => intval($item['id']), 'name' => $item['name']];
            }, $relatedHeritages)); ?>);
            <?php endif; ?>
            
            // 设置背景图片
            const heroBackground = document.getElementById('heroBackground');
            console.log('heroBackground元素:', heroBackground);
            
            if (heroBackground && images[0]) {
                console.log('开始设置背景图片:', images[0]);
                setBackgroundImage(heroBackground, images[0]);
            } else if (heroBackground) {
                console.log('没有图片，使用默认背景');
                heroBackground.style.background = 'linear-gradient(135deg, #c2410c 0%, #ea580c 100%)';
            } else {
                console.error('未找到heroBackground元素');
            }
            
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
            
            // 处理相关文物图片加载错误
            const relatedImages = document.querySelectorAll('.related-image');
            relatedImages.forEach(imageDiv => {
                const bgImage = imageDiv.style.backgroundImage;
                if (bgImage && bgImage !== 'none') {
                    const imageUrl = bgImage.slice(5, -2); // 移除 url(" ") 包装
                    const img = new Image();
                    img.onerror = function() {
                        console.warn('相关文物图片加载失败:', imageUrl);
                        imageDiv.style.background = 'linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%)';
                        imageDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #64748b; font-size: 14px;">图片加载失败</div>';
                    };
                    img.src = imageUrl;
                }
            });
            
            // 相关文物点击事件现在直接使用 window.open，与 activity_share.php 保持一致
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
                element.style.background = 'linear-gradient(135deg, #c2410c 0%, #ea580c 100%)';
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
        
        // 图片轮播功能已移除，因为只有一张图片
        
        // 文物详细信息已直接显示在页面中，无需弹窗
        
        // 测试图片加载功能
        function testImageLoad() {
            const resultDiv = document.getElementById('imageTestResult');
            if (!images || images.length === 0) {
                resultDiv.innerHTML = '<p style="color: red;">没有图片可测试</p>';
                return;
            }
            
            resultDiv.innerHTML = '<p style="color: yellow;">正在测试图片加载...</p>';
            
            const testUrl = images[0];
            console.log('测试图片URL:', testUrl);
            
            const img = new Image();
            const startTime = Date.now();
            
            img.onload = function() {
                const loadTime = Date.now() - startTime;
                console.log('图片加载成功，耗时:', loadTime, 'ms');
                resultDiv.innerHTML = `
                    <p style="color: green;">✅ 图片加载成功!</p>
                    <p>尺寸: ${img.width} x ${img.height}</p>
                    <p>耗时: ${loadTime}ms</p>
                    <img src="${testUrl}" style="width: 100px; height: 60px; object-fit: cover; border-radius: 3px; margin-top: 5px;" />
                `;
            };
            
            img.onerror = function() {
                const loadTime = Date.now() - startTime;
                console.error('图片加载失败，耗时:', loadTime, 'ms');
                resultDiv.innerHTML = `
                    <p style="color: red;">❌ 图片加载失败!</p>
                    <p>可能原因：</p>
                    <p style="font-size: 10px;">• URL无效或图片不存在</p>
                    <p style="font-size: 10px;">• 防盗链限制</p>
                    <p style="font-size: 10px;">• CORS跨域问题</p>
                    <p style="font-size: 10px;">• 网络连接问题</p>
                `;
            };
            
            img.src = testUrl;
        }
        
        // 打开App
        function openApp() {
            const appUrl = `jinzhongheritage://heritage/${<?php echo $heritageId; ?>}`;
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
            const lat = <?php echo $latitude ?: 0; ?>;
            const lng = <?php echo $longitude ?: 0; ?>;
            const heritageLocation = '<?php echo addslashes($heritage['location'] ?? $heritage['name']); ?>';
            
            if (!lat || !lng) {
                showNotification('暂无位置信息', 'error');
                return;
            }
            
            const amapUrl = `https://uri.amap.com/navigation?to=${lng},${lat},${encodeURIComponent(heritageLocation)}&mode=car&policy=1&src=webapp&coordinate=gaode&callnative=0`;
            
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
                info: '#c2410c'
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
