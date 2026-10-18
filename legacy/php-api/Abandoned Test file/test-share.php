<?php
/**
 * 测试分享页面是否可以正常访问
 */

// 设置响应头
header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>分享页面测试</title>
</head>
<body>
    <h1>分享页面测试成功！</h1>
    <p>当前时间：' . date('Y-m-d H:i:s') . '</p>
    <p>GET参数：' . json_encode($_GET) . '</p>
    <p>如果你看到这个页面，说明PHP文件可以正常访问。</p>
    
    <h2>测试链接</h2>
    <p><a href="share.php?id=1">测试share.php?id=1</a></p>
    <p><a href="test-share.php?id=2">测试test-share.php?id=2</a></p>
</body>
</html>';
?> 