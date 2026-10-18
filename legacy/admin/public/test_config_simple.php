<?php
/**
 * 简单配置测试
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
    <title>简单配置测试</title>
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
            padding: 15px;
            border-radius: 4px;
            font-family: 'Consolas', monospace;
            font-size: 12px;
            margin: 10px 0;
            white-space: pre-wrap;
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 简单配置测试</h1>
        
        <!-- 直接include配置文件测试 -->
        <div>
            <h3>1. 直接加载配置文件</h3>
            <?php
            try {
                $configFile = realpath(dirname(__FILE__) . '/../application/database.php');
                echo '<div class="success">✅ 配置文件路径: ' . $configFile . '</div>';
                
                if (file_exists($configFile)) {
                    echo '<div class="success">✅ 配置文件存在</div>';
                    
                    $config = include $configFile;
                    if (is_array($config)) {
                        echo '<div class="success">✅ 配置文件返回数组</div>';
                        
                        if (isset($config['app'])) {
                            echo '<div class="success">✅ App配置存在</div>';
                            echo '<div class="code">App配置内容:' . PHP_EOL . print_r($config['app'], true) . '</div>';
                        } else {
                            echo '<div class="error">❌ App配置不存在</div>';
                            echo '<div class="code">完整配置内容:' . PHP_EOL . print_r($config, true) . '</div>';
                        }
                    } else {
                        echo '<div class="error">❌ 配置文件未返回数组</div>';
                        echo '<div class="code">返回内容: ' . var_export($config, true) . '</div>';
                    }
                } else {
                    echo '<div class="error">❌ 配置文件不存在</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 加载配置失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 语法检查 -->
        <div>
            <h3>2. PHP语法检查</h3>
            <?php
            try {
                $configFile = realpath(dirname(__FILE__) . '/../application/database.php');
                $output = [];
                $return_var = 0;
                exec("php -l " . escapeshellarg($configFile) . " 2>&1", $output, $return_var);
                
                if ($return_var === 0) {
                    echo '<div class="success">✅ 配置文件语法正确</div>';
                } else {
                    echo '<div class="error">❌ 配置文件语法错误</div>';
                    echo '<div class="code">' . implode(PHP_EOL, $output) . '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 语法检查失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 手动创建正确的配置 -->
        <div>
            <h3>3. 手动创建配置测试</h3>
            <?php
            $testConfig = [
                'type'            => 'mysql',
                'hostname'        => '127.0.0.1',
                'database'        => 'api_zwolno_icu',
                'username'        => 'api_zwolno_icu',
                'password'        => 'REPLACE_WITH_LOCAL_SECRET',
                'hostport'        => '3306',
                'charset'         => 'utf8mb4',
                'prefix'          => 'fa_',
                'app' => [
                    'type'            => 'mysql',
                    'hostname'        => '127.0.0.1',
                    'database'        => 'api_zwolno_icu',
                    'username'        => 'api_zwolno_icu',
                    'password'        => 'REPLACE_WITH_LOCAL_SECRET',
                    'hostport'        => '3306',
                    'charset'         => 'utf8mb4',
                    'prefix'          => '',
                ]
            ];
            
            echo '<div class="success">✅ 手动创建配置成功</div>';
            echo '<div class="code">测试配置内容:' . PHP_EOL . print_r($testConfig, true) . '</div>';
            
            // 写入临时配置文件
            $tempConfigFile = dirname(__FILE__) . '/../application/database_temp.php';
            $configContent = '<?php' . PHP_EOL . 'return ' . var_export($testConfig, true) . ';';
            
            if (file_put_contents($tempConfigFile, $configContent)) {
                echo '<div class="success">✅ 临时配置文件创建成功: database_temp.php</div>';
            } else {
                echo '<div class="error">❌ 临时配置文件创建失败</div>';
            }
            ?>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="debug_db_config.php" style="color: #007bff;">🔙 返回详细调试</a>
        </div>
    </div>
</body>
</html>