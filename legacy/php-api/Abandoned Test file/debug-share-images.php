<?php
/**
 * 调试share.php中的图片显示问题
 */

// 使用和share.php相同的数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_zwolno_icu');
define('DB_USER', 'api_zwolno_icu');
define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');
define('DB_CHARSET', 'utf8mb4');
define('BASE_URL', 'https://api.zwolno.icu/api');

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

$buildingId = 1;

try {
    $pdo = getDbConnection();
    
    $stmt = $pdo->prepare("
        SELECT 
            id, name, description, image, images, location, 
            longitude, latitude, ar_model, visit_count,
            create_time, update_time
        FROM buildings 
        WHERE id = ? AND status = 1
    ");
    $stmt->execute([$buildingId]);
    $building = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$building) {
        throw new Exception('景点不存在');
    }
    
} catch (Exception $e) {
    die('错误: ' . $e->getMessage());
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Share.php图片显示调试</title>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .debug-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { color: green; }
    .error { color: red; }
    .warning { color: orange; }
    .test-image { max-width: 200px; border: 2px solid #ddd; margin: 10px 0; }
    pre { background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style></head><body>";

echo "<h1>Share.php 图片显示调试</h1>";

// 显示原始数据
echo "<div class='debug-section'>";
echo "<h2>1. 数据库原始数据</h2>";
echo "<p><strong>ID:</strong> " . $building['id'] . "</p>";
echo "<p><strong>名称:</strong> " . $building['name'] . "</p>";
echo "<p><strong>主图片字段:</strong> " . htmlspecialchars($building['image'] ?: '(空)') . "</p>";
echo "<p><strong>图片集合字段:</strong> " . htmlspecialchars($building['images'] ?: '(空)') . "</p>";
echo "</div>";

// 处理图片URL（使用和share.php相同的逻辑）
$baseUrl = BASE_URL;
$mainImage = '';

echo "<div class='debug-section'>";
echo "<h2>2. 图片URL处理过程</h2>";
echo "<p><strong>BASE_URL:</strong> $baseUrl</p>";

// 处理主图片
if (!empty($building['image'])) {
    $imagePath = trim($building['image']);
    echo "<p><strong>原始主图片路径:</strong> " . htmlspecialchars($imagePath) . "</p>";
    
    if (strpos($imagePath, 'http') === 0) {
        $mainImage = $imagePath;
        echo "<p class='success'>✅ 主图片是完整URL</p>";
    } else {
        if (strpos($imagePath, '/') !== 0) {
            $imagePath = '/' . $imagePath;
        }
        $mainImage = $baseUrl . $imagePath;
        echo "<p class='success'>✅ 主图片拼接BASE_URL</p>";
    }
    
    echo "<p><strong>最终主图片URL:</strong> " . htmlspecialchars($mainImage) . "</p>";
} else {
    echo "<p class='error'>❌ 主图片字段为空</p>";
}
echo "</div>";

// 处理图片集合
$imageGallery = [];
echo "<div class='debug-section'>";
echo "<h2>3. 图片集合处理过程</h2>";

if (!empty($building['images'])) {
    echo "<p><strong>原始JSON:</strong> " . htmlspecialchars($building['images']) . "</p>";
    
    try {
        $imagesJson = $building['images'];
        $imagesJson = stripslashes($imagesJson);
        
        echo "<p><strong>去转义后:</strong> " . htmlspecialchars($imagesJson) . "</p>";
        
        if (strpos($imagesJson, '\\/') !== false) {
            $imagesJson = str_replace('\\/', '/', $imagesJson);
            echo "<p><strong>修复路径分隔符后:</strong> " . htmlspecialchars($imagesJson) . "</p>";
        }
        
        $imageArray = json_decode($imagesJson, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON解析错误: ' . json_last_error_msg());
        }
        
        echo "<p class='success'>✅ JSON解析成功</p>";
        echo "<pre>" . print_r($imageArray, true) . "</pre>";
        
        if (is_array($imageArray)) {
            foreach ($imageArray as $index => $img) {
                if (!empty($img)) {
                    $imgPath = trim($img);
                    $imgPath = str_replace(['\\/', '\\\\'], ['/', '/'], $imgPath);
                    
                    echo "<p><strong>图片 #" . ($index + 1) . ":</strong></p>";
                    echo "<p>&nbsp;&nbsp;原始: " . htmlspecialchars($img) . "</p>";
                    echo "<p>&nbsp;&nbsp;清理后: " . htmlspecialchars($imgPath) . "</p>";
                    
                    if (strpos($imgPath, 'http') === 0) {
                        $imageGallery[] = $imgPath;
                        echo "<p>&nbsp;&nbsp;✅ 是完整URL</p>";
                    } else {
                        if (strpos($imgPath, '/') !== 0) {
                            $imgPath = '/' . $imgPath;
                        }
                        $finalUrl = $baseUrl . $imgPath;
                        $imageGallery[] = $finalUrl;
                        echo "<p>&nbsp;&nbsp;✅ 拼接为: " . htmlspecialchars($finalUrl) . "</p>";
                    }
                }
            }
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ 处理失败: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='warning'>⚠️ 图片集合字段为空</p>";
}
echo "</div>";

// 最终结果
echo "<div class='debug-section'>";
echo "<h2>4. 最终处理结果</h2>";
echo "<p><strong>主图片:</strong> " . htmlspecialchars($mainImage ?: '无') . "</p>";
echo "<p><strong>图片集合数量:</strong> " . count($imageGallery) . "</p>";

if (!empty($imageGallery)) {
    echo "<p><strong>图片集合:</strong></p>";
    echo "<ul>";
    foreach ($imageGallery as $index => $img) {
        echo "<li>" . htmlspecialchars($img) . "</li>";
    }
    echo "</ul>";
}
echo "</div>";

// URL访问测试
echo "<div class='debug-section'>";
echo "<h2>5. 图片URL访问测试</h2>";

$testImages = array_filter(array_merge([$mainImage], $imageGallery));

foreach ($testImages as $index => $url) {
    if (empty($url)) continue;
    
    echo "<div style='margin: 15px 0; padding: 10px; border: 1px solid #eee;'>";
    echo "<h3>图片 #" . ($index + 1) . "</h3>";
    echo "<p><strong>URL:</strong> " . htmlspecialchars($url) . "</p>";
    
    // CURL测试
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    
    $status = $httpCode == 200 ? 'success' : 'error';
    $statusText = $httpCode == 200 ? '✅ 可访问' : '❌ 不可访问';
    echo "<p class='$status'><strong>HTTP状态:</strong> $httpCode $statusText</p>";
    echo "<p><strong>内容类型:</strong> $contentType</p>";
    
    // 图片显示测试
    echo "<p><strong>浏览器显示测试:</strong></p>";
    echo "<img src='$url' class='test-image' ";
    echo "onerror=\"this.style.border='2px solid red'; this.nextSibling.innerHTML='❌ 浏览器加载失败';\" ";
    echo "onload=\"this.style.border='2px solid green'; this.nextSibling.innerHTML='✅ 浏览器加载成功';\">";
    echo "<div>加载中...</div>";
    
    echo "</div>";
}
echo "</div>";

// JavaScript测试
echo "<div class='debug-section'>";
echo "<h2>6. JavaScript处理测试</h2>";
echo "<p>模拟share.php中的JavaScript图片处理:</p>";

echo "<script>";
echo "const images = " . json_encode($imageGallery) . ";";
echo "console.log('图片数组:', images);";
echo "console.log('图片数量:', images.length);";
echo "if (images.length > 0) {";
echo "    console.log('第一张图片:', images[0]);";
echo "    const heroBackground = document.createElement('div');";
echo "    heroBackground.style.width = '200px';";
echo "    heroBackground.style.height = '150px';";
echo "    heroBackground.style.border = '2px solid #ddd';";
echo "    heroBackground.style.backgroundSize = 'cover';";
echo "    heroBackground.style.backgroundPosition = 'center';";
echo "    heroBackground.style.margin = '10px 0';";
echo "    ";
echo "    const img = new Image();";
echo "    img.onload = function() {";
echo "        heroBackground.style.backgroundImage = 'url(' + images[0] + ')';";
echo "        heroBackground.style.border = '2px solid green';";
echo "        console.log('✅ JavaScript设置背景图片成功');";
echo "    };";
echo "    img.onerror = function() {";
echo "        heroBackground.style.border = '2px solid red';";
echo "        heroBackground.innerHTML = '❌ JavaScript加载失败';";
echo "        console.log('❌ JavaScript设置背景图片失败');";
echo "    };";
echo "    img.src = images[0];";
echo "    ";
echo "    const jsTestDiv = document.querySelector('#js-test');";
echo "    jsTestDiv.appendChild(heroBackground);";
echo "}";
echo "</script>";

echo "<div id='js-test'>";
echo "<p><strong>JavaScript背景图片测试:</strong></p>";
echo "</div>";

echo "</div>";

echo "<div class='debug-section'>";
echo "<h2>7. 建议解决方案</h2>";
echo "<p>基于以上测试结果，请检查以下问题：</p>";
echo "<ul>";
echo "<li>确认所有图片URL返回200状态码</li>";
echo "<li>检查share.php中的JavaScript是否有错误</li>";
echo "<li>检查浏览器控制台是否有JavaScript错误</li>";
echo "<li>清除浏览器缓存后重试</li>";
echo "<li>检查CSS样式是否隐藏了图片</li>";
echo "</ul>";
echo "</div>";

echo "</body></html>";
?>