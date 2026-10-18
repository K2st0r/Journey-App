<?php
/**
 * JWT令牌测试工具
 * 此工具用于测试和诊断JWT令牌验证问题
 */

// 引入必要文件
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utils/auth.php';
require_once __DIR__ . '/utils/response.php';

// 设置内容类型为HTML
header('Content-Type: text/html; charset=utf-8');

// 定义JWT_SECRET用于演示（仅用于测试）
if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', 'REPLACE_WITH_LOCAL_SECRET');
}

/**
 * 生成测试令牌
 * @param array $payload 令牌数据
 * @param string $secret 密钥
 * @return string 生成的令牌
 */
function generateTestToken($payload, $secret) {
    $header = [
        'alg' => 'HS256',
        'typ' => 'JWT'
    ];
    
    // 设置过期时间
    if (!isset($payload['exp'])) {
        $payload['exp'] = time() + 3600; // 1小时后过期
    }
    $payload['iat'] = time(); // 发行时间
    
    // Base64Url编码header和payload
    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
    
    // 生成签名
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $secret, true);
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
    
    // 组合生成JWT
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    
    return $jwt;
}

/**
 * 解析令牌
 * @param string $token JWT令牌
 * @return array 解析结果
 */
function parseToken($token) {
    $parts = explode('.', $token);
    
    if (count($parts) !== 3) {
        return [
            'valid' => false,
            'error' => '令牌格式不正确'
        ];
    }
    
    try {
        $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0])), true);
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
        $signature = $parts[2];
        
        return [
            'valid' => true,
            'header' => $header,
            'payload' => $payload,
            'signature' => $signature
        ];
    } catch (Exception $e) {
        return [
            'valid' => false,
            'error' => '解析令牌时出错: ' . $e->getMessage()
        ];
    }
}

// 处理表单提交
$result = null;
$tokenToVerify = null;
$customSecret = JWT_SECRET;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'generate') {
        // 生成新令牌
        $userId = isset($_POST['user_id']) ? $_POST['user_id'] : '1';
        $username = isset($_POST['username']) ? $_POST['username'] : 'testuser';
        $role = isset($_POST['role']) ? intval($_POST['role']) : 0;
        $expireHours = isset($_POST['expire']) ? intval($_POST['expire']) : 24;
        
        $payload = [
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'exp' => time() + ($expireHours * 3600)
        ];
        
        $secretToUse = isset($_POST['custom_secret']) ? $_POST['custom_secret'] : JWT_SECRET;
        $token = generateTestToken($payload, $secretToUse);
        
        $result = [
            'action' => 'generate',
            'token' => $token,
            'payload' => $payload
        ];
    } else if (isset($_POST['action']) && $_POST['action'] === 'verify') {
        // 验证令牌
        $tokenToVerify = isset($_POST['token']) ? $_POST['token'] : '';
        
        if (empty($tokenToVerify)) {
            $result = [
                'action' => 'verify',
                'success' => false,
                'message' => '请提供令牌'
            ];
        } else {
            // 记录原始JWT_SECRET
            $originalSecret = JWT_SECRET;
            
            // 如果提供了自定义密钥
            if (isset($_POST['custom_secret']) && !empty($_POST['custom_secret'])) {
                $customSecret = $_POST['custom_secret'];
                // 此处不是真正的覆盖常量，仅用于演示
                // 在实际场景中应修改配置文件
            }
            
            // 临时提高错误报告级别
            $oldErrorLevel = error_reporting();
            error_reporting(E_ALL);
            
            // 解析令牌并验证
            $parseResult = parseToken($tokenToVerify);
            
            if ($parseResult['valid']) {
                // 生成正确的签名
                $header = $parseResult['header'];
                $payload = $parseResult['payload'];
                
                $parts = explode('.', $tokenToVerify);
                $dataToSign = $parts[0] . '.' . $parts[1];
                
                // 使用当前系统的密钥验证
                $systemSignature = hash_hmac('sha256', $dataToSign, JWT_SECRET, true);
                $systemSignatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($systemSignature));
                
                // 使用自定义密钥验证
                $customSignature = hash_hmac('sha256', $dataToSign, $customSecret, true);
                $customSignatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($customSignature));
                
                // 验证过期时间
                $isExpired = false;
                $expireInfo = '';
                if (isset($payload['exp'])) {
                    $isExpired = time() > $payload['exp'];
                    $expireInfo = '过期时间: ' . date('Y-m-d H:i:s', $payload['exp']) . 
                                 ($isExpired ? ' (已过期)' : ' (有效)');
                } else {
                    $expireInfo = '令牌没有过期时间';
                }
                
                $result = [
                    'action' => 'verify',
                    'success' => true,
                    'header' => $header,
                    'payload' => $payload,
                    'expireInfo' => $expireInfo,
                    'receivedSignature' => $parseResult['signature'],
                    'systemSignature' => $systemSignatureEncoded,
                    'customSignature' => $customSignatureEncoded,
                    'systemMatch' => ($parseResult['signature'] === $systemSignatureEncoded),
                    'customMatch' => ($parseResult['signature'] === $customSignatureEncoded),
                    'jwtSecretInfo' => '当前系统密钥长度: ' . strlen(JWT_SECRET) . '，前3个字符: ' . substr(JWT_SECRET, 0, 3) . '...',
                    'customSecretInfo' => '自定义密钥长度: ' . strlen($customSecret) . '，前3个字符: ' . substr($customSecret, 0, 3) . '...'
                ];
            } else {
                $result = [
                    'action' => 'verify',
                    'success' => false,
                    'message' => $parseResult['error']
                ];
            }
            
            // 恢复错误报告级别
            error_reporting($oldErrorLevel);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JWT令牌测试工具</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        h1 {
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .card {
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 20px;
        }
        .tabs {
            display: flex;
            margin-bottom: 20px;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: 1px solid #ddd;
            background: #f9f9f9;
            margin-right: 5px;
        }
        .tab.active {
            background: #2c3e50;
            color: white;
            border-color: #2c3e50;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        form {
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="number"], textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        textarea {
            height: 120px;
        }
        button {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        button:hover {
            background: #34495e;
        }
        .result {
            background: #f8f9fa;
            border-left: 4px solid #2c3e50;
            padding: 15px;
            margin-top: 20px;
        }
        .success {
            color: #28a745;
        }
        .error {
            color: #dc3545;
        }
        .token-display {
            word-break: break-all;
            background: #f1f1f1;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>JWT令牌测试工具</h1>
        
        <div class="tabs">
            <div class="tab <?php echo (!isset($result) || $result['action'] === 'generate') ? 'active' : ''; ?>" onclick="switchTab('generate')">生成令牌</div>
            <div class="tab <?php echo (isset($result) && $result['action'] === 'verify') ? 'active' : ''; ?>" onclick="switchTab('verify')">验证令牌</div>
        </div>
        
        <div class="card">
            <!-- 生成令牌表单 -->
            <div id="generate-tab" class="tab-content <?php echo (!isset($result) || $result['action'] === 'generate') ? 'active' : ''; ?>">
                <h2>生成新令牌</h2>
                <form method="post" action="">
                    <input type="hidden" name="action" value="generate">
                    
                    <div class="form-group">
                        <label for="user_id">用户ID:</label>
                        <input type="text" id="user_id" name="user_id" value="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="username">用户名:</label>
                        <input type="text" id="username" name="username" value="testuser">
                    </div>
                    
                    <div class="form-group">
                        <label for="role">角色 (0 = 普通用户, 1 = 管理员):</label>
                        <input type="number" id="role" name="role" value="0" min="0" max="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="expire">有效期 (小时):</label>
                        <input type="number" id="expire" name="expire" value="24" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="custom_secret_gen">自定义密钥 (留空则使用系统密钥):</label>
                        <input type="text" id="custom_secret_gen" name="custom_secret" value="<?php echo htmlspecialchars(JWT_SECRET); ?>">
                    </div>
                    
                    <button type="submit">生成令牌</button>
                </form>
                
                <?php if (isset($result) && $result['action'] === 'generate'): ?>
                <div class="result">
                    <h3>生成的令牌:</h3>
                    <div class="token-display"><?php echo htmlspecialchars($result['token']); ?></div>
                    
                    <h3>令牌负载:</h3>
                    <pre><?php echo htmlspecialchars(json_encode($result['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
                    
                    <button onclick="copyToClipboard('<?php echo htmlspecialchars($result['token']); ?>')">复制令牌</button>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- 验证令牌表单 -->
            <div id="verify-tab" class="tab-content <?php echo (isset($result) && $result['action'] === 'verify') ? 'active' : ''; ?>">
                <h2>验证令牌</h2>
                <form method="post" action="">
                    <input type="hidden" name="action" value="verify">
                    
                    <div class="form-group">
                        <label for="token">JWT令牌:</label>
                        <textarea id="token" name="token"><?php echo htmlspecialchars($tokenToVerify ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="custom_secret_verify">自定义密钥 (留空则使用系统密钥):</label>
                        <input type="text" id="custom_secret_verify" name="custom_secret" value="<?php echo htmlspecialchars($customSecret); ?>">
                    </div>
                    
                    <button type="submit">验证令牌</button>
                </form>
                
                <?php if (isset($result) && $result['action'] === 'verify'): ?>
                <div class="result">
                    <?php if ($result['success']): ?>
                    <h3>令牌验证结果: <span class="success">有效</span></h3>
                    
                    <h4>令牌内容:</h4>
                    <table>
                        <tr>
                            <th>Header</th>
                            <td><pre><?php echo htmlspecialchars(json_encode($result['header'], JSON_PRETTY_PRINT)); ?></pre></td>
                        </tr>
                        <tr>
                            <th>Payload</th>
                            <td><pre><?php echo htmlspecialchars(json_encode($result['payload'], JSON_PRETTY_PRINT)); ?></pre></td>
                        </tr>
                        <tr>
                            <th>过期信息</th>
                            <td><?php echo $result['expireInfo']; ?></td>
                        </tr>
                    </table>
                    
                    <h4>签名验证:</h4>
                    <table>
                        <tr>
                            <th>接收到的签名</th>
                            <td><?php echo htmlspecialchars($result['receivedSignature']); ?></td>
                        </tr>
                        <tr>
                            <th>系统密钥生成的签名</th>
                            <td><?php echo htmlspecialchars($result['systemSignature']); ?></td>
                        </tr>
                        <tr>
                            <th>使用系统密钥验证结果</th>
                            <td class="<?php echo $result['systemMatch'] ? 'success' : 'error'; ?>">
                                <?php echo $result['systemMatch'] ? '匹配成功' : '匹配失败'; ?>
                            </td>
                        </tr>
                        <?php if ($customSecret !== JWT_SECRET): ?>
                        <tr>
                            <th>自定义密钥生成的签名</th>
                            <td><?php echo htmlspecialchars($result['customSignature']); ?></td>
                        </tr>
                        <tr>
                            <th>使用自定义密钥验证结果</th>
                            <td class="<?php echo $result['customMatch'] ? 'success' : 'error'; ?>">
                                <?php echo $result['customMatch'] ? '匹配成功' : '匹配失败'; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <h4>密钥信息:</h4>
                    <p><?php echo $result['jwtSecretInfo']; ?></p>
                    <?php if ($customSecret !== JWT_SECRET): ?>
                    <p><?php echo $result['customSecretInfo']; ?></p>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <h3>令牌验证结果: <span class="error">无效</span></h3>
                    <p><?php echo htmlspecialchars($result['message']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <h2>JWT密钥问题诊断</h2>
            <p>如果您遇到JWT签名验证问题，可能有以下几种原因：</p>
            <ol>
                <li>后端系统使用的JWT_SECRET密钥与令牌生成时使用的不一致</li>
                <li>令牌格式不正确或已被篡改</li>
                <li>Base64URL编码/解码处理不正确</li>
                <li>使用的哈希算法不匹配（应为SHA-256）</li>
            </ol>
            
            <h3>解决方案</h3>
            <ol>
                <li>确认所有服务器使用相同的JWT_SECRET密钥</li>
                <li>检查config.php文件中的JWT_SECRET常量</li>
                <li>如果您更改过JWT_SECRET，请重新生成所有用户的令牌</li>
                <li>使用此工具验证您的令牌，以确定问题所在</li>
            </ol>
        </div>
    </div>
    
    <script>
        function switchTab(tabId) {
            // 隐藏所有tab内容
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // 移除所有tab按钮的active类
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // 显示选中的tab内容
            document.getElementById(tabId + '-tab').classList.add('active');
            
            // 给选中的tab按钮添加active类
            document.querySelectorAll('.tab').forEach(tab => {
                if (tab.textContent.includes(tabId === 'generate' ? '生成' : '验证')) {
                    tab.classList.add('active');
                }
            });
        }
        
        function copyToClipboard(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            alert('已复制到剪贴板');
        }
    </script>
</body>
</html> 