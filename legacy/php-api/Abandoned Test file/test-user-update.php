<?php
/**
 * 用户信息更新测试
 */

// 引入配置文件和工具函数
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/auth.php';

// 设置内容类型
header('Content-Type: text/html; charset=utf-8');

// 检查更新接口
function testUpdateAPI() {
    $results = [];
    
    // 测试/api/user/update接口
    $results['user_update'] = [
        'url' => '/api/user/update',
        'method' => 'PUT',
        'status' => '未测试',
        'file' => __DIR__ . '/user/update.php',
        'exists' => file_exists(__DIR__ . '/user/update.php')
    ];
    
    // 测试/api/manage/users/{id}接口
    $results['manage_users'] = [
        'url' => '/api/manage/users/{id}',
        'method' => 'PUT',
        'status' => '未测试',
        'file' => __DIR__ . '/manage/users.php',
        'exists' => file_exists(__DIR__ . '/manage/users.php')
    ];
    
    // 测试头像上传接口
    $results['upload_avatar'] = [
        'url' => '/api/user/upload-avatar',
        'method' => 'POST',
        'status' => '未测试',
        'file' => __DIR__ . '/user/upload-avatar.php',
        'exists' => file_exists(__DIR__ . '/user/upload-avatar.php')
    ];
    
    // 测试管理头像上传接口
    $results['manage_avatar'] = [
        'url' => '/api/manage/users/{id}/avatar',
        'method' => 'POST',
        'status' => '未测试',
        'file' => __DIR__ . '/manage/user_avatar.php',
        'exists' => file_exists(__DIR__ . '/manage/user_avatar.php')
    ];
    
    return $results;
}

// 检查上传目录
function checkUploadDirectories() {
    // 修改为检查正确的目录路径
    $uploadRoot = '/www/wwwroot/api.zwolno.icu/api/uploads';
    $avatarDir = $uploadRoot . '/avatar';
    
    return [
        'uploads_dir' => [
            'path' => $uploadRoot,
            'exists' => is_dir($uploadRoot),
            'writable' => is_dir($uploadRoot) && is_writable($uploadRoot)
        ],
        'avatar_dir' => [
            'path' => $avatarDir,
            'exists' => is_dir($avatarDir),
            'writable' => is_dir($avatarDir) && is_writable($avatarDir)
        ]
    ];
}

// 测试数据库表结构
function checkUserTable() {
    try {
        $db = getDbConnection();
        
        // 检查用户表结构
        $sql = "SHOW COLUMNS FROM users";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $columns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[$row['Field']] = [
                'type' => $row['Type'],
                'null' => $row['Null'],
                'key' => $row['Key'],
                'default' => $row['Default']
            ];
        }
        
        return [
            'connected' => true,
            'columns' => $columns,
            'has_nickname' => isset($columns['nickname']),
            'has_gender' => isset($columns['gender']),
            'has_avatar' => isset($columns['avatar']),
            'has_region' => isset($columns['region'])
        ];
    } catch (PDOException $e) {
        return [
            'connected' => false,
            'error' => $e->getMessage()
        ];
    }
}

// 获取测试结果
$apiTests = testUpdateAPI();
$uploadDirs = checkUploadDirectories();
$userTable = checkUserTable();

?>
<!DOCTYPE html>
<html>
<head>
    <title>用户信息更新测试</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        h1, h2, h3 {
            color: #333;
        }
        .success {
            color: green;
            background: #e8f5e9;
            padding: 10px;
            border-radius: 4px;
        }
        .error {
            color: red;
            background: #ffebee;
            padding: 10px;
            border-radius: 4px;
        }
        .warning {
            color: orange;
            background: #fff3e0;
            padding: 10px;
            border-radius: 4px;
        }
        .info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f5f5f5;
        }
        .exists {
            color: green;
        }
        .not-exists {
            color: red;
        }
    </style>
</head>
<body>
    <h1>用户信息更新测试</h1>
    
    <div class="info">
        <h2>API文件检查</h2>
        <table>
            <tr>
                <th>API路径</th>
                <th>请求方法</th>
                <th>文件路径</th>
                <th>状态</th>
            </tr>
            <?php foreach ($apiTests as $name => $test): ?>
                <tr>
                    <td><?php echo htmlspecialchars($test['url']); ?></td>
                    <td><?php echo htmlspecialchars($test['method']); ?></td>
                    <td><?php echo htmlspecialchars($test['file']); ?></td>
                    <td class="<?php echo $test['exists'] ? 'exists' : 'not-exists'; ?>">
                        <?php echo $test['exists'] ? '文件存在' : '文件不存在'; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    
    <div class="info">
        <h2>上传目录检查</h2>
        <table>
            <tr>
                <th>目录</th>
                <th>路径</th>
                <th>是否存在</th>
                <th>是否可写</th>
            </tr>
            <?php foreach ($uploadDirs as $name => $dir): ?>
                <tr>
                    <td><?php echo htmlspecialchars($name); ?></td>
                    <td><?php echo htmlspecialchars($dir['path']); ?></td>
                    <td class="<?php echo $dir['exists'] ? 'exists' : 'not-exists'; ?>">
                        <?php echo $dir['exists'] ? '✓' : '✗'; ?>
                    </td>
                    <td class="<?php echo $dir['writable'] ? 'exists' : 'not-exists'; ?>">
                        <?php echo $dir['writable'] ? '✓' : '✗'; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        
        <div class="<?php echo (!isset($uploadDirs['uploads_dir']['exists']) || !$uploadDirs['uploads_dir']['exists']) ? 'warning' : 'success'; ?>">
            <?php if (!isset($uploadDirs['uploads_dir']['exists']) || !$uploadDirs['uploads_dir']['exists']): ?>
                上传根目录不存在，需要创建uploads目录并设置正确的权限
            <?php else: ?>
                上传根目录已正确设置
            <?php endif; ?>
        </div>
    </div>
    
    <div class="info">
        <h2>用户表结构</h2>
        <?php if ($userTable['connected']): ?>
            <div class="success">成功连接到数据库</div>
            
            <h3>表字段检查</h3>
            <ul>
                <li>nickname字段: <?php echo $userTable['has_nickname'] ? '<span class="exists">存在</span>' : '<span class="not-exists">不存在</span>'; ?></li>
                <li>gender字段: <?php echo $userTable['has_gender'] ? '<span class="exists">存在</span>' : '<span class="not-exists">不存在</span>'; ?></li>
                <li>avatar字段: <?php echo $userTable['has_avatar'] ? '<span class="exists">存在</span>' : '<span class="not-exists">不存在</span>'; ?></li>
                <li>region字段: <?php echo $userTable['has_region'] ? '<span class="exists">存在</span>' : '<span class="not-exists">不存在 (需要添加)</span>'; ?></li>
            </ul>
            
            <?php if (!$userTable['has_region']): ?>
                <div class="warning">
                    <p>需要添加region字段到users表:</p>
                    <pre>ALTER TABLE users ADD COLUMN region VARCHAR(100) NULL COMMENT '地区';</pre>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="error">
                无法连接到数据库: <?php echo htmlspecialchars($userTable['error']); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="info">
        <h2>解决方案</h2>
        
        <?php if (!isset($uploadDirs['uploads_dir']['exists']) || !$uploadDirs['uploads_dir']['exists'] || !isset($uploadDirs['avatar_dir']['exists']) || !$uploadDirs['avatar_dir']['exists']): ?>
            <div class="warning">
                <h3>1. 创建上传目录</h3>
                <p>需要创建上传目录并设置正确的权限:</p>
                <pre>
mkdir -p /www/wwwroot/api.zwolno.icu/uploads/avatar
chmod -R 755 /www/wwwroot/api.zwolno.icu/uploads
</pre>
            </div>
        <?php endif; ?>
        
        <?php if (!$userTable['has_region']): ?>
            <div class="warning">
                <h3>2. 添加缺失的数据表字段</h3>
                <p>需要添加region字段到users表:</p>
                <pre>
ALTER TABLE users ADD COLUMN region VARCHAR(100) NULL COMMENT '地区';
</pre>
            </div>
        <?php endif; ?>
        
        <?php
        $missingFiles = 0;
        foreach ($apiTests as $test) {
            if (!$test['exists']) $missingFiles++;
        }
        if ($missingFiles > 0): ?>
            <div class="warning">
                <h3>3. 上传缺失的API文件</h3>
                <p>请上传以下文件:</p>
                <ul>
                    <?php foreach ($apiTests as $name => $test): ?>
                        <?php if (!$test['exists']): ?>
                            <li><?php echo htmlspecialchars($test['file']); ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($missingFiles == 0 && isset($uploadDirs['uploads_dir']['exists']) && $uploadDirs['uploads_dir']['exists'] && isset($uploadDirs['avatar_dir']['exists']) && $uploadDirs['avatar_dir']['exists'] && $userTable['has_region']): ?>
            <div class="success">
                <h3>一切就绪!</h3>
                <p>所有必要的文件和配置已经正确设置，用户信息更新和头像上传功能应该可以正常工作了。</p>
            </div>
        <?php else: ?>
            <div class="warning">
                <h3>请完成以上设置后重新测试</h3>
                <p>完成所有必要的设置后，用户信息更新和头像上传功能应该可以正常工作。</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="info">
        <h2>测试链接</h2>
        <ul>
            <li><a href="test.php">返回主测试页面</a></li>
            <li><a href="test-user-info.php">测试用户信息获取</a></li>
        </ul>
    </div>
</body>
</html> 