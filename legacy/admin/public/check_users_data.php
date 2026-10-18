<?php
require_once '../application/common.php';

echo "<h2>用户数据检查</h2>";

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
    
    // 获取所有用户数据
    $users = $db->table('users')->field('id,username,phone,password')->select();
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>用户名</th><th>手机号</th><th>密码状态</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>" . ($user['phone'] ? $user['phone'] : '<em style="color:red;">空</em>') . "</td>";
        echo "<td>" . ($user['password'] ? '已设置' : '<em style="color:red;">未设置</em>') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 统计信息
    $totalUsers = count($users);
    $usersWithPhone = count(array_filter($users, function($u) { return !empty($u['phone']); }));
    $usersWithoutPhone = $totalUsers - $usersWithPhone;
    
    echo "<h3>统计信息</h3>";
    echo "<ul>";
    echo "<li>总用户数: {$totalUsers}</li>";
    echo "<li>有手机号的用户: {$usersWithPhone}</li>";
    echo "<li>无手机号的用户: {$usersWithoutPhone}</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>错误: " . $e->getMessage() . "</p>";
}
?>