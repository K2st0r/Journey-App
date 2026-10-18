<?php
/**
 * 图片访问测试工具
 * 检查图片文件是否存在以及web访问配置
 */

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>图片访问测试</title></head><body>";
echo "<h1>图片访问测试</h1>";

// 测试的图片URL
$testUrls = [
    'https://api.zwolno.icu/uploads/buildings/jinci-shengmu.jpg',
    'https://api.zwolno.icu/uploads/buildings/jinci-shengmu-1.jpg',
    'https://api.zwolno.icu/uploads/buildings/jinci-shengmu-2.jpg',
    'https://api.zwolno.icu/uploads/buildings/jinci-shengmu-3.jpg'
];

echo "<h2>服务器信息</h2>";
echo "<p><strong>文档根目录:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p><strong>当前脚本路径:</strong> " . __FILE__ . "</p>";
echo "<p><strong>当前工作目录:</strong> " . getcwd() . "</p>";

// 检查可能的uploads目录位置
$possiblePaths = [
    $_SERVER['DOCUMENT_ROOT'] . '/uploads/buildings/',
    $_SERVER['DOCUMENT_ROOT'] . '/../uploads/buildings/',
    dirname(__FILE__) . '/uploads/buildings/',
    dirname(__FILE__) . '/../uploads/buildings/',
    '/uploads/buildings/',
    '../uploads/buildings/',
    './uploads/buildings/'
];

echo "<h2>检查uploads目录位置</h2>";
foreach ($possiblePaths as $path) {
    $realPath = realpath($path);
    $exists = is_dir($path);
    echo "<p><strong>路径:</strong> $path<br>";
    echo "<strong>真实路径:</strong> " . ($realPath ?: '不存在') . "<br>";
    echo "<strong>是否存在:</strong> " . ($exists ? '✅ 存在' : '❌ 不存在') . "</p>";
    
    if ($exists) {
        // 列出目录内容
        $files = scandir($path);
        echo "<p><strong>目录内容:</strong> " . implode(', ', array_filter($files, function($f) { return $f !== '.' && $f !== '..'; })) . "</p>";
    }
}

echo "<h2>图片URL访问测试</h2>";
foreach ($testUrls as $url) {
    echo "<div style='margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<h3>测试URL: $url</h3>";
    
    // 使用curl测试
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo "<p style='color: red;'>❌ CURL错误: $error</p>";
    } else {
        $status = $httpCode == 200 ? '✅ 成功' : '❌ 失败';
        echo "<p><strong>HTTP状态码:</strong> $httpCode $status</p>";
        echo "<p><strong>内容类型:</strong> $contentType</p>";
    }
    
    // 显示图片预览
    echo "<p><strong>图片预览:</strong></p>";
    echo "<img src='$url' style='max-width: 200px; max-height: 150px; border: 2px solid #ddd;' ";
    echo "onerror=\"this.style.border='2px solid red'; this.nextSibling.innerHTML='❌ 加载失败';\" ";
    echo "onload=\"this.style.border='2px solid green'; this.nextSibling.innerHTML='✅ 加载成功';\">";
    echo "<div>加载中...</div>";
    
    echo "</div>";
}

echo "<h2>解决方案建议</h2>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
echo "<h3>如果图片无法访问，请尝试以下解决方案：</h3>";
echo "<ol>";
echo "<li><strong>确认uploads目录位置:</strong> 确保uploads目录在web根目录下</li>";
echo "<li><strong>检查文件权限:</strong> 确保web服务器可以读取图片文件</li>";
echo "<li><strong>配置web服务器:</strong> 如果使用nginx，需要配置静态文件服务</li>";
echo "<li><strong>创建符号链接:</strong> 如果uploads在其他位置，可以创建符号链接</li>";
echo "<li><strong>修改BASE_URL:</strong> 调整share.php中的BASE_URL配置</li>";
echo "</ol>";
echo "</div>";

echo "<h2>Nginx配置示例</h2>";
echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px;'>";
echo "location /uploads/ {\n";
echo "    alias /path/to/your/uploads/;\n";
echo "    expires 30d;\n";
echo "    add_header Cache-Control \"public, immutable\";\n";
echo "}\n";
echo "</pre>";

echo "</body></html>";
?> 