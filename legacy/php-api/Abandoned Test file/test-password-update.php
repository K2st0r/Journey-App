<?php
/**
 * 密码修改API测试脚本
 * 测试/api/user/password接口
 */

// 包含必要的文件
require_once __DIR__ . '/config/config.php';  // 这应该包含了基础配置
require_once __DIR__ . '/config/database.php';  // 直接引入数据库配置文件以确保getDbConnection()函数可用
require_once __DIR__ . '/utils/auth.php';  // 引入认证相关函数

// 设置错误处理
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 自定义错误处理函数
function handleError($errno, $errstr, $errfile, $errline) {
    echo "<div style='color: red; background-color: #ffeeee; padding: 10px; margin: 10px 0; border-left: 4px solid #ff0000;'>";
    echo "<strong>错误:</strong> [$errno] $errstr<br>";
    echo "位置: $errfile:$errline<br>";
    echo "<p>请检查配置文件和数据库连接设置</p>";
    echo "</div>";
    return true;
}

// 注册错误处理函数
set_error_handler('handleError');

// 输出HTML头部
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>密码修改API测试</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2196F3;
            margin-top: 0;
        }
        h2 {
            color: #555;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        pre {
            background: #fff;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #2196F3;
            overflow-x: auto;
        }
        .success {
            color: #4CAF50;
            font-weight: bold;
        }
        .error {
            color: #f44336;
            font-weight: bold;
        }
        form {
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 3px;
            box-sizing: border-box;
        }
        input[type="submit"] {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 3px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #0b7dda;
        }
        .notice {
            background: #fff;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .notice strong {
            font-weight: bold;
        }
        .notice ol {
            padding-left: 20px;
        }
        .notice li {
            margin-bottom: 10px;
        }
        .refresh-btn {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 3px;
            cursor: pointer;
        }
        .refresh-btn:hover {
            background: #0b7dda;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>密码修改API测试</h1>
        
        <div class="notice">
            <strong>使用提示：</strong>
            <ol>
                <li>如果遇到问题，请尝试清除浏览器缓存或使用隐私窗口</li>
                <li>确保输入正确的用户ID和原密码</li>
                <li>新密码必须至少6个字符，且与原密码不同</li>
            </ol>
            <button onclick="location.reload(true)" class="refresh-btn">刷新页面</button>
        </div>
        
        <?php
        // 检查数据库连接
        try {
            $db = getDbConnection();
            echo "<p class='success'>数据库连接成功！</p>";
            
            // 检查用户表结构
            $stmt = $db->query("DESCRIBE users");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (in_array('password', $columns)) {
                echo "<p class='success'>用户表包含密码字段！</p>";
            } else {
                echo "<p class='error'>用户表缺少密码字段！</p>";
            }
            
            // 检查是否有测试用户
            $stmt = $db->query("SELECT COUNT(*) FROM users LIMIT 1");
            $userCount = $stmt->fetchColumn();
            
            if ($userCount > 0) {
                echo "<p class='success'>检测到用户数据！</p>";
                
                // 获取一个测试用户
                $stmt = $db->query("SELECT id, username FROM users LIMIT 1");
                $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
                echo "<p>测试用户: ID = {$testUser['id']}, 用户名 = {$testUser['username']}</p>";
            } else {
                echo "<p class='error'>未检测到用户数据！请先创建测试用户。</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>数据库连接失败: " . $e->getMessage() . "</p>";
        }
        ?>
        
        <h2>测试修改密码</h2>
        
        <form method="post" action="">
            <div>
                <label for="userId">用户ID:</label>
                <input type="text" name="userId" id="userId" value="<?php echo isset($testUser['id']) ? $testUser['id'] : ''; ?>" required>
            </div>
            <div>
                <label for="oldPassword">原密码:</label>
                <input type="password" name="oldPassword" id="oldPassword" placeholder="输入当前密码" required>
            </div>
            <div>
                <label for="newPassword">新密码:</label>
                <input type="password" name="newPassword" id="newPassword" placeholder="输入新密码（至少6位）" required>
            </div>
            <div>
                <label for="confirmPassword">确认新密码:</label>
                <input type="password" name="confirmPassword" id="confirmPassword" placeholder="再次输入新密码" required>
            </div>
            
            <input type="submit" name="submit" value="测试修改密码">
        </form>
        
        <?php
        // 处理表单提交
        if (isset($_POST['submit'])) {
            $userId = $_POST['userId'];
            $oldPassword = $_POST['oldPassword'];
            $newPassword = $_POST['newPassword'];
            $confirmPassword = $_POST['confirmPassword'];
            
            // 验证表单
            $errors = [];
            if (empty($userId)) {
                $errors[] = "用户ID不能为空";
            }
            if (empty($oldPassword)) {
                $errors[] = "原密码不能为空";
            }
            if (empty($newPassword)) {
                $errors[] = "新密码不能为空";
            } elseif (strlen($newPassword) < 6) {
                $errors[] = "新密码长度不能少于6位";
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = "两次输入的密码不匹配";
            }
            
            if (empty($errors)) {
                // 准备测试数据
                $testData = [
                    'oldPassword' => $oldPassword,
                    'newPassword' => $newPassword
                ];
                
                echo "<h3>请求数据:</h3>";
                echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
                
                // 准备发送请求
                $apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/api/user/password';
                
                // 检查并生成测试用的token
                try {
                    // 获取用户数据
                    $stmt = $db->prepare("SELECT * FROM users WHERE id = :userId");
                    $stmt->bindParam(':userId', $userId);
                    $stmt->execute();
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$user) {
                        echo "<p class='error'>用户不存在！</p>";
                        exit;
                    }
                    
                    // 生成测试token
                    $tokenPayload = [
                        'user_id' => $user['id'],
                        'username' => $user['username'],
                        'role' => $user['role'] ?? 0
                    ];
                    
                    $token = generateToken($tokenPayload);
                    echo "<h3>测试Token:</h3>";
                    echo "<pre>" . substr($token, 0, 20) . "...</pre>";
                    
                    // 发送模拟请求
                    $ch = curl_init($apiUrl);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $token
                    ]);
                    
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    
                    echo "<h3>API 响应 (HTTP 状态码: $httpCode):</h3>";
                    
                    if ($response === false) {
                        echo "<p class='error'>请求失败：" . curl_error($ch) . "</p>";
                    } else {
                        // 检查响应是否为空
                        if (empty($response)) {
                            echo "<p class='error'><strong>❌ 错误:</strong> API返回了空响应，但状态码为 $httpCode</p>";
                            echo "<pre>null</pre>";
                        } else {
                            // 尝试解析JSON响应
                            $responseData = json_decode($response, true);
                            
                            // 检查JSON解析是否成功
                            if ($responseData === null && json_last_error() !== JSON_ERROR_NONE) {
                                echo "<p class='error'><strong>❌ 错误:</strong> 无效的JSON响应</p>";
                                echo "<pre>" . htmlspecialchars($response) . "</pre>";
                            } else {
                                // 格式化显示
                                echo "<pre>" . json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
                                
                                // 显示友好的消息
                                if ($httpCode === 200) {
                                    $successMessage = isset($responseData['message']) ? $responseData['message'] : '操作成功（无详细消息）';
                                    echo "<p class='success'><strong>✅ 成功:</strong> " . $successMessage . "</p>";
                                    
                                    // 验证密码是否真的已更新
                                    $stmt = $db->prepare("SELECT password FROM users WHERE id = :userId");
                                    $stmt->bindParam(':userId', $userId);
                                    $stmt->execute();
                                    $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    if ($updatedUser && passwordVerify($newPassword, $updatedUser['password'])) {
                                        echo "<p class='success'>✅ 数据库验证：密码已成功更新！</p>";
                                    } else {
                                        echo "<p class='error'>❌ 数据库验证：密码未成功更新！</p>";
                                        echo "<p class='error'><strong>提示:</strong> API返回成功，但数据库中密码未更新，可能存在后端逻辑问题。</p>";
                                    }
                                } else {
                                    // 显示错误消息
                                    $errorMessage = isset($responseData['message']) ? $responseData['message'] : '操作失败（无详细消息）';
                                    echo "<p class='error'><strong>❌ 错误:</strong> " . $errorMessage . "</p>";
                                    
                                    // 为特定错误提供提示
                                    if ($httpCode === 400 && isset($responseData['message']) && $responseData['message'] === '新密码不能与旧密码相同') {
                                        echo "<p class='error'><strong>提示:</strong> 请输入一个与当前密码不同的新密码。</p>";
                                    } else if ($httpCode === 403) {
                                        echo "<p class='error'><strong>提示:</strong> 请确保输入的原密码正确。</p>";
                                    }
                                }
                            }
                        }
                    }
                    
                } catch (Exception $e) {
                    echo "<p class='error'>测试过程中出错: " . $e->getMessage() . "</p>";
                }
            } else {
                echo "<h3>表单验证错误:</h3>";
                echo "<ul>";
                foreach ($errors as $error) {
                    echo "<li class='error'>$error</li>";
                }
                echo "</ul>";
            }
        }
        ?>
    </div>
</body>
</html> 