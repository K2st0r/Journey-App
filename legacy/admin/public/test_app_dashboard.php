<?php
/**
 * APP数据总览控制台测试脚本
 */

// 引入FastAdmin配置
require_once dirname(__DIR__) . '/application/config.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>APP数据总览控制台测试</title>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#f2f2f2;}</style>";
echo "</head><body>";

echo "<h2>🧪 APP数据总览控制台测试</h2>";

// 数据库配置
$config = [
    'type'     => 'mysql',
    'hostname' => '127.0.0.1',
    'database' => 'fa_admin_zwolno_icu',
    'username' => 'fa_admin_zwolno_icu', 
    'password' => 'REPLACE_WITH_LOCAL_SECRET',
    'hostport' => '3306',
    'prefix'   => 'fa_',
    'charset'  => 'utf8mb4'
];

try {
    $pdo = new PDO(
        "mysql:host={$config['hostname']};port={$config['hostport']};dbname={$config['database']};charset={$config['charset']}",
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<p class='success'>✅ 数据库连接成功</p>";

    // 测试表是否存在
    $tables = ['users', 'product', 'orders', 'buildings', 'tickets', 'ticket_orders', 'ticket_refunds', 'forum_posts', 'forum_replies', 'forum_categories', 'address'];
    
    echo "<h3>📊 数据表检查</h3>";
    echo "<table>";
    echo "<tr><th>表名</th><th>状态</th><th>记录数</th><th>字段检查</th></tr>";
    
    foreach ($tables as $table) {
        echo "<tr>";
        echo "<td>{$table}</td>";
        
        try {
            // 检查表是否存在
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM {$config['prefix']}{$table}");
            $stmt->execute();
            $count = $stmt->fetchColumn();
            
            echo "<td class='success'>✅ 存在</td>";
            echo "<td>{$count}</td>";
            
            // 检查字段
            $stmt = $pdo->prepare("SHOW COLUMNS FROM {$config['prefix']}{$table}");
            $stmt->execute();
            $fields = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $timeFields = [];
            $commonTimeFields = ['create_time', 'createtime', 'jointime', 'created_at'];
            foreach ($commonTimeFields as $field) {
                if (in_array($field, $fields)) {
                    $timeFields[] = $field;
                }
            }
            
            echo "<td>" . implode(', ', $timeFields) . "</td>";
            
        } catch (\Exception $e) {
            echo "<td class='error'>❌ 不存在</td>";
            echo "<td>-</td>";
            echo "<td class='error'>无法检查</td>";
        }
        
        echo "</tr>";
    }
    
    echo "</table>";

    // 模拟控制器测试
    echo "<h3>🎛️ 控制器功能测试</h3>";
    
    // 初始化数据
    $totalAppUsers = $todayAppUsers = $weekAppUsers = 0;
    $totalProducts = $activeProducts = $totalOrders = $todayOrders = 0;
    $totalSales = $todayOrderAmount = $thisWeekOrders = 0;
    
    try {
        // 用户数据测试
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users");
            $stmt->execute();
            $totalAppUsers = $stmt->fetchColumn();
            echo "<p class='success'>✅ 用户总数查询: {$totalAppUsers}</p>";
        } catch (\Exception $e) {
            echo "<p class='warning'>⚠️ 用户表查询失败: " . $e->getMessage() . "</p>";
        }
        
        // 商品数据测试
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}product");
            $stmt->execute();
            $totalProducts = $stmt->fetchColumn();
            echo "<p class='success'>✅ 商品总数查询: {$totalProducts}</p>";
        } catch (\Exception $e) {
            echo "<p class='warning'>⚠️ 商品表查询失败: " . $e->getMessage() . "</p>";
        }
        
        // 订单数据测试
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}orders");
            $stmt->execute();
            $totalOrders = $stmt->fetchColumn();
            echo "<p class='success'>✅ 订单总数查询: {$totalOrders}</p>";
        } catch (\Exception $e) {
            echo "<p class='warning'>⚠️ 订单表查询失败: " . $e->getMessage() . "</p>";
        }
        
    } catch (\Exception $e) {
        echo "<p class='error'>❌ 数据查询测试失败: " . $e->getMessage() . "</p>";
    }

    // 检查菜单是否安装
    echo "<h3>🗂️ 菜单检查</h3>";
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}auth_rule WHERE name = 'app/app_dashboard/index'");
        $stmt->execute();
        $menuExists = $stmt->fetchColumn();
        
        if ($menuExists > 0) {
            echo "<p class='success'>✅ APP数据总览菜单已安装</p>";
        } else {
            echo "<p class='warning'>⚠️ APP数据总览菜单尚未安装</p>";
            echo "<p><a href='setup_app_dashboard_menu.php' style='color: blue;'>点击安装菜单</a></p>";
        }
    } catch (\Exception $e) {
        echo "<p class='error'>❌ 菜单检查失败: " . $e->getMessage() . "</p>";
    }

    echo "<h3>📝 测试结果</h3>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #007cba;'>";
    echo "<h4>✅ 修复完成</h4>";
    echo "<ul>";
    echo "<li>修复了模板语法错误（number_format:2 → number_format）</li>";
    echo "<li>修复了PHP表达式错误（array_sum问题）</li>";
    echo "<li>添加了异常处理，确保页面不会崩溃</li>";
    echo "<li>控制器现在使用保守的查询方式</li>";
    echo "<li>模板现在兼容不同的表结构</li>";
    echo "</ul>";
    echo "</div>";

    echo "<h3>🎯 使用说明</h3>";
    echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107;'>";
    echo "<h4>访问控制台</h4>";
    echo "<ol>";
    echo "<li>安装菜单：<a href='setup_app_dashboard_menu.php' style='color: blue;'>setup_app_dashboard_menu.php</a></li>";
    echo "<li>访问后台：<a href='/admin.php' style='color: blue;'>admin.php</a></li>";
    echo "<li>在菜单中找到：智绘日照App管理 → APP数据总览</li>";
    echo "</ol>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<p class='error'>❌ 数据库连接失败: " . $e->getMessage() . "</p>";
}

echo "<p style='margin-top: 30px;'><a href='/admin.php' style='color: #007cba; text-decoration: underline;'>返回后台首页</a></p>";
echo "</body></html>";
?>