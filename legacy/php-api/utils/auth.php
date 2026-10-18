<?php
/**
 * 用户认证相关工具函数
 */

/**
 * 加密密码
 * @param string $password 原始密码
 * @return string 加密后的密码
 */
function passwordHash($password) {
    // 记录密码哈希操作（不包含密码内容）
    logMessage('DEBUG', '开始密码哈希操作', [
        'passwordLength' => strlen($password)
    ]);
    
    $startTime = microtime(true);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $duration = microtime(true) - $startTime;
    
    // 记录哈希结果
    logMessage('DEBUG', '密码哈希完成', [
        'hashLength' => strlen($hash),
        'hashPrefix' => substr($hash, 0, 10) . '...',
        'duration' => round($duration * 1000, 2) . 'ms',
        'algorithm' => PASSWORD_DEFAULT
    ]);
    
    return $hash;
}

/**
 * 验证密码
 * @param string $password 原始密码
 * @param string $hash 加密后的密码
 * @return bool 验证是否成功
 */
function passwordVerify($password, $hash) {
    // 记录密码验证操作（不包含密码内容）
    logMessage('DEBUG', '开始密码验证操作', [
        'passwordLength' => strlen($password),
        'hashLength' => strlen($hash),
        'hashPrefix' => substr($hash, 0, 10) . '...'
    ]);
    
    $startTime = microtime(true);
    $result = password_verify($password, $hash);
    $duration = microtime(true) - $startTime;
    
    // 记录验证结果
    logMessage('DEBUG', '密码验证结果', [
        'result' => $result ? 'SUCCESS' : 'FAILED',
        'duration' => round($duration * 1000, 2) . 'ms'
    ]);
    
    return $result;
}

/**
 * 生成JWT token
 * @param array $payload Token包含的数据
 * @return string 生成的token
 */
function generateToken($payload) {
    $header = [
        'alg' => 'HS256',
        'typ' => 'JWT'
    ];
    
    // 设置过期时间
    $payload['exp'] = time() + JWT_EXPIRE;
    $payload['iat'] = time();
    
    // Base64Url编码header和payload
    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
    
    // 生成签名
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, JWT_SECRET, true);
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
    
    // 组合生成JWT
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    
    return $jwt;
}

/**
 * 验证JWT token
 * @param string $token JWT token
 * @return array|false 解码后的payload数据或失败返回false
 */
function verifyToken($token) {
    // 添加调试日志
    logMessage('DEBUG', '开始验证token', [
        'token_length' => strlen($token),
        'token_start' => substr($token, 0, 10) . '...'
    ]);
    
    // 如果token是Bearer格式，去掉Bearer前缀
    if (strpos($token, 'Bearer ') === 0) {
        $token = substr($token, 7);
    }
    
    $tokenParts = explode('.', $token);
    
    // 检查token格式
    if (count($tokenParts) != 3) {
        logMessage('WARNING', 'Token格式错误', [
            'parts_count' => count($tokenParts)
        ]);
        return false;
    }
    
    // 解码header和payload
    $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[0])), true);
    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1])), true);
    
    // 记录解码的payload
    logMessage('DEBUG', '解码的Token Payload', [
        'payload' => $payload,
        'exp' => isset($payload['exp']) ? date('Y-m-d H:i:s', $payload['exp']) : 'NULL',
        'current_time' => date('Y-m-d H:i:s', time())
    ]);

    // 验证签名
    $receivedSignature = $tokenParts[2];
    $dataToSign = $tokenParts[0] . "." . $tokenParts[1];
    $expectedSignature = hash_hmac('sha256', $dataToSign, JWT_SECRET, true);
    $expectedSignatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($expectedSignature));

    // 添加详细的签名调试信息
    logMessage('DEBUG', 'Token签名详细信息', [
        'data_to_sign_length' => strlen($dataToSign),
        'received_sig_length' => strlen($receivedSignature),
        'expected_sig_length' => strlen($expectedSignatureEncoded),
        'received_sig' => substr($receivedSignature, 0, 10) . '...',
        'expected_sig' => substr($expectedSignatureEncoded, 0, 10) . '...',
        'jwt_secret_length' => strlen(JWT_SECRET),
        'jwt_secret_start' => substr(JWT_SECRET, 0, 3) . '***',
    ]);
    
    // 为了避免计时攻击，使用哈希比较函数
    if (function_exists('hash_equals')) {
        $signatureValid = hash_equals($receivedSignature, $expectedSignatureEncoded);
    } else {
        $signatureValid = ($receivedSignature === $expectedSignatureEncoded);
    }
    
    // 签名验证结果
    logMessage('DEBUG', 'Token签名验证', [
        'is_valid' => $signatureValid ? 'YES' : 'NO'
    ]);
    
    // 签名验证失败
    if (!$signatureValid) {
        logMessage('WARNING', 'Token签名验证失败');
        return false;
    }
    
    // 验证是否过期
    $isExpired = false;
    if (isset($payload['exp'])) {
        $isExpired = ($payload['exp'] < time());
        logMessage('DEBUG', 'Token过期验证', [
            'is_expired' => $isExpired ? 'YES' : 'NO',
            'exp_time' => date('Y-m-d H:i:s', $payload['exp']),
            'current_time' => date('Y-m-d H:i:s', time()),
            'diff_seconds' => $payload['exp'] - time()
        ]);
    } else {
        logMessage('WARNING', 'Token中缺少过期时间');
        return false;
    }
    
    if ($isExpired) {
        logMessage('WARNING', 'Token已过期');
        return false;
    }
    
    // 验证必要的payload字段
    if (!isset($payload['user_id'])) {
        logMessage('WARNING', 'Token中缺少user_id字段');
        return false;
    }
    
    logMessage('INFO', 'Token验证成功', [
        'user_id' => $payload['user_id']
    ]);
    
    return $payload;
}

/**
 * 获取请求中的token
 * @return string|null 获取到的token或null
 */
function getRequestToken() {
    $headers = getallheaders();
    $token = null;
    
    // 记录请求头信息
    logMessage('DEBUG', '请求头信息', [
        'headers' => $headers
    ]);
    
    // 从Authorization头获取
    if (isset($headers['Authorization']) || isset($headers['authorization'])) {
        $auth = isset($headers['Authorization']) ? $headers['Authorization'] : $headers['authorization'];
        logMessage('DEBUG', '从Authorization头中提取token', [
            'auth_header' => $auth
        ]);
        
        // 匹配Bearer token格式
        if (preg_match('/Bearer\s+(.+)$/i', $auth, $matches)) {
            $token = $matches[1];
            logMessage('DEBUG', '成功提取Bearer token', [
                'token_start' => substr($token, 0, 10) . '...'
            ]);
        } 
        // 也支持直接的token格式(没有Bearer前缀)
        else if (!empty($auth)) {
            $token = $auth;
            logMessage('DEBUG', '从Authorization头中直接提取token(无Bearer前缀)', [
                'token_start' => substr($token, 0, 10) . '...'
            ]);
        }
    }
    
    // 如果从Authorization头中未获取到token，尝试从GET参数获取
    if (!$token && isset($_GET['token'])) {
        $token = $_GET['token'];
        logMessage('DEBUG', '从GET参数中提取token', [
            'token_start' => substr($token, 0, 10) . '...'
        ]);
    }
    
    // 如果仍未获取到token，尝试从POST参数获取
    if (!$token && isset($_POST['token'])) {
        $token = $_POST['token'];
        logMessage('DEBUG', '从POST参数中提取token', [
            'token_start' => substr($token, 0, 10) . '...'
        ]);
    }
    
    // 如果未获取到token
    if (!$token) {
        logMessage('WARNING', '请求中未找到有效token');
        return null;
    }
    
    // 去除可能的引号和空格
    $token = trim($token, " \t\n\r\0\x0B\"'");
    
    return $token;
}

/**
 * 获取当前登录用户ID
 * @return int|null 用户ID或null（未登录）
 */
function getCurrentUserId() {
    $token = getRequestToken();
    
    // 添加调试日志 - 获取到的token
    logMessage('DEBUG', '认证流程: 获取token', [
        'token_received' => $token ? substr($token, 0, 10) . '...' : 'NULL',
        'headers' => getallheaders(),
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI']
    ]);
    
    if (!$token) {
        logMessage('WARNING', '认证失败: 未提供token');
        return null;
    }
    
    // 添加容错处理 - 检测Bearer前缀
    if (strpos($token, 'Bearer ') === 0) {
        $token = substr($token, 7); // 移除 "Bearer " 前缀
        logMessage('DEBUG', '认证流程: 移除Bearer前缀', ['token' => substr($token, 0, 10) . '...']);
    }
    
    $payload = verifyToken($token);
    
    // 添加调试日志 - token验证结果
    if (!$payload) {
        logMessage('WARNING', '认证失败: token验证失败', [
            'token_part' => substr($token, 0, 10) . '...'
        ]);
        return null;
    }
    
    logMessage('DEBUG', '认证流程: token验证成功', [
        'payload' => $payload,
        'user_id' => $payload['user_id'] ?? 'MISSING'
    ]);
    
    if (!isset($payload['user_id'])) {
        logMessage('WARNING', '认证失败: payload中缺少user_id');
        return null;
    }
    
    // 成功获取用户ID
    logMessage('INFO', '认证成功: 获取到用户ID', ['user_id' => $payload['user_id']]);
    return $payload['user_id'];
}

/**
 * 检查用户是否已登录
 * @return bool 是否已登录
 */
function isAuthenticated() {
    return getCurrentUserId() !== null;
}

/**
 * 检查请求方法
 * @param string $method 期望的请求方法
 * @return bool 是否匹配
 */
function checkRequestMethod($method) {
    return $_SERVER['REQUEST_METHOD'] === strtoupper($method);
}

/**
 * 确保用户已登录
 */
function requireAuthentication() {
    if (!isAuthenticated()) {
        jsonResponse(401, '未授权，请先登录');
    }
}

/**
 * 生成随机用户名
 * @return string 随机用户名
 */
function generateRandomUsername() {
    return 'user_' . substr(md5(uniqid()), 0, 8);
}

/**
 * 生成随机昵称
 * @return string 随机昵称
 */
function generateRandomNickname() {
    $adjectives = ['快乐的', '聪明的', '勇敢的', '可爱的', '温柔的', '热情的', '幸运的', '优雅的'];
    $nouns = ['旅行者', '探险家', '梦想家', '艺术家', '科学家', '音乐家', '思想家', '建筑师'];
    
    $adj = $adjectives[array_rand($adjectives)];
    $noun = $nouns[array_rand($nouns)];
    
    return $adj . $noun;
}

/**
 * 记录日志 - 使用config.php中的函数
 * 避免重复定义函数
 * @param string $level 日志级别
 * @param string $message 日志消息
 * @param mixed|null $data 附加数据
 * @return bool 是否记录成功
 */
if (!function_exists('logMessage')) {
    function logMessage($level, $message, $data = null) {
        $logDir = __DIR__ . '/../logs';
        
        // 如果日志目录不存在，尝试创建
        if (!is_dir($logDir)) {
            if (!mkdir($logDir, 0755, true)) {
                error_log("无法创建日志目录: $logDir");
                return false;
            }
        }
        
        $logFile = $logDir . '/api_' . date('Y-m-d') . '.log';
        $time = date('Y-m-d H:i:s');
        $logData = "[{$time}] [{$level}] {$message}";
        
        if ($data !== null) {
            if (is_array($data) || is_object($data)) {
                $logData .= " - " . json_encode($data, JSON_UNESCAPED_UNICODE);
            } else {
                $logData .= " - " . $data;
            }
        }
        
        $logData .= PHP_EOL;
        
        // 尝试写入日志
        if (file_put_contents($logFile, $logData, FILE_APPEND) === false) {
            error_log("无法写入日志文件: $logFile");
            return false;
        }
        
        return true;
    }
} 