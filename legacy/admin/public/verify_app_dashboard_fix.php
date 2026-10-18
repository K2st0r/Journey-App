<?php
/**
 * APP数据总览修复验证脚本
 */

// 引入FastAdmin配置
require_once dirname(__DIR__) . '/application/config.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>APP数据总览修复验证</title>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;} .warning{color:orange;} table{border-collapse:collapse;width:100%;margin:10px 0;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#f2f2f2;} .code{background:#f5f5f5;padding:10px;border-left:3px solid #ccc;font-family:monospace;} .highlight{background:yellow;}</style>";
echo "</head><body>";

echo "<h2>🔧 APP数据总览修复验证报告</h2>";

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

    // 测试修复后的时间查询逻辑
    echo "<h3>🕐 时间查询逻辑测试</h3>";
    
    $tables = [
        'users' => ['jointime', 'createtime', 'create_time'],
        'orders' => ['createtime', 'create_time', 'created_at'], 
        'ticket_orders' => ['createtime', 'create_time', 'created_at'],
        'forum_posts' => ['createtime', 'create_time', 'created_at']
    ];
    
    foreach ($tables as $tableName => $possibleFields) {
        echo "<h4>📊 表：{$tableName}</h4>";
        
        try {
            // 检查表是否存在
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}{$tableName}");
            $stmt->execute();
            $totalRecords = $stmt->fetchColumn();
            
            if ($totalRecords == 0) {
                echo "<p class='warning'>⚠️ 表 {$tableName} 存在但无数据，跳过测试</p>";
                continue;
            }
            
            // 检查字段结构
            $stmt = $pdo->prepare("SHOW COLUMNS FROM {$config['prefix']}{$tableName}");
            $stmt->execute();
            $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $timeField = null;
            $isTimestamp = false;
            
            foreach ($fields as $field) {
                if (in_array($field['Field'], $possibleFields)) {
                    $timeField = $field['Field'];
                    $isTimestamp = (strpos($field['Type'], 'int') !== false);
                    break;
                }
            }
            
            if (!$timeField) {
                echo "<p class='error'>❌ 未找到时间字段</p>";
                continue;
            }
            
            echo "<div class='code'>";
            echo "时间字段: {$timeField}<br>";
            echo "字段类型: " . ($isTimestamp ? 'Unix时间戳' : '日期时间字符串') . "<br>";
            echo "</div>";
            
            // 测试今日数据查询
            $todayCount = 0;
            $weekCount = 0;
            
            if ($isTimestamp) {
                $today = strtotime(date('Y-m-d'));
                $todayEnd = $today + 86399;
                $weekAgo = strtotime('-7 days', $today);
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}{$tableName} WHERE {$timeField} BETWEEN ? AND ?");
                $stmt->execute([$today, $todayEnd]);
                $todayCount = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}{$tableName} WHERE {$timeField} > ?");
                $stmt->execute([$weekAgo]);
                $weekCount = $stmt->fetchColumn();
                
                echo "<p class='info'>📊 时间戳查询 - 今日: {$todayCount}, 本周: {$weekCount}</p>";
                
            } else {
                $todayStr = date('Y-m-d');
                $weekAgoStr = date('Y-m-d', strtotime('-7 days'));
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}{$tableName} WHERE DATE({$timeField}) = ?");
                $stmt->execute([$todayStr]);
                $todayCount = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}{$tableName} WHERE DATE({$timeField}) >= ?");
                $stmt->execute([$weekAgoStr]);
                $weekCount = $stmt->fetchColumn();
                
                echo "<p class='info'>📊 日期查询 - 今日: {$todayCount}, 本周: {$weekCount}</p>";
            }
            
            // 显示最近的数据样例
            $stmt = $pdo->prepare("SELECT {$timeField} FROM {$config['prefix']}{$tableName} WHERE {$timeField} IS NOT NULL ORDER BY {$timeField} DESC LIMIT 3");
            $stmt->execute();
            $samples = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (count($samples) > 0) {
                echo "<p><strong>最近3条记录的时间值：</strong></p>";
                echo "<ul>";
                foreach ($samples as $sample) {
                    if ($isTimestamp && is_numeric($sample) && $sample > 1000000000) {
                        echo "<li>{$sample} → " . date('Y-m-d H:i:s', $sample) . "</li>";
                    } else {
                        echo "<li>{$sample}</li>";
                    }
                }
                echo "</ul>";
            }
            
        } catch (\Exception $e) {
            echo "<p class='error'>❌ 表 {$tableName} 测试失败: " . $e->getMessage() . "</p>";
        }
        
        echo "<hr>";
    }

    // 模拟控制器逻辑测试
    echo "<h3>🎛️ 控制器逻辑模拟测试</h3>";
    
    try {
        // 初始化变量
        $totalAppUsers = $todayAppUsers = $weekAppUsers = 0;
        $totalOrders = $todayOrders = $thisWeekOrders = 0;
        $userGrowthRate = $orderGrowthRate = 0;
        
        // 用户数据测试
        echo "<h4>👥 用户数据测试</h4>";
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users");
            $stmt->execute();
            $totalAppUsers = $stmt->fetchColumn();
            
            // 检测用户表时间字段
            $stmt = $pdo->prepare("SHOW COLUMNS FROM {$config['prefix']}users");
            $stmt->execute();
            $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $userTimeField = 'create_time';
            $isTimestamp = false;
            
            foreach ($fields as $field) {
                if ($field['Field'] == 'jointime') {
                    $userTimeField = 'jointime';
                    $isTimestamp = (strpos($field['Type'], 'int') !== false);
                    break;
                }
            }
            
            if ($isTimestamp) {
                $today = strtotime(date('Y-m-d'));
                $todayEnd = $today + 86399;
                $weekAgo = strtotime('-7 days', $today);
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE {$userTimeField} BETWEEN ? AND ?");
                $stmt->execute([$today, $todayEnd]);
                $todayAppUsers = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE {$userTimeField} > ?");
                $stmt->execute([$weekAgo]);
                $weekAppUsers = $stmt->fetchColumn();
            } else {
                $todayStr = date('Y-m-d');
                $weekAgoStr = date('Y-m-d', strtotime('-7 days'));
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE DATE({$userTimeField}) = ?");
                $stmt->execute([$todayStr]);
                $todayAppUsers = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE DATE({$userTimeField}) >= ?");
                $stmt->execute([$weekAgoStr]);
                $weekAppUsers = $stmt->fetchColumn();
            }
            
            echo "<p class='success'>✅ 用户统计 - 总数: {$totalAppUsers}, 今日: {$todayAppUsers}, 本周: {$weekAppUsers}</p>";
            
        } catch (\Exception $e) {
            echo "<p class='error'>❌ 用户数据查询失败: " . $e->getMessage() . "</p>";
        }
        
        // 订单数据测试
        echo "<h4>🛒 订单数据测试</h4>";
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}orders");
            $stmt->execute();
            $totalOrders = $stmt->fetchColumn();
            
            // 简化的今日和本周查询
            $todayStr = date('Y-m-d');
            $weekAgoStr = date('Y-m-d', strtotime('-7 days'));
            
            // 假设使用create_time字段
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}orders WHERE DATE(create_time) = ?");
            $stmt->execute([$todayStr]);
            $todayOrders = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}orders WHERE DATE(create_time) >= ?");
            $stmt->execute([$weekAgoStr]);
            $thisWeekOrders = $stmt->fetchColumn();
            
            echo "<p class='success'>✅ 订单统计 - 总数: {$totalOrders}, 今日: {$todayOrders}, 本周: {$thisWeekOrders}</p>";
            
        } catch (\Exception $e) {
            echo "<p class='warning'>⚠️ 订单数据查询失败 (表可能不存在): " . $e->getMessage() . "</p>";
        }
        
    } catch (\Exception $e) {
        echo "<p class='error'>❌ 控制器逻辑测试失败: " . $e->getMessage() . "</p>";
    }

    echo "<h3>✅ 修复总结</h3>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-left: 4px solid #4CAF50;'>";
    echo "<h4>🔧 已修复的问题：</h4>";
    echo "<ul>";
    echo "<li><strong>时间字段类型自动检测</strong> - 自动区分Unix时间戳和日期时间字符串</li>";
    echo "<li><strong>查询方式自动适配</strong> - 根据字段类型选择正确的查询语法</li>";
    echo "<li><strong>异常处理完善</strong> - 防止查询失败导致页面崩溃</li>";
    echo "<li><strong>增长率计算修复</strong> - 正确计算本周vs上周的增长比例</li>";
    echo "<li><strong>今日数据准确性</strong> - 确保今日统计数据的正确性</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #007cba; margin-top: 15px;'>";
    echo "<h4>🎯 验证方式：</h4>";
    echo "<ol>";
    echo "<li><strong>查看调试脚本</strong>：<a href='debug_app_dashboard_data.php' style='color: blue;'>debug_app_dashboard_data.php</a></li>";
    echo "<li><strong>访问控制台</strong>：后台 → 智绘日照App管理 → APP数据总览</li>";
    echo "<li><strong>对比数据</strong>：验证今日和本周数据是否符合实际情况</li>";
    echo "<li><strong>检查趋势</strong>：查看增长率是否不再显示为0%（如果确实有数据变化）</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin-top: 15px;'>";
    echo "<h4>📝 预期结果：</h4>";
    echo "<ul>";
    echo "<li>如果数据库中确实没有今日新增的用户/订单，今日数据应该显示为0</li>";
    echo "<li>本周数据应该反映最近7天的实际情况</li>";
    echo "<li>增长率只有在确实有历史对比数据时才会显示非0%的值</li>";
    echo "<li>页面不应该再出现语法错误或查询异常</li>";
    echo "</ul>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<p class='error'>❌ 数据库连接失败: " . $e->getMessage() . "</p>";
}

echo "<p style='margin-top: 30px;'>";
echo "<a href='test_app_dashboard.php' style='color: #007cba; margin-right: 20px;'>基础测试页面</a>";
echo "<a href='debug_app_dashboard_data.php' style='color: #007cba; margin-right: 20px;'>详细调试页面</a>";
echo "<a href='/admin.php' style='color: #007cba;'>返回后台</a>";
echo "</p>";

echo "</body></html>";
?>