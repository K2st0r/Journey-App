<?php
/**
 * 注册API测试脚本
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

// 模拟注册请求
$testUser = [
    'username' => 'testuser' . rand(1000, 9999),
    'password' => 'password123',
    'nickname' => '测试用户',
    'email' => 'test@example.com'
];

$registerResult = [];
$registerSuccess = false;

if ($dbConnected) {
    try {
        // 检查用户是否已存在
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$testUser['username']]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $registerResult = [
                'success' => false,
                'message' => '用户名已存在'
            ];
        } else {
            // 插入新用户
            $sql = "INSERT INTO users (username, password, nickname, email, status, role, create_time) 
                    VALUES (?, ?, ?, ?, 1, 0, NOW())";
            $stmt = $db->prepare($sql);
            $result = $stmt->execute([
                $testUser['username'],
                password_hash($testUser['password'], PASSWORD_DEFAULT),
                $testUser['nickname'],
                $testUser['email']
            ]);
            
            if ($result) {
                $registerSuccess = true;
                $registerResult = [
                    'success' => true,
                    'message' => '注册成功',
                    'data' => [
                        'id' => $db->lastInsertId(),
                        'username' => $testUser['username']
                    ]
                ];
            } else {
                $registerResult = [
                    'success' => false,
                    'message' => '注册失败'
                ];
            }
        }
    } catch (Exception $e) {
        $registerResult = [
            'success' => false,
            'message' => '注册错误: ' . $e->getMessage()
        ];
    }
} else {
    $registerResult = [
        'success' => false,
        'message' => '数据库连接错误: ' . $errorMessage
    ];
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>注册API测试</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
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
        pre {
            background: #f8f8f8;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
        code {
            font-family: monospace;
        }
        .endpoint {
            margin-top: 20px;
        }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <h1>注册API测试</h1>
    
    <div class="card">
        <h2>数据库连接</h2>
        <?php if ($dbConnected): ?>
            <p class="success">数据库连接成功</p>
        <?php else: ?>
            <p class="error">数据库连接失败: <?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h2>注册测试</h2>
        <h3>测试用户数据:</h3>
        <pre><code><?php echo json_encode($testUser, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></code></pre>
        
        <h3>注册结果:</h3>
        <?php if ($registerSuccess): ?>
            <p class="success">注册成功！</p>
        <?php else: ?>
            <p class="error">注册失败: <?php echo htmlspecialchars($registerResult['message']); ?></p>
        <?php endif; ?>
        
        <pre><code><?php echo json_encode($registerResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></code></pre>
    </div>
    
    <div class="card">
        <h2>前端调用示例</h2>
        <pre><code>// 前端代码
fetch('https://api.zwolno.icu/api/user/register', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        username: 'testuser',
        password: 'password123',
        nickname: '测试用户',
        email: 'test@example.com'
    })
})
.then(response => response.json())
.then(data => console.log(data))
.catch(error => console.error('Error:', error));</code></pre>
    </div>
    
    <div class="card">
        <h2>API路径信息</h2>
        <p>测试以下URL路径：</p>
        <div class="endpoint">
            <p><strong>1. 标准路径:</strong> <code>https://api.zwolno.icu/api/user/register</code></p>
            <a href="/api/user/register" class="btn" target="_blank">测试此路径</a>
        </div>
        <div class="endpoint">
            <p><strong>2. 无前缀路径:</strong> <code>https://api.zwolno.icu/user/register</code></p>
            <a href="/user/register" class="btn" target="_blank">测试此路径</a>
        </div>
    </div>
</body>
</html> 