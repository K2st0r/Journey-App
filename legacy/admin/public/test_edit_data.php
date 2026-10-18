<?php
require_once '../application/common.php';

// 获取URL参数中的用户ID，默认为21
$userId = $_GET['id'] ?? 21;

echo "<h2>编辑页面数据测试 - 用户ID: {$userId}</h2>";

try {
    // 连接数据库
    $db = \think\Db::connect([
        'type'            => 'mysql',
        'hostname'        => '127.0.0.1', 
        'database'        => 'api_zwolno_icu',
        'username'        => 'api_zwolno_icu',
        'password'        => 'REPLACE_WITH_LOCAL_SECRET',
        'hostport'        => '3306',
        'charset'         => 'utf8mb4',
        'prefix'          => '',
    ]);
    
    // 模拟控制器中的查询方式
    $row = $db->table('users')->where('id', $userId)->find();
    
    if (!$row) {
        echo "<p style='color:red;'>用户不存在</p>";
        exit;
    }
    
    echo "<h3>1. 数据库查询结果：</h3>";
    echo "<pre>";
    print_r($row);
    echo "</pre>";
    
    echo "<h3>2. 关键字段检查：</h3>";
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>字段</th><th>值</th><th>类型</th><th>是否为空</th></tr>";
    
    $fields = ['id', 'username', 'phone', 'email', 'nickname', 'status'];
    foreach ($fields as $field) {
        $value = $row[$field] ?? 'NOT_SET';
        $type = gettype($value);
        $isEmpty = empty($value) ? '是' : '否';
        
        echo "<tr>";
        echo "<td>{$field}</td>";
        echo "<td>" . htmlspecialchars($value) . "</td>";
        echo "<td>{$type}</td>";
        echo "<td>{$isEmpty}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>3. 模板渲染测试：</h3>";
    echo "<p>模拟模板中的显示效果：</p>";
    echo "<ul>";
    echo "<li>用户名: <code>{\$row.username}</code> = <strong>" . htmlspecialchars($row['username']) . "</strong></li>";
    echo "<li>手机号: <code>{\$row.phone}</code> = <strong>" . 
         (empty($row['phone']) ? '<em style="color:red;">空值</em>' : htmlspecialchars($row['phone'])) . 
         "</strong></li>";
    echo "<li>邮箱: <code>{\$row.email}</code> = <strong>" . htmlspecialchars($row['email']) . "</strong></li>";
    echo "</ul>";
    
    // 测试htmlentities过滤器
    echo "<h3>4. htmlentities过滤器测试：</h3>";
    echo "<ul>";
    echo "<li>用户名: <code>{\$row.username|htmlentities}</code> = <strong>" . htmlentities($row['username']) . "</strong></li>";
    echo "<li>手机号: <code>{\$row.phone|htmlentities}</code> = <strong>" . 
         htmlentities($row['phone']) . 
         "</strong></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>错误: " . $e->getMessage() . "</p>";
}

echo "<hr><p><small>测试其他用户ID，在URL后加 ?id=用户ID，如：test_edit_data.php?id=22</small></p>";
?>