<?php
/**
 * 环境变量配置测试页面
 * 直接读取.env文件和数据库配置进行测试
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Shanghai');

// 读取.env文件
function loadEnvFile($envPath) {
    $envConfig = [];
    if (file_exists($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue; // 跳过注释
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $envConfig[trim($key)] = trim($value);
            }
        }
    }
    return $envConfig;
}

// 加载环境配置
$envPath = realpath(dirname(__FILE__) . '/../../../.env');
$envConfig = loadEnvFile($envPath);

// 获取数据库配置
$dbConfig = [
    'host' => $envConfig['hostname'] ?? '127.0.0.1',
    'database' => $envConfig['database'] ?? 'api_zwolno_icu',
    'username' => $envConfig['username'] ?? 'api_zwolno_icu',
    'password' => $envConfig['password'] ?? 'REPLACE_WITH_LOCAL_SECRET',
    'port' => $envConfig['hostport'] ?? '3306',
    'charset' => 'utf8mb4',
    'prefix' => $envConfig['prefix'] ?? 'fa_'
];

// 测试数据库连接
function testConnection($config, $name) {
    try {
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        return [
            'success' => true,
            'message' => "{$name}连接成功",
            'pdo' => $pdo
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => "{$name}连接失败: " . $e->getMessage(),
            'pdo' => null
        ];
    }
}

// 获取表信息
function getTablesByPrefix($pdo, $prefix = '') {
    try {
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $result = [];
        foreach ($tables as $table) {
            if ($prefix) {
                if (strpos($table, $prefix) === 0) {
                    $result[] = $table;
                }
            } else {
                // 无前缀表 - 排除fa_开头的表
                if (strpos($table, 'fa_') !== 0) {
                    $result[] = $table;
                }
            }
        }
        return $result;
    } catch (PDOException $e) {
        return [];
    }
}

// 获取表记录数
function getTableCount($pdo, $tableName) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `{$tableName}`");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 'N/A';
    }
}

// 执行测试
$connectionResult = testConnection($dbConfig, '数据库');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>环境配置测试 - 智绘日照FastAdmin</title>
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
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 300;
        }
        .content {
            padding: 30px;
        }
        .test-section {
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }
        .section-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            font-weight: 600;
            color: #495057;
        }
        .section-content {
            padding: 20px;
        }
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .alert {
            padding: 15px 20px;
            margin: 15px 0;
            border-radius: 6px;
        }
        .alert.success {
            background: #e8f5e8;
            border-left: 4px solid #4caf50;
            color: #2e7d32;
        }
        .alert.error {
            background: #ffebee;
            border-left: 4px solid #f44336;
            color: #c62828;
        }
        .alert.info {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            color: #1565c0;
        }
        .alert.warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        .config-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 14px;
        }
        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
            transition: background 0.3s;
        }
        .back-btn:hover {
            background: #0056b3;
            text-decoration: none;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚙️ 环境配置测试</h1>
            <p>基于.env文件的完整数据库连接测试</p>
        </div>

        <div class="content">
            <a href="index.php" class="back-btn">← 返回测试中心</a>

            <!-- 环境文件检查 -->
            <div class="test-section">
                <div class="section-header">📄 环境文件检查</div>
                <div class="section-content">
                    <?php if (file_exists($envPath)): ?>
                        <div class="alert success">
                            <strong>✅ .env文件存在</strong><br>
                            文件路径: <?php echo $envPath; ?><br>
                            文件大小: <?php echo round(filesize($envPath) / 1024, 2); ?> KB<br>
                            修改时间: <?php echo date('Y-m-d H:i:s', filemtime($envPath)); ?>
                        </div>

                        <div class="config-box">
                            <strong>环境变量配置：</strong><br>
                            <?php foreach ($envConfig as $key => $value): ?>
                                <?php if (in_array($key, ['hostname', 'database', 'username', 'password', 'hostport', 'prefix'])): ?>
                                    <?php echo $key; ?> = <?php echo ($key === 'password') ? str_repeat('*', strlen($value)) : $value; ?><br>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert error">
                            <strong>❌ .env文件不存在</strong><br>
                            预期路径: <?php echo $envPath; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 数据库连接测试 -->
            <div class="test-section">
                <div class="section-header">🔗 数据库连接测试</div>
                <div class="section-content">
                    <?php if ($connectionResult['success']): ?>
                        <div class="alert success">
                            <strong>✅ <?php echo $connectionResult['message']; ?></strong><br>
                            主机: <?php echo $dbConfig['host']; ?>:<?php echo $dbConfig['port']; ?><br>
                            数据库: <?php echo $dbConfig['database']; ?><br>
                            用户名: <?php echo $dbConfig['username']; ?><br>
                            字符集: <?php echo $dbConfig['charset']; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert error">
                            <strong>❌ <?php echo $connectionResult['message']; ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($connectionResult['success']): ?>
            <!-- FastAdmin系统表测试 -->
            <div class="test-section">
                <div class="section-header">🏗️ FastAdmin系统表测试 (<?php echo $dbConfig['prefix']; ?>前缀)</div>
                <div class="section-content">
                    <?php
                    $faTables = getTablesByPrefix($connectionResult['pdo'], $dbConfig['prefix']);
                    ?>
                    
                    <?php if (!empty($faTables)): ?>
                        <div class="alert success">
                            <strong>✅ 发现 <?php echo count($faTables); ?> 个FastAdmin系统表</strong>
                        </div>

                        <table>
                            <tr><th>表名</th><th>记录数</th><th>状态</th></tr>
                            <?php foreach (array_slice($faTables, 0, 10) as $table): ?>
                            <tr>
                                <td><?php echo $table; ?></td>
                                <td><?php echo getTableCount($connectionResult['pdo'], $table); ?></td>
                                <td><span class="status success">正常</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($faTables) > 10): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #6c757d;">
                                    ... 还有 <?php echo count($faTables) - 10; ?> 个表
                                </td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    <?php else: ?>
                        <div class="alert warning">
                            <strong>⚠️ 未发现FastAdmin系统表</strong><br>
                            这可能是正常的，如果FastAdmin尚未完全安装
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- App业务表测试 -->
            <div class="test-section">
                <div class="section-header">📱 App业务表测试 (无前缀)</div>
                <div class="section-content">
                    <?php
                    $appTables = getTablesByPrefix($connectionResult['pdo'], '');
                    $expectedTables = ['users', 'product', 'category', 'cart', 'orders', 'order_item', 'address', 'buildings', 'forum_categories', 'forum_posts', 'forum_replies', 'favorites', 'tickets'];
                    $foundAppTables = array_intersect($appTables, $expectedTables);
                    ?>

                    <div class="alert info">
                        <strong>📊 App业务表检测结果：</strong><br>
                        预期业务表: <?php echo count($expectedTables); ?> 个<br>
                        发现业务表: <?php echo count($foundAppTables); ?> 个<br>
                        其他无前缀表: <?php echo count($appTables) - count($foundAppTables); ?> 个
                    </div>

                    <table>
                        <tr><th>表名</th><th>记录数</th><th>状态</th></tr>
                        <?php foreach ($expectedTables as $table): ?>
                        <tr>
                            <td><?php echo $table; ?></td>
                            <td>
                                <?php 
                                if (in_array($table, $foundAppTables)) {
                                    echo getTableCount($connectionResult['pdo'], $table);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if (in_array($table, $foundAppTables)): ?>
                                    <span class="status success">存在</span>
                                <?php else: ?>
                                    <span class="status error">缺失</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <?php if (count($foundAppTables) < count($expectedTables)): ?>
                        <div class="alert warning">
                            <strong>⚠️ 部分App业务表缺失</strong><br>
                            这是正常的，您可以根据需要创建相应的业务表
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 双连接配置验证 -->
            <div class="test-section">
                <div class="section-header">🔄 双连接配置验证</div>
                <div class="section-content">
                    <div class="alert info">
                        <strong>📋 双连接配置说明：</strong><br>
                        • 默认连接：管理FastAdmin系统表 (<?php echo $dbConfig['prefix']; ?>前缀)<br>
                        • App连接：管理业务表 (无前缀)<br>
                        • 两个连接使用相同的数据库，通过表前缀区分
                    </div>

                    <table>
                        <tr><th>连接类型</th><th>表前缀</th><th>主要用途</th><th>表数量</th></tr>
                        <tr>
                            <td>默认连接</td>
                            <td><?php echo $dbConfig['prefix']; ?></td>
                            <td>FastAdmin系统功能</td>
                            <td><?php echo count($faTables); ?></td>
                        </tr>
                        <tr>
                            <td>App连接</td>
                            <td>(无前缀)</td>
                            <td>业务数据管理</td>
                            <td><?php echo count($foundAppTables); ?></td>
                        </tr>
                    </table>

                    <?php if (count($faTables) > 0 || count($foundAppTables) > 0): ?>
                        <div class="alert success">
                            <strong>✅ 双连接配置验证成功</strong><br>
                            数据库连接正常，可以进行下一步的后台管理系统开发
                        </div>
                    <?php else: ?>
                        <div class="alert warning">
                            <strong>⚠️ 数据表较少</strong><br>
                            连接正常，但系统表和业务表数量较少，可能需要初始化数据
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 总结 -->
            <div class="test-section">
                <div class="section-header">📝 测试总结</div>
                <div class="section-content">
                    <div style="margin-top: 20px; text-align: center; color: #6c757d;">
                        测试时间: <?php echo date('Y-m-d H:i:s'); ?> | 
                        PHP版本: <?php echo PHP_VERSION; ?> | 
                        测试IP: <?php echo $_SERVER['REMOTE_ADDR'] ?? '未知'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>