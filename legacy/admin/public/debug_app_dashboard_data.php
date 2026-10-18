<?php
/**
 * APP数据总览调试脚本 - 检查实际数据情况
 */

// 引入FastAdmin配置
require_once dirname(__DIR__) . '/application/config.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>APP数据总览调试</title>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;} table{border-collapse:collapse;width:100%;margin:10px 0;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#f2f2f2;} .code{background:#f5f5f5;padding:10px;border-left:3px solid #ccc;font-family:monospace;}</style>";
echo "</head><body>";

echo "<h2>🔍 APP数据总览调试分析</h2>";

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

    // 检查用户表数据
    echo "<h3>👥 用户表分析</h3>";
    try {
        // 检查表结构
        $stmt = $pdo->prepare("SHOW COLUMNS FROM {$config['prefix']}users");
        $stmt->execute();
        $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>表结构：</h4>";
        echo "<table>";
        echo "<tr><th>字段名</th><th>类型</th><th>默认值</th></tr>";
        
        $timeFields = [];
        foreach ($fields as $field) {
            if (in_array($field['Field'], ['create_time', 'createtime', 'jointime', 'created_at'])) {
                $timeFields[] = $field;
                echo "<tr style='background:#e8f5e8;'>";
            } else {
                echo "<tr>";
            }
            echo "<td>{$field['Field']}</td>";
            echo "<td>{$field['Type']}</td>";
            echo "<td>{$field['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // 检查实际数据
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM {$config['prefix']}users");
        $stmt->execute();
        $userCount = $stmt->fetchColumn();
        echo "<p class='info'>📊 用户总数: {$userCount}</p>";
        
        if ($userCount > 0) {
            // 检查最近的用户数据
            foreach ($timeFields as $timeField) {
                $fieldName = $timeField['Field'];
                echo "<h5>时间字段：{$fieldName} ({$timeField['Type']})</h5>";
                
                try {
                    $stmt = $pdo->prepare("SELECT {$fieldName}, COUNT(*) as cnt FROM {$config['prefix']}users WHERE {$fieldName} IS NOT NULL GROUP BY {$fieldName} ORDER BY {$fieldName} DESC LIMIT 5");
                    $stmt->execute();
                    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo "<table>";
                    echo "<tr><th>时间值</th><th>记录数</th><th>解析结果</th></tr>";
                    foreach ($samples as $sample) {
                        $timeValue = $sample[$fieldName];
                        $count = $sample['cnt'];
                        
                        // 尝试解析时间
                        $parsedTime = '';
                        if (is_numeric($timeValue) && $timeValue > 1000000000) {
                            // Unix时间戳
                            $parsedTime = date('Y-m-d H:i:s', $timeValue) . ' (Unix时间戳)';
                        } else if (strtotime($timeValue)) {
                            // 日期时间字符串
                            $parsedTime = date('Y-m-d H:i:s', strtotime($timeValue)) . ' (日期字符串)';
                        } else {
                            $parsedTime = '无法解析';
                        }
                        
                        echo "<tr>";
                        echo "<td>{$timeValue}</td>";
                        echo "<td>{$count}</td>";
                        echo "<td>{$parsedTime}</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    // 测试时间查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    $weekAgo = strtotime('-7 days', $today);
                    
                    echo "<div class='code'>";
                    echo "时间查询测试：<br>";
                    echo "今天开始: {$today} (" . date('Y-m-d H:i:s', $today) . ")<br>";
                    echo "今天结束: {$todayEnd} (" . date('Y-m-d H:i:s', $todayEnd) . ")<br>";
                    echo "7天前: {$weekAgo} (" . date('Y-m-d H:i:s', $weekAgo) . ")<br>";
                    echo "</div>";
                    
                    // 测试今日数据
                    if (strpos($timeField['Type'], 'int') !== false || strpos($timeField['Type'], 'bigint') !== false) {
                        // Unix时间戳查询
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE {$fieldName} BETWEEN ? AND ?");
                        $stmt->execute([$today, $todayEnd]);
                        $todayCount = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE {$fieldName} > ?");
                        $stmt->execute([$weekAgo]);
                        $weekCount = $stmt->fetchColumn();
                        
                        echo "<p class='info'>📊 今日新增用户: {$todayCount}</p>";
                        echo "<p class='info'>📊 本周新增用户: {$weekCount}</p>";
                    } else {
                        // 日期时间字符串查询
                        $todayStr = date('Y-m-d');
                        $weekAgoStr = date('Y-m-d', $weekAgo);
                        
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE DATE({$fieldName}) = ?");
                        $stmt->execute([$todayStr]);
                        $todayCount = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}users WHERE {$fieldName} >= ?");
                        $stmt->execute([$weekAgoStr]);
                        $weekCount = $stmt->fetchColumn();
                        
                        echo "<p class='info'>📊 今日新增用户: {$todayCount}</p>";
                        echo "<p class='info'>📊 本周新增用户: {$weekCount}</p>";
                    }
                    
                } catch (\Exception $e) {
                    echo "<p class='error'>❌ 查询失败: " . $e->getMessage() . "</p>";
                }
            }
        }
        
    } catch (\Exception $e) {
        echo "<p class='error'>❌ 用户表分析失败: " . $e->getMessage() . "</p>";
    }

    // 检查订单表数据
    echo "<h3>🛒 订单表分析</h3>";
    try {
        // 检查表结构
        $stmt = $pdo->prepare("SHOW COLUMNS FROM {$config['prefix']}orders");
        $stmt->execute();
        $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>表结构：</h4>";
        echo "<table>";
        echo "<tr><th>字段名</th><th>类型</th><th>默认值</th></tr>";
        
        $timeFields = [];
        foreach ($fields as $field) {
            if (in_array($field['Field'], ['create_time', 'createtime', 'created_at'])) {
                $timeFields[] = $field;
                echo "<tr style='background:#e8f5e8;'>";
            } else {
                echo "<tr>";
            }
            echo "<td>{$field['Field']}</td>";
            echo "<td>{$field['Type']}</td>";
            echo "<td>{$field['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // 检查实际数据
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM {$config['prefix']}orders");
        $stmt->execute();
        $orderCount = $stmt->fetchColumn();
        echo "<p class='info'>📊 订单总数: {$orderCount}</p>";
        
        if ($orderCount > 0 && count($timeFields) > 0) {
            $timeField = $timeFields[0]; // 使用第一个时间字段
            $fieldName = $timeField['Field'];
            
            // 检查最近的订单数据
            echo "<h5>时间字段：{$fieldName} ({$timeField['Type']})</h5>";
            
            try {
                $stmt = $pdo->prepare("SELECT {$fieldName}, COUNT(*) as cnt FROM {$config['prefix']}orders WHERE {$fieldName} IS NOT NULL GROUP BY {$fieldName} ORDER BY {$fieldName} DESC LIMIT 5");
                $stmt->execute();
                $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "<table>";
                echo "<tr><th>时间值</th><th>记录数</th><th>解析结果</th></tr>";
                foreach ($samples as $sample) {
                    $timeValue = $sample[$fieldName];
                    $count = $sample['cnt'];
                    
                    // 尝试解析时间
                    $parsedTime = '';
                    if (is_numeric($timeValue) && $timeValue > 1000000000) {
                        // Unix时间戳
                        $parsedTime = date('Y-m-d H:i:s', $timeValue) . ' (Unix时间戳)';
                    } else if (strtotime($timeValue)) {
                        // 日期时间字符串
                        $parsedTime = date('Y-m-d H:i:s', strtotime($timeValue)) . ' (日期字符串)';
                    } else {
                        $parsedTime = '无法解析';
                    }
                    
                    echo "<tr>";
                    echo "<td>{$timeValue}</td>";
                    echo "<td>{$count}</td>";
                    echo "<td>{$parsedTime}</td>";
                    echo "</tr>";
                }
                echo "</table>";
                
            } catch (\Exception $e) {
                echo "<p class='error'>❌ 查询失败: " . $e->getMessage() . "</p>";
            }
        }
        
    } catch (\Exception $e) {
        echo "<p class='error'>❌ 订单表不存在或查询失败: " . $e->getMessage() . "</p>";
    }

    echo "<h3>💡 建议修复方案</h3>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #007cba;'>";
    echo "<p><strong>根据以上分析，需要修复以下问题：</strong></p>";
    echo "<ul>";
    echo "<li>根据字段类型选择正确的时间查询方式</li>";
    echo "<li>Unix时间戳字段使用数字比较</li>";
    echo "<li>日期时间字符串字段使用DATE()函数</li>";
    echo "<li>添加调试日志验证查询结果</li>";
    echo "</ul>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<p class='error'>❌ 数据库连接失败: " . $e->getMessage() . "</p>";
}

echo "<p style='margin-top: 30px;'><a href='test_app_dashboard.php' style='color: #007cba;'>返回测试页面</a></p>";
echo "</body></html>";
?>