<?php
/**
 * API全局配置文件
 * 包含应用基本配置、路径、安全设置等
 */

// 基本信息
define('APP_NAME', '智"绘"日照API服务');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', true);  // 是否开启调试模式

// 路径配置
define('BASE_URL', 'https://api.zwolno.icu');  // API基础URL
define('ROOT_PATH', dirname(__DIR__));  // 项目根目录
define('UPLOAD_PATH', ROOT_PATH . '/uploads');  // 上传文件存储目录
define('LOG_PATH', ROOT_PATH . '/logs');  // 日志存储目录

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 错误处理配置
if (APP_DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// 安全配置
define('JWT_SECRET', 'REPLACE_WITH_LOCAL_SECRET');  // JWT密钥，用于用户认证
define('JWT_EXPIRE', 30 * 24 * 60 * 60);  // Token过期时间（30天）
define('JWT_REFRESH_EXPIRE', 60 * 24 * 60 * 60);  // 刷新Token过期时间（60天）
define('ENCRYPT_KEY', 'REPLACE_WITH_LOCAL_SECRET');  // 加密密钥

// 上传文件配置
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);  // 最大上传文件大小（10MB）
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx']);  // 允许的文件类型

// 跨域设置
define('ALLOW_ORIGIN', '*');  // 允许所有来源访问，生产环境建议设置为特定域名
define('ALLOW_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('ALLOW_HEADERS', 'Origin, X-Requested-With, Content-Type, Accept, Authorization');

// 缓存配置
define('ENABLE_CACHE', false);  // 是否启用缓存
define('CACHE_EXPIRE', 300);  // 缓存过期时间（秒）

// 支付配置
define('MOCK_PAYMENT', true);  // 是否使用模拟支付（测试环境使用）

// 短信配置
define('SMS_ENABLE', false);  // 是否启用短信
define('SMS_PROVIDER', 'aliyun');  // 短信提供商
define('SMS_APPID', '');  // 短信AppID
define('SMS_APPKEY', '');  // 短信AppKey
define('SMS_TEMPLATE_CODE', '');  // 短信模板代码

/**
 * 应用初始化函数
 * 创建必要的目录和文件
 */
function initializeApp() {
    // 创建上传目录
    if (!file_exists(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
        
        // 创建子目录
        $subDirs = ['images', 'avatar', 'products', 'buildings', 'temp'];
        foreach ($subDirs as $dir) {
            if (!file_exists(UPLOAD_PATH . '/' . $dir)) {
                mkdir(UPLOAD_PATH . '/' . $dir, 0755, true);
            }
        }
    }
    
    // 创建日志目录
    if (!file_exists(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    // 设置跨域头
    header('Access-Control-Allow-Origin: ' . ALLOW_ORIGIN);
    header('Access-Control-Allow-Methods: ' . ALLOW_METHODS);
    header('Access-Control-Allow-Headers: ' . ALLOW_HEADERS);
    
    // 如果是预检请求，直接结束
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        exit(0);
    }
    
    // 设置内容类型为JSON
    header('Content-Type: application/json; charset=utf-8');
}

/**
 * 记录日志
 * @param string $level 日志级别
 * @param string $message 日志消息
 * @param array $context 上下文数据
 */
function logMessage($level, $message, $context = []) {
    if (!file_exists(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    $logFile = LOG_PATH . '/app-' . date('Y-m-d') . '.log';
    $time = date('Y-m-d H:i:s');
    
    // 格式化上下文数据
    $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    
    // 格式化日志消息
    $logLine = "[$time] [$level] $message $contextStr\n";
    
    // 写入日志文件
    file_put_contents($logFile, $logLine, FILE_APPEND);
}

/**
 * 返回JSON响应
 * @param int $code 状态码
 * @param string $message 消息
 * @param array $data 数据
 */
function jsonResponse($code, $message, $data = null) {
    // 记录响应日志
    logMessage('DEBUG', '发送JSON响应', [
        'code' => $code,
        'message' => $message,
        'hasData' => $data !== null ? 'YES' : 'NO'
    ]);
    
    // 清除之前的输出缓冲
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // 设置HTTP状态码
    http_response_code($code);
    
    // 设置内容类型
    header('Content-Type: application/json; charset=utf-8');
    
    // 构建响应数据
    $response = [
        'code' => $code,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    // 编码为JSON
    $json = json_encode($response, JSON_UNESCAPED_UNICODE);
    
    // 检查JSON编码是否成功
    if ($json === false) {
        // JSON编码失败，记录错误并发送简单响应
        logMessage('ERROR', 'JSON编码失败', [
            'error' => json_last_error_msg(),
            'code' => json_last_error()
        ]);
        
        echo '{"code":500,"message":"服务器内部错误:JSON编码失败"}';
    } else {
        // 输出JSON响应
        echo $json;
    }
    
    // 立即结束脚本执行
    exit;
}

/**
 * 生成唯一ID
 * @param string $prefix 前缀
 * @return string 唯一ID
 */
function generateUniqueId($prefix = '') {
    return $prefix . date('YmdHis') . mt_rand(1000, 9999);
}

// 应用初始化
initializeApp(); 