<?php
/**
 * API响应处理工具
 * 提供统一的API响应格式处理函数
 */

/**
 * 发送标准格式的API响应
 * @param int $code HTTP状态码
 * @param mixed $data 响应数据
 * @param array $headers 额外的响应头
 */
function sendResponse($code, $data = null, $headers = []) {
    // 清除所有之前的输出缓冲
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // 设置HTTP状态码
    http_response_code($code);
    
    // 设置响应头
    header('Content-Type: application/json; charset=utf-8');
    
    // 设置额外的响应头
    foreach ($headers as $name => $value) {
        header("$name: $value");
    }
    
    // 输出JSON格式的响应数据
    if ($data !== null) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    // 结束脚本执行
    exit;
}

/**
 * 发送成功响应（HTTP 200）
 * @param string $message 成功消息
 * @param mixed $data 响应数据
 */
function sendSuccess($message, $data = null) {
    $response = [
        'code' => 200,
        'message' => $message,
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    sendResponse(200, $response);
}

/**
 * 发送错误响应
 * @param int $code HTTP状态码
 * @param string $message 错误消息
 * @param array $errors 详细错误信息
 */
function sendError($code, $message, $errors = []) {
    $response = [
        'code' => $code,
        'message' => $message,
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    sendResponse($code, $response);
}

/**
 * 发送未授权错误响应（HTTP 401）
 * @param string $message 错误消息
 */
function sendUnauthorized($message = '未授权，请先登录') {
    sendError(401, $message);
}

/**
 * 发送禁止访问错误响应（HTTP 403）
 * @param string $message 错误消息
 */
function sendForbidden($message = '没有权限执行此操作') {
    sendError(403, $message);
}

/**
 * 发送资源不存在错误响应（HTTP 404）
 * @param string $message 错误消息
 */
function sendNotFound($message = '请求的资源不存在') {
    sendError(404, $message);
}

/**
 * 发送请求参数错误响应（HTTP 400）
 * @param string $message 错误消息
 * @param array $errors 详细错误信息
 */
function sendBadRequest($message = '请求参数错误', $errors = []) {
    sendError(400, $message, $errors);
}

/**
 * 发送服务器内部错误响应（HTTP 500）
 * @param string $message 错误消息
 * @param \Exception|null $exception 异常对象
 */
function sendServerError($message = '服务器内部错误', $exception = null) {
    global $config;
    
    $response = [
        'code' => 500,
        'message' => $message,
    ];
    
    // 如果开启了调试模式并且提供了异常对象，则添加异常信息
    if (defined('APP_DEBUG') && APP_DEBUG && $exception instanceof \Exception) {
        $response['debug'] = [
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => explode("\n", $exception->getTraceAsString()),
        ];
    }
    
    sendResponse(500, $response);
}

/**
 * 发送方法不允许错误响应（HTTP 405）
 * @param string $message 错误消息
 * @param array $allowedMethods 允许的请求方法
 */
function sendMethodNotAllowed($message = '方法不允许', $allowedMethods = ['GET', 'POST']) {
    header('Allow: ' . implode(', ', $allowedMethods));
    sendError(405, $message);
} 