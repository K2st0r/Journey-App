<?php
/**
 * 帖子图片上传处理
 * 用于论坛帖子图片上传
 */

// 引入配置和工具
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

// 开启错误显示，方便调试
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 记录上传请求
logMessage('DEBUG', '接收到帖子图片上传请求', [
    'files' => $_FILES,
    'post' => $_POST
]);

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, '不支持的请求方法');
}

// 检查是否有文件上传
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = isset($_FILES['file']) ? getUploadErrorMessage($_FILES['file']['error']) : '未找到上传文件';
    logMessage('ERROR', '图片上传失败', ['error' => $errorMsg]);
    jsonResponse(400, '文件上传失败：' . $errorMsg);
}

// 获取文件信息
$file = $_FILES['file'];
$fileName = $file['name'];
$fileSize = $file['size'];
$fileTmpPath = $file['tmp_name'];
$fileType = $file['type'];

logMessage('INFO', '处理上传图片', [
    'name' => $fileName,
    'size' => $fileSize,
    'type' => $fileType
]);

// 检查文件类型
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($fileType, $allowedTypes)) {
    logMessage('ERROR', '不支持的文件类型', ['type' => $fileType]);
    jsonResponse(400, '不支持的文件类型，仅支持JPG、PNG、GIF和WEBP图片');
}

// 检查文件大小（限制为5MB）
$maxFileSize = 5 * 1024 * 1024; // 5MB
if ($fileSize > $maxFileSize) {
    logMessage('ERROR', '文件大小超过限制', ['size' => $fileSize]);
    jsonResponse(400, '文件大小超过限制，最大支持5MB');
}

// 生成唯一文件名
$extension = pathinfo($fileName, PATHINFO_EXTENSION);
$newFileName = 'post_' . date('YmdHis') . '_' . uniqid() . '.' . $extension;

// 确保上传目录存在
$uploadDir = __DIR__ . '/../uploads/posts/' . date('Ym') . '/';
if (!file_exists($uploadDir)) {
    try {
        if (!mkdir($uploadDir, 0777, true)) {
            logMessage('ERROR', '创建上传目录失败', ['dir' => $uploadDir]);
            jsonResponse(500, '创建上传目录失败');
        }
        chmod($uploadDir, 0777); // 确保目录有足够的权限
        logMessage('INFO', '创建上传目录成功', ['dir' => $uploadDir]);
    } catch (Exception $e) {
        logMessage('ERROR', '创建目录异常', [
            'dir' => $uploadDir,
            'error' => $e->getMessage()
        ]);
        jsonResponse(500, '创建上传目录异常：' . $e->getMessage());
    }
}

// 保存文件
$uploadPath = $uploadDir . $newFileName;
logMessage('DEBUG', '准备保存文件', [
    'tmp_path' => $fileTmpPath,
    'dst_path' => $uploadPath
]);

if (!move_uploaded_file($fileTmpPath, $uploadPath)) {
    $lastError = error_get_last();
    logMessage('ERROR', '保存文件失败', [
        'error' => $lastError ? $lastError['message'] : '未知错误',
        'tmp_path' => $fileTmpPath,
        'dst_path' => $uploadPath
    ]);
    jsonResponse(500, '保存文件失败');
}

// 确保文件可读
chmod($uploadPath, 0644);

// 生成访问URL - 使用完整URL确保可以访问
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
// 直接使用绝对路径构建URL
$fileUrl = $protocol . $host . "/api/uploads/posts/" . date('Ym') . "/" . $newFileName;

logMessage('INFO', '文件上传成功', [
    'url' => $fileUrl,
    'path' => $uploadPath,
    'host' => $host,
    'protocol' => $protocol
]);

// 返回成功响应
jsonResponse(200, '上传成功', [
    'url' => $fileUrl,
    'name' => $newFileName,
    'size' => $fileSize,
    'type' => $fileType
]);

/**
 * 获取上传错误信息
 * @param int $errorCode 错误码
 * @return string 错误信息
 */
function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return '上传的文件超过了php.ini中upload_max_filesize指令限制的值';
        case UPLOAD_ERR_FORM_SIZE:
            return '上传的文件超过了HTML表单中MAX_FILE_SIZE指令指定的值';
        case UPLOAD_ERR_PARTIAL:
            return '文件只有部分被上传';
        case UPLOAD_ERR_NO_FILE:
            return '没有文件被上传';
        case UPLOAD_ERR_NO_TMP_DIR:
            return '找不到临时文件夹';
        case UPLOAD_ERR_CANT_WRITE:
            return '文件写入失败';
        case UPLOAD_ERR_EXTENSION:
            return '文件上传因扩展而停止';
        default:
            return '未知上传错误';
    }
}

/**
 * 获取基础URL
 * @return string 基础URL
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . $host;
} 