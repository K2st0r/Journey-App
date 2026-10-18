<?php
/**
 * 检查菜单权限状态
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

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>菜单权限检查</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background: #f5f5f5;
        }
        .code {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            font-family: 'Consolas', monospace;
            font-size: 14px;
            margin: 10px 0;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 菜单权限检查</h1>
        
        <!-- 数据库连接测试 -->
        <div>
            <h3>1. 数据库连接测试</h3>
            <?php
            try {
                $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
                $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password']);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                echo '<div class="success">✅ 数据库连接成功</div>';
            } catch (PDOException $e) {
                echo '<div class="error">❌ 数据库连接失败: ' . $e->getMessage() . '</div>';
                exit;
            }
            ?>
        </div>
        
        <!-- 检查App菜单 -->
        <div>
            <h3>2. App菜单检查</h3>
            <?php
            try {
                $sql = "SELECT * FROM fa_auth_rule WHERE name LIKE 'app%' ORDER BY pid, weigh";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($rules) > 0) {
                    echo '<div class="success">✅ 发现 ' . count($rules) . ' 个App相关菜单</div>';
                    echo '<table>';
                    echo '<tr><th>ID</th><th>名称</th><th>标题</th><th>父级ID</th><th>类型</th><th>是否菜单</th><th>状态</th></tr>';
                    foreach ($rules as $rule) {
                        echo '<tr>';
                        echo '<td>' . $rule['id'] . '</td>';
                        echo '<td>' . $rule['name'] . '</td>';
                        echo '<td>' . $rule['title'] . '</td>';
                        echo '<td>' . $rule['pid'] . '</td>';
                        echo '<td>' . $rule['type'] . '</td>';
                        echo '<td>' . ($rule['ismenu'] ? '是' : '否') . '</td>';
                        echo '<td>' . $rule['status'] . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                } else {
                    echo '<div class="error">❌ 没有找到App相关菜单，请先安装菜单</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="error">❌ 查询菜单失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 检查管理员权限 -->
        <div>
            <h3>3. 管理员权限检查</h3>
            <?php
            try {
                // 查询管理员
                $sql = "SELECT id, username, rules FROM fa_admin WHERE status = 'normal' LIMIT 5";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($admins) > 0) {
                    echo '<div class="success">✅ 发现 ' . count($admins) . ' 个管理员账户</div>';
                    echo '<table>';
                    echo '<tr><th>ID</th><th>用户名</th><th>权限规则</th></tr>';
                    foreach ($admins as $admin) {
                        echo '<tr>';
                        echo '<td>' . $admin['id'] . '</td>';
                        echo '<td>' . $admin['username'] . '</td>';
                        echo '<td>' . (strlen($admin['rules']) > 50 ? substr($admin['rules'], 0, 50) . '...' : $admin['rules']) . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                } else {
                    echo '<div class="error">❌ 没有找到可用的管理员账户</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="error">❌ 查询管理员失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 权限分配建议 -->
        <div>
            <h3>4. 权限分配操作</h3>
            <div class="code">
如果发现App菜单但是无法访问，可能需要给管理员分配权限：

1. 登录FastAdmin后台
2. 进入 权限管理 > 管理员管理
3. 编辑对应管理员
4. 在权限配置中勾选"智绘日照App管理"相关权限
5. 保存设置

或者使用SQL直接更新（谨慎操作）：
UPDATE fa_admin SET rules = CONCAT(rules, ',', (
    SELECT GROUP_CONCAT(id) FROM fa_auth_rule WHERE name LIKE 'app%'
)) WHERE id = 1;
            </div>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="test_users.php" style="color: #007bff;">🔙 返回控制器测试</a> |
            <a href="view_logs.php" style="color: #007bff;">📋 查看错误日志</a>
        </div>
    </div>
</body>
</html>