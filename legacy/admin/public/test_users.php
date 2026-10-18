<?php
/**
 * 用户管理测试页面
 * 直接测试控制器访问
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 引入ThinkPHP框架
define('APP_PATH', realpath(dirname(__FILE__) . '/../application/') . '/');
define('ROOT_PATH', realpath(APP_PATH . '../') . '/');

// 只引入基础文件，不启动应用
require ROOT_PATH . 'thinkphp/base.php';

// 手动注册自动加载
\think\Loader::addNamespace('app', APP_PATH);

// 初始化配置
\think\Config::set(include APP_PATH . 'config.php');
\think\Config::set(include APP_PATH . 'database.php', 'database');

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户管理测试</title>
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
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
        }
        .success {
            background: #e8f5e8;
            border-color: #4caf50;
            color: #2e7d32;
        }
        .error {
            background: #ffebee;
            border-color: #f44336;
            color: #c62828;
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
        <h1>🧪 用户管理控制器测试</h1>
        
        <!-- 测试控制器类是否存在 -->
        <div class="test-section">
            <h3>1. 控制器类测试</h3>
            <?php
            try {
                if (class_exists('app\admin\controller\app\Users')) {
                    echo '<div class="success">✅ Users控制器类存在</div>';
                } else {
                    echo '<div class="error">❌ Users控制器类不存在</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 控制器类检查失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 测试模型类是否存在 -->
        <div class="test-section">
            <h3>2. 模型类测试</h3>
            <?php
            try {
                if (class_exists('app\admin\model\app\Users')) {
                    echo '<div class="success">✅ Users模型类存在</div>';
                } else {
                    echo '<div class="error">❌ Users模型类不存在</div>';
                }
                
                if (class_exists('app\admin\model\app\BaseApp')) {
                    echo '<div class="success">✅ BaseApp基类存在</div>';
                } else {
                    echo '<div class="error">❌ BaseApp基类不存在</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 模型类检查失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 测试数据库连接 -->
        <div class="test-section">
            <h3>3. 数据库连接测试</h3>
            <?php
            try {
                $db = \think\Db::connect('app');
                echo '<div class="success">✅ App数据库连接成功</div>';
                
                // 测试查询
                $tables = $db->query("SHOW TABLES");
                echo '<div class="success">✅ 数据库查询成功，发现 ' . count($tables) . ' 个表</div>';
                
            } catch (Exception $e) {
                echo '<div class="error">❌ 数据库连接失败: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
        
        <!-- 测试控制器实例化 -->
        <div class="test-section">
            <h3>4. 控制器实例化测试</h3>
            <?php
            try {
                // 模拟请求环境
                $_SERVER['REQUEST_METHOD'] = 'GET';
                $_SERVER['REQUEST_URI'] = '/app/users/index';
                
                $controller = new \app\admin\controller\app\Users();
                echo '<div class="success">✅ Users控制器实例化成功</div>';
                
            } catch (Exception $e) {
                echo '<div class="error">❌ 控制器实例化失败: ' . $e->getMessage() . '</div>';
                echo '<div class="code">错误详情: ' . $e->getFile() . ':' . $e->getLine() . '</div>';
            } catch (Error $e) {
                echo '<div class="error">❌ 控制器实例化致命错误: ' . $e->getMessage() . '</div>';
                echo '<div class="code">错误详情: ' . $e->getFile() . ':' . $e->getLine() . '</div>';
            }
            ?>
        </div>
        
        <!-- 测试视图文件 -->
        <div class="test-section">
            <h3>5. 视图文件测试</h3>
            <?php
            $viewFile = APP_PATH . 'admin/view/app/users/index.html';
            if (file_exists($viewFile)) {
                echo '<div class="success">✅ 视图文件存在</div>';
                echo '<div class="code">路径: ' . $viewFile . '</div>';
            } else {
                echo '<div class="error">❌ 视图文件不存在</div>';
                echo '<div class="code">预期路径: ' . $viewFile . '</div>';
            }
            ?>
        </div>
        
        <!-- 查看日志 -->
        <div class="test-section">
            <h3>6. 错误日志</h3>
            <a href="view_logs.php" target="_blank" style="color: #007bff;">📋 查看详细错误日志</a>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="../test/" style="color: #007bff;">🔙 返回测试中心</a>
        </div>
    </div>
</body>
</html>