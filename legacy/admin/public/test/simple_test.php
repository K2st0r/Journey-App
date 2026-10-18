<?php
/**
 * 简化版数据库连接测试页面
 * 不依赖ThinkPHP框架，直接使用PDO测试数据库连接
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Shanghai');

// 数据库配置（从配置文件读取）
$dbConfig = [
    'host' => '127.0.0.1',
    'database' => 'api_zwolno_icu',
    'username' => 'api_zwolno_icu',
    'password' => 'REPLACE_WITH_LOCAL_SECRET',
    'charset' => 'utf8mb4'
];

// 测试数据库连接
function testDatabaseConnection($config, $testName) {
    try {
        $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        return [
            'success' => true,
            'message' => "{$testName}连接成功",
            'pdo' => $pdo
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => "{$testName}连接失败: " . $e->getMessage(),
            'pdo' => null
        ];
    }
}

// 获取表信息
function getTableInfo($pdo, $prefix = '') {
    try {
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $filteredTables = [];
        foreach ($tables as $table) {
            if ($prefix && strpos($table, $prefix) === 0) {
                $filteredTables[] = $table;
            } elseif (!$prefix && strpos($table, 'fa_') !== 0) {
                $filteredTables[] = $table;
            }
        }
        
        return $filteredTables;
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
$connectionTest = testDatabaseConnection($dbConfig, '数据库');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>简化版数据库测试 - 智绘日照FastAdmin</title>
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
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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
        .config-info {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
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
            <h1>🔗 简化版数据库连接测试</h1>
            <p>直接PDO连接测试，无需依赖ThinkPHP框架</p>
        </div>

        <div class="content">
            <a href="index.php" class="back-btn">← 返回测试中心</a>

            <!-- 连接测试结果 -->
            <div class="test-section">
                <div class="section-header">🔧 数据库连接测试</div>
                <div class="section-content">
                    <?php if ($connectionTest['success']): ?>
                        <div class="alert success">
                            <strong>✅ <?php echo $connectionTest['message']; ?></strong><br>
                            数据库: <?php echo $dbConfig['database']; ?><br>
                            主机: <?php echo $dbConfig['host']; ?><br>
                            字符集: <?php echo $dbConfig['charset']; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert error">
                            <strong>❌ <?php echo $connectionTest['message']; ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($connectionTest['success']): ?>
            <!-- FastAdmin系统表测试 -->
            <div class="test-section">
                <div class="section-header">🏗️ FastAdmin系统表 (fa_前缀)</div>
                <div class="section-content">
                    <?php
                    $faTables = getTableInfo($connectionTest['pdo'], 'fa_');
                    if (!empty($faTables)):
                    ?>
                        <div class="alert success">
                            <strong>✅ 发现 <?php echo count($faTables); ?> 个FastAdmin系统表</strong>
                        </div>
                        
                        <table>
                            <tr><th>表名</th><th>记录数</th><th>状态</th></tr>
                            <?php foreach (array_slice($faTables, 0, 10) as $table): ?>
                            <tr>
                                <td><?php echo $table; ?></td>
                                <td><?php echo getTableCount($connectionTest['pdo'], $table); ?></td>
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
                        <div class="alert error">
                            <strong>❌ 未发现FastAdmin系统表</strong><br>
                            可能FastAdmin尚未安装或表前缀不正确
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- App业务表测试 -->
            <div class="test-section">
                <div class="section-header">📱 App业务表 (无前缀)</div>
                <div class="section-content">
                    <?php
                    $appTables = getTableInfo($connectionTest['pdo'], '');
                    $expectedTables = ['users', 'product', 'category', 'cart', 'orders', 'order_item', 'address', 'buildings', 'forum_categories', 'forum_posts', 'forum_replies', 'favorites', 'tickets'];
                    $foundAppTables = array_intersect($appTables, $expectedTables);
                    ?>
                    
                    <div class="alert info">
                        <strong>📊 App业务表检测结果：</strong><br>
                        预期表数: <?php echo count($expectedTables); ?><br>
                        发现表数: <?php echo count($foundAppTables); ?><br>
                        其他无前缀表: <?php echo count($appTables) - count($foundAppTables); ?>
                    </div>

                    <?php if (!empty($foundAppTables)): ?>
                        <table>
                            <tr><th>表名</th><th>记录数</th><th>状态</th></tr>
                            <?php foreach ($expectedTables as $table): ?>
                            <tr>
                                <td><?php echo $table; ?></td>
                                <td>
                                    <?php 
                                    if (in_array($table, $foundAppTables)) {
                                        echo getTableCount($connectionTest['pdo'], $table);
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
                    <?php else: ?>
                        <div class="alert error">
                            <strong>❌ 未发现任何App业务表</strong><br>
                            请检查数据库中是否存在业务表
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 数据库概览 -->
            <div class="test-section">
                <div class="section-header">📈 数据库概览</div>
                <div class="section-content">
                    <?php
                    $allTables = getTableInfo($connectionTest['pdo']);
                    $stmt = $connectionTest['pdo']->query("SHOW TABLES");
                    $totalTables = $stmt->rowCount();
                    ?>
                    
                    <div class="config-info">
                        <strong>📊 统计信息：</strong><br>
                        总表数: <?php echo $totalTables; ?><br>
                        FastAdmin系统表: <?php echo count($faTables); ?><br>
                        App业务表: <?php echo count($foundAppTables); ?><br>
                        其他表: <?php echo $totalTables - count($faTables) - count($foundAppTables); ?>
                    </div>

                    <div class="config-info">
                        <strong>🔧 连接配置：</strong><br>
                        主机: <?php echo $dbConfig['host']; ?><br>
                        数据库: <?php echo $dbConfig['database']; ?><br>
                        用户名: <?php echo $dbConfig['username']; ?><br>
                        字符集: <?php echo $dbConfig['charset']; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- 说明信息 -->
            <div class="test-section">
                <div class="section-header">💡 使用说明</div>
                <div class="section-content">
                    <div class="alert info">
                        <strong>测试说明：</strong><br>
                        1. 此页面使用原生PDO连接测试数据库<br>
                        2. 无需依赖ThinkPHP框架，可独立运行<br>
                        3. 测试双数据库连接配置的有效性<br>
                        4. 检查FastAdmin系统表和App业务表状态
                    </div>

                    <div style="margin-top: 20px; text-align: center; color: #6c757d;">
                        测试时间: <?php echo date('Y-m-d H:i:s'); ?> | 
                        PHP版本: <?php echo PHP_VERSION; ?> | 
                        访问IP: <?php echo $_SERVER['REMOTE_ADDR'] ?? '未知'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>