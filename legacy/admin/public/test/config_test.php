<?php
/**
 * 智绘日照FastAdmin配置文件测试页面
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Shanghai');

// 引入配置文件
$databaseConfig = null;
$configFile = realpath(dirname(__FILE__) . '/../../application/database.php');

if (file_exists($configFile)) {
    // 模拟环境变量
            if (!class_exists('think\Env')) {
            class MockEnv {
                public static function get($key, $default = null) {
                    $envMap = [
                        'database.type' => 'mysql',
                        'database.hostname' => '127.0.0.1',
                        'database.database' => 'api_zwolno_icu',
                        'database.username' => 'api_zwolno_icu',
                        'database.password' => 'REPLACE_WITH_LOCAL_SECRET',
                        'database.hostport' => '3306',
                        'database.charset' => 'utf8mb4',
                        'database.prefix' => 'fa_',
                        'database.debug' => false,
                    ];
                    return isset($envMap[$key]) ? $envMap[$key] : $default;
                }
            }
        
        // 创建think\Env类的别名
        if (!class_exists('think\Env')) {
            class_alias('MockEnv', 'think\Env');
        }
    }
    
    try {
        $databaseConfig = include $configFile;
    } catch (Exception $e) {
        $databaseConfig = null;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>配置文件测试 - 智绘日照FastAdmin</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
        .config-section {
            margin-bottom: 30px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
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
        .config-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .config-table th,
        .config-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .config-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
            width: 30%;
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
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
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
        .alert {
            padding: 15px 20px;
            margin: 15px 0;
            border-radius: 4px;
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
            <h1>⚙️ 配置文件测试</h1>
            <p>验证数据库配置文件的正确性</p>
        </div>

        <div class="content">
            <a href="index.php" class="back-btn">← 返回测试中心</a>

            <!-- 文件存在性检查 -->
            <div class="config-section">
                <div class="section-header">📁 配置文件检查</div>
                <div class="section-content">
                    <?php
                    $configPath = realpath(dirname(__FILE__) . '/../application/database.php');
                    if (file_exists($configPath)) {
                        echo '<div class="alert success">';
                        echo '<strong>✅ 配置文件存在</strong><br>';
                        echo '文件路径: ' . $configPath . '<br>';
                        echo '文件大小: ' . round(filesize($configPath) / 1024, 2) . ' KB<br>';
                        echo '修改时间: ' . date('Y-m-d H:i:s', filemtime($configPath));
                        echo '</div>';
                    } else {
                        echo '<div class="alert error">';
                        echo '<strong>❌ 配置文件不存在</strong><br>';
                        echo '预期路径: ' . $configPath;
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <!-- 配置内容解析 -->
            <div class="config-section">
                <div class="section-header">🔧 配置内容解析</div>
                <div class="section-content">
                    <?php
                    if ($databaseConfig !== null && is_array($databaseConfig)) {
                        echo '<div class="alert success">';
                        echo '<strong>✅ 配置文件解析成功</strong>';
                        echo '</div>';

                        // 默认连接配置
                        echo '<h4>默认连接配置 (FastAdmin系统表)</h4>';
                        echo '<table class="config-table">';
                        echo '<tr><th>配置项</th><th>值</th><th>说明</th></tr>';
                        
                        $defaultConfigs = [
                            'type' => ['数据库类型', $databaseConfig['type'] ?? '未设置'],
                            'hostname' => ['主机地址', $databaseConfig['hostname'] ?? '未设置'],
                            'database' => ['数据库名', $databaseConfig['database'] ?? '未设置'],
                            'username' => ['用户名', $databaseConfig['username'] ?? '未设置'],
                            'password' => ['密码', isset($databaseConfig['password']) ? str_repeat('*', strlen($databaseConfig['password'])) : '未设置'],
                            'prefix' => ['表前缀', $databaseConfig['prefix'] ?? '未设置'],
                            'charset' => ['字符集', $databaseConfig['charset'] ?? '未设置'],
                        ];

                        foreach ($defaultConfigs as $key => $info) {
                            echo '<tr>';
                            echo '<td>' . $info[0] . '</td>';
                            echo '<td><code>' . $info[1] . '</code></td>';
                            echo '<td>';
                            switch ($key) {
                                case 'database':
                                    echo ($info[1] === 'api_zwolno_icu') ? '<span class="status success">正确</span>' : '<span class="status warning">检查</span>';
                                    break;
                                case 'prefix':
                                    echo ($info[1] === 'fa_') ? '<span class="status success">正确</span>' : '<span class="status warning">检查</span>';
                                    break;
                                case 'charset':
                                    echo ($info[1] === 'utf8mb4') ? '<span class="status success">推荐</span>' : '<span class="status warning">建议utf8mb4</span>';
                                    break;
                                default:
                                    echo ($info[1] !== '未设置') ? '<span class="status success">已设置</span>' : '<span class="status error">未设置</span>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                        echo '</table>';

                        // App连接配置
                        if (isset($databaseConfig['app']) && is_array($databaseConfig['app'])) {
                            echo '<h4 style="margin-top: 30px;">App连接配置 (业务表)</h4>';
                            echo '<table class="config-table">';
                            echo '<tr><th>配置项</th><th>值</th><th>说明</th></tr>';
                            
                            $appConfigs = [
                                'type' => ['数据库类型', $databaseConfig['app']['type'] ?? '未设置'],
                                'hostname' => ['主机地址', $databaseConfig['app']['hostname'] ?? '未设置'],
                                'database' => ['数据库名', $databaseConfig['app']['database'] ?? '未设置'],
                                'username' => ['用户名', $databaseConfig['app']['username'] ?? '未设置'],
                                'password' => ['密码', isset($databaseConfig['app']['password']) ? str_repeat('*', strlen($databaseConfig['app']['password'])) : '未设置'],
                                'prefix' => ['表前缀', $databaseConfig['app']['prefix'] ?? '空'],
                                'charset' => ['字符集', $databaseConfig['app']['charset'] ?? '未设置'],
                            ];

                            foreach ($appConfigs as $key => $info) {
                                echo '<tr>';
                                echo '<td>' . $info[0] . '</td>';
                                echo '<td><code>' . ($info[1] === '' && $key === 'prefix' ? '(无前缀)' : $info[1]) . '</code></td>';
                                echo '<td>';
                                switch ($key) {
                                    case 'database':
                                        echo ($info[1] === 'api_zwolno_icu') ? '<span class="status success">正确</span>' : '<span class="status warning">检查</span>';
                                        break;
                                    case 'prefix':
                                        echo ($info[1] === '' || $info[1] === '空') ? '<span class="status success">无前缀✓</span>' : '<span class="status warning">应为空</span>';
                                        break;
                                    case 'charset':
                                        echo ($info[1] === 'utf8mb4') ? '<span class="status success">推荐</span>' : '<span class="status warning">建议utf8mb4</span>';
                                        break;
                                    default:
                                        echo ($info[1] !== '未设置') ? '<span class="status success">已设置</span>' : '<span class="status error">未设置</span>';
                                }
                                echo '</td>';
                                echo '</tr>';
                            }
                            echo '</table>';
                        } else {
                            echo '<div class="alert error">';
                            echo '<strong>❌ App连接配置缺失</strong><br>';
                            echo '请检查配置文件中是否包含 app 连接配置';
                            echo '</div>';
                        }

                    } else {
                        echo '<div class="alert error">';
                        echo '<strong>❌ 配置文件解析失败</strong><br>';
                        echo '请检查配置文件语法是否正确';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <!-- 配置对比 -->
            <div class="config-section">
                <div class="section-header">🔍 配置对比验证</div>
                <div class="section-content">
                    <?php
                    if ($databaseConfig && isset($databaseConfig['app'])) {
                        echo '<div class="alert info">';
                        echo '<strong>📊 连接配置对比</strong>';
                        echo '</div>';

                        echo '<table class="config-table">';
                        echo '<tr><th>配置项</th><th>默认连接</th><th>App连接</th><th>状态</th></tr>';

                        $compareItems = ['hostname', 'database', 'username', 'prefix', 'charset'];
                        foreach ($compareItems as $item) {
                            $defaultValue = $databaseConfig[$item] ?? '未设置';
                            $appValue = $databaseConfig['app'][$item] ?? '未设置';
                            
                            if ($item === 'prefix') {
                                $appValue = $appValue === '' ? '(无前缀)' : $appValue;
                            }
                            
                            echo '<tr>';
                            echo '<td>' . ucfirst($item) . '</td>';
                            echo '<td><code>' . $defaultValue . '</code></td>';
                            echo '<td><code>' . $appValue . '</code></td>';
                            echo '<td>';
                            
                            if ($item === 'prefix') {
                                // 前缀应该不同
                                echo ($defaultValue !== $appValue) ? '<span class="status success">正确</span>' : '<span class="status warning">需要不同</span>';
                            } else {
                                // 其他配置应该相同
                                echo ($defaultValue === $appValue) ? '<span class="status success">一致</span>' : '<span class="status warning">不一致</span>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                        echo '</table>';

                        // 总体评估
                        $isValidConfig = true;
                        $issues = [];

                        if (!isset($databaseConfig['app'])) {
                            $isValidConfig = false;
                            $issues[] = 'App连接配置缺失';
                        }

                        if (($databaseConfig['database'] ?? '') !== 'api_zwolno_icu') {
                            $isValidConfig = false;
                            $issues[] = '默认连接数据库名称不正确';
                        }

                        if (($databaseConfig['app']['database'] ?? '') !== 'api_zwolno_icu') {
                            $isValidConfig = false;
                            $issues[] = 'App连接数据库名称不正确';
                        }

                        if (($databaseConfig['prefix'] ?? '') !== 'fa_') {
                            $isValidConfig = false;
                            $issues[] = '默认连接表前缀应为 fa_';
                        }

                        if (($databaseConfig['app']['prefix'] ?? 'x') !== '') {
                            $isValidConfig = false;
                            $issues[] = 'App连接应为无前缀';
                        }

                        if ($isValidConfig) {
                            echo '<div class="alert success" style="margin-top: 20px;">';
                            echo '<strong>✅ 配置验证通过</strong><br>';
                            echo '双数据库连接配置正确，可以进行下一步测试';
                            echo '</div>';
                        } else {
                            echo '<div class="alert error" style="margin-top: 20px;">';
                            echo '<strong>❌ 配置存在问题</strong><br>';
                            echo '发现以下问题：<br>';
                            foreach ($issues as $issue) {
                                echo '• ' . $issue . '<br>';
                            }
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <!-- 环境信息 -->
            <div class="config-section">
                <div class="section-header">🌍 环境信息</div>
                <div class="section-content">
                    <table class="config-table">
                        <tr>
                            <th>项目</th>
                            <th>值</th>
                        </tr>
                        <tr>
                            <td>PHP版本</td>
                            <td><?php echo PHP_VERSION; ?></td>
                        </tr>
                        <tr>
                            <td>服务器</td>
                            <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? '未知'; ?></td>
                        </tr>
                        <tr>
                            <td>主机名</td>
                            <td><?php echo $_SERVER['SERVER_NAME'] ?? 'localhost'; ?></td>
                        </tr>
                        <tr>
                            <td>请求URI</td>
                            <td><?php echo $_SERVER['REQUEST_URI'] ?? '/'; ?></td>
                        </tr>
                        <tr>
                            <td>测试时间</td>
                            <td><?php echo date('Y-m-d H:i:s'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>