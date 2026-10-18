<?php
/**
 * 测试用户信息API
 */

// 引入配置文件和工具函数
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/auth.php';

// 设置内容类型
header('Content-Type: text/html; charset=utf-8');

// 测试数据
$testUserId = 8; // 您提到的用户ID是8

// 获取数据库连接
$db = null;
$dbConnected = false;
$errorMessage = '';
$user = null;

try {
    $db = getDbConnection();
    $dbConnected = true;
    
    // 尝试查询用户
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$testUserId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $errorMessage = $e->getMessage();
}

// 测试API调用
function testUserInfoApi($userId) {
    $baseUrl = "https://api.zwolno.icu"; // 替换为实际API地址
    $url = $baseUrl . "/api/user/info?userId={$userId}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'url' => $url,
        'httpCode' => $httpCode,
        'response' => $response,
        'error' => $error
    ];
}

$apiTest = null;
if ($dbConnected && $user) {
    $apiTest = testUserInfoApi($testUserId);
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>用户信息API测试</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .success {
            color: green;
            background: #e8f5e9;
            padding: 10px;
            border-radius: 4px;
        }
        .error {
            color: red;
            background: #ffebee;
            padding: 10px;
            border-radius: 4px;
        }
        .warning {
            color: #ff8f00;
            background: #fff8e1;
            padding: 10px;
            border-radius: 4px; 
        }
        h1 {
            color: #333;
        }
        .info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        code {
            background: #f8f8f8;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: monospace;
            white-space: pre-wrap;
            word-break: break-all;
        }
        pre {
            background: #f8f8f8;
            padding: 10px;
            border-radius: 4px;
            overflow: auto;
        }
    </style>
</head>
<body>
    <h1>用户信息API测试</h1>
    
    <div class="info">
        <h2>数据库连接</h2>
        <?php if ($dbConnected): ?>
            <p class="success">数据库连接成功</p>
        <?php else: ?>
            <p class="error">数据库连接失败: <?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="info">
        <h2>用户信息查询</h2>
        <?php if ($user): ?>
            <p class="success">用户ID <?php echo htmlspecialchars($testUserId); ?> 存在于数据库中</p>
            <pre><?php echo htmlspecialchars(json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
        <?php else: ?>
            <p class="warning">用户ID <?php echo htmlspecialchars($testUserId); ?> 不存在于数据库中</p>
            <p>请确认用户ID是否正确，或者在数据库中创建此用户</p>
        <?php endif; ?>
    </div>
    
    <?php if ($apiTest): ?>
    <div class="info">
        <h2>API测试</h2>
        <p>请求URL: <code><?php echo htmlspecialchars($apiTest['url']); ?></code></p>
        <p>HTTP状态码: <?php echo $apiTest['httpCode']; ?></p>
        
        <?php if ($apiTest['httpCode'] == 200): ?>
            <p class="success">API请求成功</p>
        <?php else: ?>
            <p class="error">API请求失败 (HTTP <?php echo $apiTest['httpCode']; ?>)</p>
        <?php endif; ?>
        
        <?php if ($apiTest['error']): ?>
            <p class="error">错误: <?php echo htmlspecialchars($apiTest['error']); ?></p>
        <?php endif; ?>
        
        <h3>响应内容:</h3>
        <pre><code><?php echo htmlspecialchars($apiTest['response']); ?></code></pre>
    </div>
    <?php endif; ?>
    
    <div class="info">
        <h2>手动测试API</h2>
        <p>您可以通过以下链接直接测试API:</p>
        <p><a href="https://api.zwolno.icu/api/user/info?userId=<?php echo $testUserId; ?>" target="_blank">https://api.zwolno.icu/api/user/info?userId=<?php echo $testUserId; ?></a></p>
    </div>
    
    <div class="info">
        <h2>排查问题</h2>
        <ol>
            <li>确保API路径正确：<code>/api/user/info</code></li>
            <li>确保URL参数格式正确：<code>?userId=8</code></li>
            <li>检查后端路由是否正确处理此路径</li>
            <li>确保数据库中存在此用户ID</li>
            <li>查看服务器错误日志获取详细信息</li>
        </ol>
    </div>
</body>
</html> 