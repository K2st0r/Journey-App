<?php
/**
 * 头像URL测试与修复工具
 */

// 引入配置文件和工具函数
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// 设置内容类型
header('Content-Type: text/html; charset=utf-8');

// 检查并修复头像URLs
function checkAndFixAvatarUrls() {
    $result = [];
    
    try {
        // 获取数据库连接
        $db = getDbConnection();
        
        // 查询所有用户头像
        $stmt = $db->prepare("SELECT id, username, avatar FROM users WHERE avatar IS NOT NULL");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $result['total_users'] = count($users);
        $result['users_with_avatar'] = 0;
        $result['fixed_avatars'] = 0;
        $result['avatars'] = [];
        
        // 检查每个用户的头像URL
        foreach ($users as $user) {
            if (!empty($user['avatar'])) {
                $result['users_with_avatar']++;
                
                $avatarInfo = [
                    'user_id' => $user['id'],
                    'username' => $user['username'],
                    'original_avatar' => $user['avatar'],
                    'is_full_url' => (strpos($user['avatar'], 'http://') === 0 || strpos($user['avatar'], 'https://') === 0),
                    'exists' => false,
                    'fixed' => false
                ];
                
                // 检查是否是相对URL需要修复
                if (!$avatarInfo['is_full_url'] && strpos($user['avatar'], '/uploads/avatar/') === 0) {
                    // 构造完整URL
                    $host = $_SERVER['HTTP_HOST'] ?? 'api.zwolno.icu';
                    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
                    $fullAvatarUrl = $scheme . '://' . $host . '/api' . $user['avatar'];
                    
                    // 更新头像URL
                    try {
                        $updateStmt = $db->prepare("UPDATE users SET avatar = :avatar WHERE id = :id");
                        $updateStmt->bindValue(':avatar', $fullAvatarUrl);
                        $updateStmt->bindValue(':id', $user['id']);
                        $updateStmt->execute();
                        
                        $avatarInfo['fixed'] = true;
                        $avatarInfo['new_avatar'] = $fullAvatarUrl;
                        $result['fixed_avatars']++;
                    } catch (PDOException $e) {
                        $avatarInfo['error'] = $e->getMessage();
                    }
                }
                
                // 检查文件是否存在
                $avatarPath = '';
                if (strpos($user['avatar'], '/uploads/avatar/') === 0) {
                    // 相对路径
                    $avatarPath = '/www/wwwroot/api.zwolno.icu/api' . $user['avatar'];
                } elseif (strpos($user['avatar'], 'http') === 0) {
                    // URL路径，提取文件名
                    $parts = parse_url($user['avatar']);
                    if (isset($parts['path']) && strpos($parts['path'], '/api/uploads/avatar/') !== false) {
                        $fileName = basename($parts['path']);
                        $avatarPath = '/www/wwwroot/api.zwolno.icu/api/uploads/avatar/' . $fileName;
                    }
                }
                
                if (!empty($avatarPath)) {
                    $avatarInfo['file_path'] = $avatarPath;
                    $avatarInfo['exists'] = file_exists($avatarPath);
                }
                
                $result['avatars'][] = $avatarInfo;
            }
        }
        
    } catch (PDOException $e) {
        $result['error'] = $e->getMessage();
    }
    
    return $result;
}

// 检查上传目录
function checkUploadsDirectory() {
    $uploadsDir = '/www/wwwroot/api.zwolno.icu/api/uploads';
    $avatarDir = $uploadsDir . '/avatar';
    
    $result = [
        'uploads_exists' => is_dir($uploadsDir),
        'uploads_writable' => is_dir($uploadsDir) && is_writable($uploadsDir),
        'avatar_exists' => is_dir($avatarDir),
        'avatar_writable' => is_dir($avatarDir) && is_writable($avatarDir)
    ];
    
    // 列出avatar目录中的文件
    if ($result['avatar_exists']) {
        $files = scandir($avatarDir);
        $result['files'] = array_values(array_filter($files, function($file) {
            return $file != '.' && $file != '..';
        }));
        $result['file_count'] = count($result['files']);
    }
    
    return $result;
}

// 自动修复相对URL为完整URL
$fix = isset($_GET['fix']) && $_GET['fix'] == '1';

// 执行检查
$avatarResults = checkAndFixAvatarUrls();
$dirResults = checkUploadsDirectory();

?>
<!DOCTYPE html>
<html>
<head>
    <title>头像URL测试与修复</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        h1, h2 {
            color: #333;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
        }
        .summary {
            background: #e9f7ef;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .dir-info {
            background: #eaf2f8;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .avatar-list {
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f2f2f2;
        }
        .success {
            color: green;
        }
        .warning {
            color: orange;
        }
        .error {
            color: red;
        }
        .actions {
            margin: 20px 0;
        }
        .avatar-preview {
            max-width: 50px;
            max-height: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>头像URL测试与修复工具</h1>
        
        <div class="actions">
            <?php if (!$fix): ?>
                <a href="?fix=1">修复头像URL</a> | 
            <?php endif; ?>
            <a href="test-env.php">返回环境检测</a> | 
            <a href="test-user-update.php">返回用户信息更新测试</a>
        </div>
        
        <div class="summary">
            <h2>用户头像摘要</h2>
            <p>总用户数: <?php echo $avatarResults['total_users']; ?></p>
            <p>有头像的用户: <?php echo $avatarResults['users_with_avatar']; ?></p>
            <p>修复的头像数: <?php echo $avatarResults['fixed_avatars']; ?></p>
        </div>
        
        <div class="dir-info">
            <h2>上传目录信息</h2>
            <p>主上传目录: <?php echo $dirResults['uploads_exists'] ? '<span class="success">存在</span>' : '<span class="error">不存在</span>'; ?></p>
            <p>头像目录: <?php echo $dirResults['avatar_exists'] ? '<span class="success">存在</span>' : '<span class="error">不存在</span>'; ?></p>
            <p>头像文件数: <?php echo isset($dirResults['file_count']) ? $dirResults['file_count'] : 0; ?></p>
            
            <?php if (isset($dirResults['files']) && count($dirResults['files']) > 0): ?>
                <h3>头像文件列表 (最多显示10个)</h3>
                <ul>
                    <?php foreach(array_slice($dirResults['files'], 0, 10) as $file): ?>
                        <li><?php echo htmlspecialchars($file); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($dirResults['files']) > 10): ?>
                    <p>... 更多文件 (共<?php echo count($dirResults['files']); ?>个)</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div class="avatar-list">
            <h2>用户头像详情</h2>
            <table>
                <tr>
                    <th>用户ID</th>
                    <th>用户名</th>
                    <th>原头像URL</th>
                    <th>是否完整URL</th>
                    <th>文件存在</th>
                    <th>已修复</th>
                    <th>预览</th>
                </tr>
                <?php foreach($avatarResults['avatars'] as $avatar): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($avatar['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($avatar['username']); ?></td>
                        <td style="max-width:200px;word-break:break-all;">
                            <?php echo htmlspecialchars($avatar['original_avatar']); ?>
                            <?php if(isset($avatar['new_avatar'])): ?>
                                <br><span class="success">新: <?php echo htmlspecialchars($avatar['new_avatar']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $avatar['is_full_url'] ? '<span class="success">是</span>' : '<span class="warning">否</span>'; ?></td>
                        <td><?php echo $avatar['exists'] ? '<span class="success">是</span>' : '<span class="error">否</span>'; ?></td>
                        <td><?php echo $avatar['fixed'] ? '<span class="success">已修复</span>' : '未修复'; ?></td>
                        <td>
                            <?php if($avatar['exists']): ?>
                                <img src="<?php echo htmlspecialchars(isset($avatar['new_avatar']) ? $avatar['new_avatar'] : $avatar['original_avatar']); ?>" class="avatar-preview" alt="头像">
                            <?php else: ?>
                                <span class="error">无法显示</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div class="actions">
            <h2>解决方案</h2>
            <ol>
                <?php if (!$dirResults['avatar_exists']): ?>
                    <li>创建头像上传目录: <pre>mkdir -p /www/wwwroot/api.zwolno.icu/api/uploads/avatar</pre></li>
                <?php endif; ?>
                
                <?php if ($dirResults['avatar_exists'] && !$dirResults['avatar_writable']): ?>
                    <li>设置头像目录权限: <pre>chmod -R 755 /www/wwwroot/api.zwolno.icu/api/uploads</pre></li>
                <?php endif; ?>
                
                <?php if ($avatarResults['users_with_avatar'] > 0 && $avatarResults['fixed_avatars'] < $avatarResults['users_with_avatar']): ?>
                    <li>修复所有用户头像URL: <a href="?fix=1">点击这里自动修复</a></li>
                <?php endif; ?>
                
                <li>配置Nginx支持静态文件访问:
<pre>
# 在Nginx配置中添加:
location /api/uploads/ {
    alias /www/wwwroot/api.zwolno.icu/api/uploads/;
    autoindex off;
    add_header Access-Control-Allow-Origin *;
}
</pre>
                </li>
            </ol>
        </div>
    </div>
</body>
</html> 