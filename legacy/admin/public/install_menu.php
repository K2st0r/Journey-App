<?php
/**
 * 智绘日照App管理菜单Web安装工具
 * 在浏览器中访问此文件执行菜单安装
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 数据库配置
$dbConfig = [
    'host' => '127.0.0.1',
    'database' => 'api_zwolno_icu',
    'username' => 'api_zwolno_icu',
    'password' => 'REPLACE_WITH_LOCAL_SECRET',
    'port' => '3306',
    'charset' => 'utf8mb4'
];

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 连接数据库
        $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
        $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        // 检查是否已存在App根菜单
        $stmt = $pdo->prepare("SELECT * FROM fa_auth_rule WHERE name = 'app'");
        $stmt->execute();
        $existing = $stmt->fetch();
        
        if ($existing) {
            $message = "App管理菜单已存在，无需重复安装。";
        } else {
            // 开始事务
            $pdo->beginTransaction();
            
            try {
                // 插入App管理根菜单
                $stmt = $pdo->prepare("INSERT INTO fa_auth_rule (type, pid, name, title, icon, condition, remark, ismenu, createtime, updatetime, weigh, status) VALUES ('file', 0, 'app', '智绘日照App管理', 'fa fa-mobile', '', 'App业务数据管理', 1, ?, ?, 10, 'normal')");
                $stmt->execute([time(), time()]);
                $appRootId = $pdo->lastInsertId();
                
                // 插入用户管理菜单
                $stmt = $pdo->prepare("INSERT INTO fa_auth_rule (type, pid, name, title, icon, condition, remark, ismenu, createtime, updatetime, weigh, status) VALUES ('file', ?, 'app/users', '用户管理', 'fa fa-users', '', 'App用户管理', 1, ?, ?, 100, 'normal')");
                $stmt->execute([$appRootId, time(), time()]);
                $usersMenuId = $pdo->lastInsertId();
                
                // 插入用户管理子菜单
                $subMenus = [
                    ['app/users/index', '用户列表', 'fa fa-list', 1],
                    ['app/users/add', '添加用户', 'fa fa-plus', 0],
                    ['app/users/edit', '编辑用户', 'fa fa-edit', 0],
                    ['app/users/del', '删除用户', 'fa fa-trash', 0],
                    ['app/users/multi', '批量操作', 'fa fa-list', 0]
                ];
                
                foreach ($subMenus as $menu) {
                    $stmt = $pdo->prepare("INSERT INTO fa_auth_rule (type, pid, name, title, icon, condition, remark, ismenu, createtime, updatetime, weigh, status) VALUES ('file', ?, ?, ?, ?, '', '', ?, ?, ?, 0, 'normal')");
                    $stmt->execute([$usersMenuId, $menu[0], $menu[1], $menu[2], $menu[3], time(), time()]);
                }
                
                // 提交事务
                $pdo->commit();
                $message = "✅ App管理菜单安装成功！请刷新后台页面查看新菜单。";
                $success = true;
                
            } catch (Exception $e) {
                $pdo->rollback();
                $message = "❌ 安装失败：" . $e->getMessage();
            }
        }
        
    } catch (PDOException $e) {
        $message = "❌ 数据库连接失败：" . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App管理菜单安装工具</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .alert {
            padding: 15px 20px;
            margin: 20px 0;
            border-radius: 6px;
            border-left: 4px solid;
        }
        .alert.success {
            background: #e8f5e8;
            border-color: #4caf50;
            color: #2e7d32;
        }
        .alert.error {
            background: #ffebee;
            border-color: #f44336;
            color: #c62828;
        }
        .alert.info {
            background: #e7f3ff;
            border-color: #2196F3;
            color: #1565c0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn.success {
            background: #28a745;
        }
        .btn.success:hover {
            background: #1e7e34;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .config-info {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 App管理菜单安装工具</h1>
            <p>为智绘日照FastAdmin后台添加App管理菜单</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <div class="alert info">
                <strong>📋 安装说明：</strong><br>
                • 此工具将在FastAdmin后台添加"智绘日照App管理"菜单<br>
                • 包含用户管理菜单和相关权限节点<br>
                • 安装后请刷新后台页面查看新菜单
            </div>

            <div class="config-info">
                <strong>数据库配置：</strong><br>
                主机: <?php echo $dbConfig['host']; ?>:<?php echo $dbConfig['port']; ?><br>
                数据库: <?php echo $dbConfig['database']; ?><br>
                用户名: <?php echo $dbConfig['username']; ?><br>
                字符集: <?php echo $dbConfig['charset']; ?>
            </div>

            <form method="POST">
                <div class="form-group" style="text-align: center;">
                    <button type="submit" class="btn">🔧 开始安装菜单</button>
                </div>
            </form>
        <?php else: ?>
            <div style="text-align: center; margin-top: 30px;">
                <a href="../yFGECBTqYg.php" class="btn success">🎯 前往后台查看</a>
                <a href="../test/" class="btn" style="margin-left: 10px;">🧪 返回测试中心</a>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px; text-align: center; color: #6c757d; font-size: 14px;">
            安装时间: <?php echo date('Y-m-d H:i:s'); ?> | 
            访问IP: <?php echo $_SERVER['REMOTE_ADDR'] ?? '未知'; ?>
        </div>
    </div>
</body>
</html>