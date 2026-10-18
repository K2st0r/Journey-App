<?php
/**
 * 调试数据库配置加载
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入ThinkPHP框架
define('APP_PATH', realpath(dirname(__FILE__) . '/../application/') . '/');
define('ROOT_PATH', realpath(APP_PATH . '../') . '/');

require ROOT_PATH . 'thinkphp/base.php';

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库配置调试</title>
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
        .code {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            font-family: 'Consolas', monospace;
            font-size: 12px;
            margin: 10px 0;
            white-space: pre-wrap;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 数据库配置调试</h1>
        
        <!-- 检查配置文件内容 -->
        <div>
            <h3>1. 数据库配置文件内容</h3>
            <?php
            try {
                $dbConfigFile = APP_PATH . 'database.php';
                if (file_exists($dbConfigFile)) {
                    echo '<div class="success">✅ 配置文件存在: ' . $dbConfigFile . '</div>';
                    $dbConfig = include $dbConfigFile;
                    echo '<div class="code">' . print_r($dbConfig, true) . '</div>';
                } else {
                    echo '<div class="error">❌ 配置文件不存在: ' . $dbConfigFile . '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 读取配置文件失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 检查ThinkPHP配置 -->
        <div>
            <h3>2. ThinkPHP当前数据库配置</h3>
            <?php
            try {
                // 获取当前配置
                $currentConfig = \think\Config::get('database');
                if ($currentConfig) {
                    echo '<div class="success">✅ ThinkPHP数据库配置已加载</div>';
                    echo '<div class="code">' . print_r($currentConfig, true) . '</div>';
                } else {
                    echo '<div class="error">❌ ThinkPHP数据库配置未加载</div>';
                    
                    // 尝试手动加载
                    \think\Config::load(APP_PATH . 'database.php', 'database');
                    $reloadedConfig = \think\Config::get('database');
                    if ($reloadedConfig) {
                        echo '<div class="success">✅ 手动加载配置成功</div>';
                        echo '<div class="code">' . print_r($reloadedConfig, true) . '</div>';
                    } else {
                        echo '<div class="error">❌ 手动加载配置也失败</div>';
                    }
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 检查ThinkPHP配置失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 检查连接配置 -->
        <div>
            <h3>3. App连接配置检查</h3>
            <?php
            try {
                $dbConfig = \think\Config::get('database');
                if (isset($dbConfig['app'])) {
                    echo '<div class="success">✅ App连接配置存在</div>';
                    $appConfig = $dbConfig['app'];
                    echo '<div class="code">App配置详情:' . PHP_EOL . print_r($appConfig, true) . '</div>';
                    
                    // 检查必要字段
                    $required = ['type', 'hostname', 'database', 'username', 'password'];
                    foreach ($required as $field) {
                        if (isset($appConfig[$field]) && !empty($appConfig[$field])) {
                            echo '<div class="success">✅ ' . $field . ': ' . $appConfig[$field] . '</div>';
                        } else {
                            echo '<div class="error">❌ ' . $field . ': 缺失或为空</div>';
                        }
                    }
                } else {
                    echo '<div class="error">❌ App连接配置不存在</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 检查App连接配置失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 尝试连接测试 -->
        <div>
            <h3>4. 连接测试</h3>
            <?php
            try {
                echo '<div>尝试获取App数据库连接...</div>';
                $db = \think\Db::connect('app');
                echo '<div class="success">✅ 连接对象创建成功</div>';
                
                $result = $db->query('SELECT 1 as test');
                echo '<div class="success">✅ 查询测试成功</div>';
                
            } catch (Exception $e) {
                echo '<div class="error">❌ 连接测试失败: ' . $e->getMessage() . '</div>';
                echo '<div class="error">错误位置: ' . $e->getFile() . ':' . $e->getLine() . '</div>';
            }
            ?>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="test_users.php" style="color: #007bff;">🔙 返回控制器测试</a>
        </div>
    </div>
</body>
</html>