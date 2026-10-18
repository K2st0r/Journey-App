<?php
/**
 * 清除FastAdmin缓存
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>清除缓存</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧹 清除FastAdmin缓存</h1>
        
        <?php
        $rootPath = realpath(dirname(__FILE__) . '/../') . '/';
        $cacheDir = $rootPath . 'runtime/cache/';
        $tempDir = $rootPath . 'runtime/temp/';
        $logDir = $rootPath . 'runtime/log/';
        
        function clearDirectory($dir, $name) {
            if (!is_dir($dir)) {
                echo '<div class="error">❌ 目录不存在: ' . $name . '</div>';
                return false;
            }
            
            $files = glob($dir . '*');
            $count = 0;
            foreach ($files as $file) {
                if (is_file($file)) {
                    if (unlink($file)) {
                        $count++;
                    }
                } elseif (is_dir($file)) {
                    // 递归删除子目录
                    $subFiles = glob($file . '/*');
                    foreach ($subFiles as $subFile) {
                        if (is_file($subFile)) {
                            unlink($subFile);
                            $count++;
                        }
                    }
                }
            }
            
            echo '<div class="success">✅ 清除 ' . $name . ': ' . $count . ' 个文件</div>';
            return true;
        }
        
        // 清除各种缓存
        clearDirectory($cacheDir, '缓存文件');
        clearDirectory($tempDir, '临时文件');
        clearDirectory($logDir, '日志文件');
        
        echo '<div class="success">🎉 缓存清理完成！</div>';
        ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="test_db_direct.php" style="color: #007bff;">🔗 测试数据库连接</a> |
            <a href="../yFGECBTqYg.php/app/users/index?ref=addtabs" style="color: #007bff;">🔗 测试用户页面</a>
        </div>
    </div>
</body>
</html>