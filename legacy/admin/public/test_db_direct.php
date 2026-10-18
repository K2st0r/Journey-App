<?php
/**
 * 直接数据库连接测试
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>直接数据库连接测试</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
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
        .code {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            font-family: 'Consolas', monospace;
            font-size: 14px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔌 直接数据库连接测试</h1>
        
        <!-- PDO连接测试 -->
        <div>
            <h3>1. PDO连接测试</h3>
            <?php
            $dbConfig = [
                'host' => '127.0.0.1',
                'database' => 'api_zwolno_icu',
                'username' => 'api_zwolno_icu',
                'password' => 'REPLACE_WITH_LOCAL_SECRET',
                'port' => '3306',
                'charset' => 'utf8mb4'
            ];
            
            try {
                $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
                $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password']);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                echo '<div class="success">✅ PDO数据库连接成功</div>';
                
                // 测试查询
                $stmt = $pdo->query('SELECT DATABASE() as db_name, VERSION() as version');
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                echo '<div class="success">✅ 当前数据库: ' . $result['db_name'] . '</div>';
                echo '<div class="success">✅ MySQL版本: ' . $result['version'] . '</div>';
                
            } catch (PDOException $e) {
                echo '<div class="error">❌ PDO连接失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- ThinkPHP配置测试 -->
        <div>
            <h3>2. ThinkPHP配置加载测试</h3>
            <?php
            try {
                // 引入ThinkPHP框架
                define('APP_PATH', realpath(dirname(__FILE__) . '/../application/') . '/');
                define('ROOT_PATH', realpath(APP_PATH . '../') . '/');
                
                require ROOT_PATH . 'thinkphp/base.php';
                
                // 加载数据库配置
                $dbConfig = include APP_PATH . 'database.php';
                
                echo '<div class="success">✅ ThinkPHP基础文件加载成功</div>';
                echo '<div class="success">✅ 数据库配置文件加载成功</div>';
                
                // 显示app配置
                if (isset($dbConfig['app'])) {
                    echo '<div class="success">✅ App数据库配置存在</div>';
                    echo '<div class="code">类型: ' . $dbConfig['app']['type'] . '<br>';
                    echo '主机: ' . $dbConfig['app']['hostname'] . '<br>';
                    echo '端口: ' . $dbConfig['app']['hostport'] . '<br>';
                    echo '数据库: ' . $dbConfig['app']['database'] . '<br>';
                    echo '用户名: ' . $dbConfig['app']['username'] . '<br>';
                    echo '前缀: "' . $dbConfig['app']['prefix'] . '"</div>';
                } else {
                    echo '<div class="error">❌ App数据库配置不存在</div>';
                }
                
            } catch (Exception $e) {
                echo '<div class="error">❌ ThinkPHP配置加载失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- ThinkPHP数据库连接测试 -->
        <div>
            <h3>3. ThinkPHP数据库连接测试</h3>
            <?php
            try {
                // 测试ThinkPHP数据库连接
                $db = \think\Db::connect('app');
                echo '<div class="success">✅ ThinkPHP App数据库连接对象创建成功</div>';
                
                // 测试查询
                $result = $db->query('SELECT 1 as test');
                echo '<div class="success">✅ ThinkPHP App数据库查询测试成功</div>';
                
                // 测试表查询
                $tables = $db->query('SHOW TABLES');
                echo '<div class="success">✅ 发现 ' . count($tables) . ' 个数据表</div>';
                
            } catch (Exception $e) {
                echo '<div class="error">❌ ThinkPHP数据库连接失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="test_users.php" style="color: #007bff;">🔙 返回控制器测试</a>
        </div>
    </div>
</body>
</html>