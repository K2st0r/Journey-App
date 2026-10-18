<?php
/**
 * API测试脚本
 * 用于测试API功能是否正常
 */

// 引入配置文件
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// 引入工具函数
require_once __DIR__ . '/utils/auth.php';

// 设置内容类型为HTML
header('Content-Type: text/html; charset=utf-8');

// 获取数据库连接
$db = null;
$dbConnected = false;
$errorMessage = '';

try {
    $db = getDbConnection();
    $dbConnected = true;
} catch (Exception $e) {
    $errorMessage = $e->getMessage();
}

// 测试表是否存在
$tablesExist = false;
$tablesList = [];

if ($dbConnected) {
    try {
        $tables = [
            'users',
            'product',
            'category',
            'cart',
            'orders',
            'order_item',
            'address',
            'buildings',
            'forum_categories',
            'forum_posts',
            'forum_replies',
            'favorites',
            'tickets'
        ];
        
        foreach ($tables as $table) {
            $stmt = $db->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                $tablesList[] = $table;
            }
        }
        
        $tablesExist = count($tablesList) > 0;
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
    }
}

// 测试API路由
$apiEndpoints = [
    '/api/user/login',
    '/api/user/register',
    '/api/user/info',
    '/api/user/update',
    '/api/user/password',
    '/api/user/logout'
];

// API测试函数
function testApiEndpoint($endpoint, $method = 'GET', $data = []) {
    $baseUrl = "https://api.zwolno.icu"; // 替换为实际API地址
    $url = $baseUrl . $endpoint;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } else if ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'endpoint' => $endpoint,
        'method' => $method,
        'httpCode' => $httpCode,
        'response' => $response,
        'error' => $error
    ];
}

// 测试注册接口
$registerTest = testApiEndpoint('/api/user/register', 'POST', [
    'username' => 'testuser' . rand(1000, 9999),
    'password' => 'password123'
]);

?>

<!DOCTYPE html>
<html>
<head>
    <title>API测试</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        h1, h2, h3 {
            color: #2c3e50;
        }
        .card {
            background: #f9f9f9;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success {
            color: #27ae60;
            background-color: #eafaf1;
            padding: 10px;
            border-radius: 4px;
        }
        .error {
            color: #e74c3c;
            background-color: #fdedec;
            padding: 10px;
            border-radius: 4px;
        }
        .warning {
            color: #f39c12;
            background-color: #fef9e7;
            padding: 10px;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        code {
            background: #f8f8f8;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: monospace;
            white-space: pre-wrap;
        }
        .endpoint {
            font-weight: bold;
        }
        .method {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            color: white;
            font-size: 12px;
        }
        .method.get { background-color: #3498db; }
        .method.post { background-color: #2ecc71; }
        .method.put { background-color: #f39c12; }
        .method.delete { background-color: #e74c3c; }
    </style>
</head>
<body>
    <h1>晋韵古建API测试</h1>
    
    <div class="card">
        <h2>系统信息</h2>
        <p>PHP版本: <?php echo phpversion(); ?></p>
        <p>服务器时间: <?php echo date('Y-m-d H:i:s'); ?></p>
        <p>API版本: <?php echo APP_VERSION; ?></p>
    </div>
    
    <div class="card">
        <h2>数据库连接</h2>
        <?php if ($dbConnected): ?>
            <p class="success">数据库连接成功</p>
        <?php else: ?>
            <p class="error">数据库连接失败: <?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h2>数据库表</h2>
        <?php if ($tablesExist): ?>
            <p class="success">已找到以下数据表:</p>
            <ul>
                <?php foreach ($tablesList as $table): ?>
                    <li><?php echo htmlspecialchars($table); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="warning">未找到任何数据表</p>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h2>API测试</h2>
        
        <h3>用户注册测试</h3>
        <div>
            <p>端点: <span class="endpoint"><?php echo htmlspecialchars($registerTest['endpoint']); ?></span></p>
            <p>方法: <span class="method post">POST</span></p>
            <p>HTTP状态码: <?php echo $registerTest['httpCode']; ?></p>
            <?php if ($registerTest['error']): ?>
                <p class="error">错误: <?php echo htmlspecialchars($registerTest['error']); ?></p>
            <?php endif; ?>
            <p>响应:</p>
            <code><?php echo htmlspecialchars($registerTest['response']); ?></code>
        </div>
        
        <h3>可用的API端点</h3>
        <table>
            <tr>
                <th>端点</th>
                <th>方法</th>
                <th>说明</th>
            </tr>
            <tr>
                <td>/api/user/login</td>
                <td><span class="method post">POST</span></td>
                <td>用户登录</td>
            </tr>
            <tr>
                <td>/api/user/register</td>
                <td><span class="method post">POST</span></td>
                <td>用户注册</td>
            </tr>
            <tr>
                <td>/api/user/info</td>
                <td><span class="method get">GET</span></td>
                <td>获取用户信息</td>
            </tr>
            <tr>
                <td>/api/user/update</td>
                <td><span class="method put">PUT</span></td>
                <td>更新用户信息</td>
            </tr>
            <tr>
                <td>/api/user/password</td>
                <td><span class="method put">PUT</span></td>
                <td>修改密码</td>
            </tr>
            <tr>
                <td>/api/user/logout</td>
                <td><span class="method post">POST</span></td>
                <td>用户退出登录</td>
            </tr>
        </table>
    </div>
    
    <div class="card">
        <h2>帮助信息</h2>
        <p>如果您在使用API时遇到问题，请检查以下几点：</p>
        <ol>
            <li>确保API服务器正常运行</li>
            <li>确保数据库连接正确</li>
            <li>检查请求方法和参数是否正确</li>
            <li>查看服务器错误日志获取更多信息</li>
        </ol>
        <p>错误日志位置: <?php echo htmlspecialchars(LOG_PATH); ?></p>
    </div>
</body>
</html> 