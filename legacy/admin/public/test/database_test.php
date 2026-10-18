<?php
/**
 * 智绘日照FastAdmin数据库双连接测试页面
 * 测试FastAdmin系统表（fa_前缀）和App业务表（无前缀）的连接情况
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 引入ThinkPHP框架
define('APP_PATH', realpath(dirname(__FILE__) . '/../../application/') . '/');
define('ROOT_PATH', realpath(APP_PATH . '../') . '/');
define('EXTEND_PATH', realpath(ROOT_PATH . 'extend/') . '/');
define('VENDOR_PATH', realpath(ROOT_PATH . 'vendor/') . '/');
define('RUNTIME_PATH', realpath(ROOT_PATH . 'runtime/') . '/');
define('LOG_PATH', RUNTIME_PATH . 'log/');
define('CACHE_PATH', RUNTIME_PATH . 'cache/');
define('TEMP_PATH', RUNTIME_PATH . 'temp/');
define('CONF_PATH', APP_PATH); // 配置文件目录

// 加载框架引导文件
require ROOT_PATH . 'thinkphp/base.php';

// 获取应用实例
$app = new think\App();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>智绘日照FastAdmin数据库连接测试</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 300;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 16px;
        }
        .content {
            padding: 30px;
        }
        .test-section {
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            overflow: hidden;
        }
        .test-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            font-weight: 600;
            color: #495057;
        }
        .test-content {
            padding: 20px;
        }
        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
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
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 15px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 14px;
            margin: 10px 0;
            overflow-x: auto;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px 20px;
            margin: 15px 0;
        }
        .error-box {
            background: #ffebee;
            border-left: 4px solid #f44336;
            padding: 15px 20px;
            margin: 15px 0;
        }
        .success-box {
            background: #e8f5e8;
            border-left: 4px solid #4caf50;
            padding: 15px 20px;
            margin: 15px 0;
        }
        .timestamp {
            color: #6c757d;
            font-size: 14px;
            margin-top: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔗 智绘日照FastAdmin数据库连接测试</h1>
            <p>测试FastAdmin系统表（fa_前缀）与App业务表（无前缀）的双连接配置</p>
        </div>

        <div class="content">
            <?php
            try {
                // 1. 测试默认连接（FastAdmin系统表）
                echo '<div class="test-section">';
                echo '<div class="test-header">🔧 默认连接测试 (FastAdmin系统表 - fa_前缀)</div>';
                echo '<div class="test-content">';

                try {
                    $defaultDb = \think\Db::connect();
                    $defaultConfig = \think\Config::get('database');
                    
                    echo '<div class="success-box">';
                    echo '<strong>✅ 默认数据库连接成功！</strong><br>';
                    echo '数据库: ' . $defaultConfig['database'] . '<br>';
                    echo '表前缀: ' . $defaultConfig['prefix'] . '<br>';
                    echo '主机: ' . $defaultConfig['hostname'];
                    echo '</div>';

                    // 测试查询FastAdmin管理员表
                    try {
                        $adminCount = $defaultDb->name('admin')->count();
                        echo '<div class="info-box">';
                        echo '<strong>📊 FastAdmin系统表查询测试：</strong><br>';
                        echo 'fa_admin表记录数: ' . $adminCount;
                        echo '</div>';
                    } catch (Exception $e) {
                        echo '<div class="error-box">';
                        echo '<strong>❌ FastAdmin系统表查询失败：</strong><br>';
                        echo $e->getMessage();
                        echo '</div>';
                    }

                    // 显示默认连接配置
                    echo '<div class="code-block">';
                    echo '<strong>默认连接配置：</strong><br>';
                    echo 'Host: ' . $defaultConfig['hostname'] . '<br>';
                    echo 'Database: ' . $defaultConfig['database'] . '<br>';
                    echo 'Username: ' . $defaultConfig['username'] . '<br>';
                    echo 'Prefix: ' . $defaultConfig['prefix'] . '<br>';
                    echo 'Charset: ' . $defaultConfig['charset'];
                    echo '</div>';

                } catch (Exception $e) {
                    echo '<div class="error-box">';
                    echo '<strong>❌ 默认数据库连接失败：</strong><br>';
                    echo $e->getMessage();
                    echo '</div>';
                }

                echo '</div></div>';

                // 2. 测试App连接（业务表）
                echo '<div class="test-section">';
                echo '<div class="test-header">📱 App连接测试 (业务表 - 无前缀)</div>';
                echo '<div class="test-content">';

                try {
                    $appDb = \think\Db::connect('app');
                    $appConfig = \think\Config::get('database.app');
                    
                    echo '<div class="success-box">';
                    echo '<strong>✅ App数据库连接成功！</strong><br>';
                    echo '数据库: ' . $appConfig['database'] . '<br>';
                    echo '表前缀: ' . ($appConfig['prefix'] ?: '无前缀') . '<br>';
                    echo '主机: ' . $appConfig['hostname'];
                    echo '</div>';

                    // 测试查询App业务表
                    $appTables = ['users', 'product', 'category', 'orders', 'buildings', 'forum_posts'];
                    echo '<div class="info-box">';
                    echo '<strong>📊 App业务表查询测试：</strong><br>';
                    echo '<table>';
                    echo '<tr><th>表名</th><th>记录数</th><th>状态</th></tr>';
                    
                    foreach ($appTables as $table) {
                        try {
                            $count = $appDb->name($table)->count();
                            echo '<tr>';
                            echo '<td>' . $table . '</td>';
                            echo '<td>' . $count . '</td>';
                            echo '<td><span class="status success">正常</span></td>';
                            echo '</tr>';
                        } catch (Exception $e) {
                            echo '<tr>';
                            echo '<td>' . $table . '</td>';
                            echo '<td>-</td>';
                            echo '<td><span class="status error">异常</span></td>';
                            echo '</tr>';
                        }
                    }
                    echo '</table>';
                    echo '</div>';

                    // 显示App连接配置
                    echo '<div class="code-block">';
                    echo '<strong>App连接配置：</strong><br>';
                    echo 'Host: ' . $appConfig['hostname'] . '<br>';
                    echo 'Database: ' . $appConfig['database'] . '<br>';
                    echo 'Username: ' . $appConfig['username'] . '<br>';
                    echo 'Prefix: ' . ($appConfig['prefix'] ?: '(无前缀)') . '<br>';
                    echo 'Charset: ' . $appConfig['charset'];
                    echo '</div>';

                } catch (Exception $e) {
                    echo '<div class="error-box">';
                    echo '<strong>❌ App数据库连接失败：</strong><br>';
                    echo $e->getMessage();
                    echo '</div>';
                }

                echo '</div></div>';

                // 3. 数据库信息总览
                echo '<div class="test-section">';
                echo '<div class="test-header">📈 数据库信息总览</div>';
                echo '<div class="test-content">';

                try {
                    // 获取所有表信息
                    $allTables = $defaultDb->query("SHOW TABLES");
                    $faTables = [];
                    $appTables = [];
                    $otherTables = [];

                    foreach ($allTables as $table) {
                        $tableName = array_values($table)[0];
                        if (strpos($tableName, 'fa_') === 0) {
                            $faTables[] = $tableName;
                        } elseif (in_array($tableName, ['users', 'product', 'category', 'cart', 'orders', 'order_item', 'address', 'buildings', 'forum_categories', 'forum_posts', 'forum_replies', 'favorites', 'tickets'])) {
                            $appTables[] = $tableName;
                        } else {
                            $otherTables[] = $tableName;
                        }
                    }

                    echo '<div class="info-box">';
                    echo '<strong>📊 数据表统计：</strong><br>';
                    echo '<table>';
                    echo '<tr><th>类型</th><th>数量</th><th>说明</th></tr>';
                    echo '<tr><td>FastAdmin系统表</td><td>' . count($faTables) . '</td><td>fa_前缀表</td></tr>';
                    echo '<tr><td>App业务表</td><td>' . count($appTables) . '</td><td>无前缀业务表</td></tr>';
                    echo '<tr><td>其他表</td><td>' . count($otherTables) . '</td><td>其他表</td></tr>';
                    echo '<tr><td><strong>总计</strong></td><td><strong>' . count($allTables) . '</strong></td><td>所有表</td></tr>';
                    echo '</table>';
                    echo '</div>';

                    if (!empty($faTables)) {
                        echo '<div class="code-block">';
                        echo '<strong>FastAdmin系统表 (' . count($faTables) . '个)：</strong><br>';
                        echo implode(', ', array_slice($faTables, 0, 10));
                        if (count($faTables) > 10) {
                            echo '... (还有' . (count($faTables) - 10) . '个表)';
                        }
                        echo '</div>';
                    }

                    if (!empty($appTables)) {
                        echo '<div class="code-block">';
                        echo '<strong>App业务表 (' . count($appTables) . '个)：</strong><br>';
                        echo implode(', ', $appTables);
                        echo '</div>';
                    }

                } catch (Exception $e) {
                    echo '<div class="error-box">';
                    echo '<strong>❌ 获取数据库信息失败：</strong><br>';
                    echo $e->getMessage();
                    echo '</div>';
                }

                echo '</div></div>';

                // 4. 连接性能测试
                echo '<div class="test-section">';
                echo '<div class="test-header">⚡ 连接性能测试</div>';
                echo '<div class="test-content">';

                // 默认连接性能测试
                $startTime = microtime(true);
                try {
                    for ($i = 0; $i < 10; $i++) {
                        $defaultDb->query("SELECT 1");
                    }
                    $defaultTime = round((microtime(true) - $startTime) * 1000, 2);
                    $defaultStatus = 'success';
                } catch (Exception $e) {
                    $defaultTime = '错误';
                    $defaultStatus = 'error';
                }

                // App连接性能测试
                $startTime = microtime(true);
                try {
                    for ($i = 0; $i < 10; $i++) {
                        $appDb->query("SELECT 1");
                    }
                    $appTime = round((microtime(true) - $startTime) * 1000, 2);
                    $appStatus = 'success';
                } catch (Exception $e) {
                    $appTime = '错误';
                    $appStatus = 'error';
                }

                echo '<div class="info-box">';
                echo '<strong>⚡ 性能测试结果（10次查询）：</strong><br>';
                echo '<table>';
                echo '<tr><th>连接类型</th><th>耗时</th><th>状态</th></tr>';
                echo '<tr>';
                echo '<td>默认连接 (FastAdmin)</td>';
                echo '<td>' . $defaultTime . ' ms</td>';
                echo '<td><span class="status ' . $defaultStatus . '">' . ($defaultStatus == 'success' ? '正常' : '异常') . '</span></td>';
                echo '</tr>';
                echo '<tr>';
                echo '<td>App连接 (业务表)</td>';
                echo '<td>' . $appTime . ' ms</td>';
                echo '<td><span class="status ' . $appStatus . '">' . ($appStatus == 'success' ? '正常' : '异常') . '</span></td>';
                echo '</tr>';
                echo '</table>';
                echo '</div>';

                echo '</div></div>';

            } catch (Exception $e) {
                echo '<div class="test-section">';
                echo '<div class="test-content">';
                echo '<div class="error-box">';
                echo '<strong>❌ 系统初始化失败：</strong><br>';
                echo $e->getMessage();
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
            ?>

            <div class="info-box">
                <strong>💡 使用说明：</strong><br>
                1. 此测试页面用于验证FastAdmin双数据库连接配置<br>
                2. 默认连接管理FastAdmin系统表（fa_前缀）<br>
                3. App连接管理业务表（无前缀）<br>
                4. 如果出现连接错误，请检查数据库配置文件
            </div>

            <div class="timestamp">
                测试时间: <?php echo date('Y-m-d H:i:s'); ?> | 
                PHP版本: <?php echo PHP_VERSION; ?> | 
                测试页面: <?php echo basename(__FILE__); ?>
            </div>
        </div>
    </div>
</body>
</html>