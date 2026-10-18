<?php
/**
 * 购物车测试状态检查页面
 * 快速诊断测试环境是否准备就绪
 */

// 定义常量
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'api_zwolno_icu');
    define('DB_USER', 'api_zwolno_icu');
    define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');
}

header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html>
<html>
<head>
    <title>购物车测试状态检查</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; padding: 10px; background: #e8f5e9; margin: 10px 0; border-radius: 4px; }
        .error { color: red; padding: 10px; background: #ffebee; margin: 10px 0; border-radius: 4px; }
        .warning { color: orange; padding: 10px; background: #fff3e0; margin: 10px 0; border-radius: 4px; }
        .info { color: blue; padding: 10px; background: #e3f2fd; margin: 10px 0; border-radius: 4px; }
        .status-item { margin: 15px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .action-btn { 
            display: inline-block; 
            padding: 8px 15px; 
            background: #4CAF50; 
            color: white; 
            text-decoration: none; 
            border-radius: 4px; 
            margin: 5px; 
        }
        .action-btn.danger { background: #f44336; }
        .action-btn.warning { background: #ff9800; }
        .action-btn.primary { background: #2196F3; }
    </style>
</head>
<body>
    <h1>购物车测试状态检查</h1>';

// 测试数据库连接
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    echo '<div class="error">❌ 数据库连接失败: ' . mysqli_connect_error() . '</div>';
    exit;
}

echo '<div class="success">✅ 数据库连接成功!</div>';

$allGood = true;

// 检查1: cart表是否存在
echo '<div class="status-item">';
echo '<h3>1. 购物车表检查</h3>';
$result = mysqli_query($conn, "SHOW TABLES LIKE 'cart'");
if (mysqli_num_rows($result) > 0) {
    echo '<div class="success">✅ cart表已存在</div>';
    
    // 检查表结构
    $structureResult = mysqli_query($conn, "DESCRIBE cart");
    $fields = [];
    while ($row = mysqli_fetch_assoc($structureResult)) {
        $fields[] = $row['Field'];
    }
    
    $requiredFields = ['id', 'user_id', 'product_id', 'quantity', 'selected', 'create_time', 'update_time'];
    $missingFields = array_diff($requiredFields, $fields);
    
    if (empty($missingFields)) {
        echo '<div class="success">✅ 表结构完整</div>';
    } else {
        echo '<div class="error">❌ 缺少字段: ' . implode(', ', $missingFields) . '</div>';
        $allGood = false;
    }
} else {
    echo '<div class="error">❌ cart表不存在</div>';
    echo '<a href="test-cart.php?action=create_table" class="action-btn primary">创建购物车表</a>';
    $allGood = false;
}
echo '</div>';

// 检查2: 测试用户是否存在
echo '<div class="status-item">';
echo '<h3>2. 测试用户检查</h3>';
$userResult = mysqli_query($conn, "SELECT id, username, phone FROM users WHERE phone = '13800138000' LIMIT 1");
if ($userResult && mysqli_num_rows($userResult) > 0) {
    $user = mysqli_fetch_assoc($userResult);
    echo '<div class="success">✅ 测试用户已存在</div>';
    echo '<div class="info">用户信息: ID=' . $user['id'] . ', 用户名=' . $user['username'] . ', 手机=' . $user['phone'] . '</div>';
} else {
    echo '<div class="error">❌ 测试用户不存在 (手机号: 13800138000)</div>';
    echo '<a href="test-cart.php?action=add_test_data" class="action-btn warning">添加测试数据</a>';
    $allGood = false;
}
echo '</div>';

// 检查3: 商品数据是否存在
echo '<div class="status-item">';
echo '<h3>3. 商品数据检查</h3>';
$productResult = mysqli_query($conn, "SELECT COUNT(*) as count FROM product WHERE status = 1");
if ($productResult) {
    $productCount = mysqli_fetch_assoc($productResult)['count'];
    if ($productCount > 0) {
        echo '<div class="success">✅ 有可用商品数据</div>';
        echo '<div class="info">可用商品数量: ' . $productCount . '</div>';
        
        // 显示一些示例商品
        $sampleResult = mysqli_query($conn, "SELECT id, name, price FROM product WHERE status = 1 LIMIT 3");
        echo '<div class="info">示例商品:</div>';
        while ($product = mysqli_fetch_assoc($sampleResult)) {
            echo '<div style="margin-left: 20px;">- ID:' . $product['id'] . ', ' . $product['name'] . ' (¥' . $product['price'] . ')</div>';
        }
    } else {
        echo '<div class="error">❌ 没有可用商品数据</div>';
        echo '<div class="warning">需要先添加商品数据才能测试购物车功能</div>';
        $allGood = false;
    }
} else {
    echo '<div class="error">❌ 无法查询商品数据: ' . mysqli_error($conn) . '</div>';
    $allGood = false;
}
echo '</div>';

// 检查4: 购物车数据状态
echo '<div class="status-item">';
echo '<h3>4. 购物车数据状态</h3>';
$cartResult = mysqli_query($conn, "SELECT COUNT(*) as count FROM cart");
if ($cartResult) {
    $cartCount = mysqli_fetch_assoc($cartResult)['count'];
    echo '<div class="info">购物车记录数: ' . $cartCount . '</div>';
    
    if ($cartCount > 0) {
        // 显示最近的购物车记录
        $recentCart = mysqli_query($conn, "
            SELECT c.id, c.quantity, u.username, p.name as product_name 
            FROM cart c 
            LEFT JOIN users u ON c.user_id = u.id 
            LEFT JOIN product p ON c.product_id = p.id 
            ORDER BY c.create_time DESC 
            LIMIT 3
        ");
        
        echo '<div class="info">最近的购物车记录:</div>';
        while ($cart = mysqli_fetch_assoc($recentCart)) {
            echo '<div style="margin-left: 20px;">- ' . $cart['username'] . ' 的 ' . $cart['product_name'] . ' x' . $cart['quantity'] . '</div>';
        }
    }
} else {
    echo '<div class="error">❌ 无法查询购物车数据: ' . mysqli_error($conn) . '</div>';
}
echo '</div>';

// 总结和建议
echo '<div class="status-item">';
echo '<h3>📋 测试建议</h3>';

if ($allGood) {
    echo '<div class="success">🎉 所有检查通过！您可以开始测试购物车功能了</div>';
    echo '<h4>推荐的测试流程:</h4>';
    echo '<a href="test-cart.php?action=test_add_cart" class="action-btn">1. 测试添加购物车</a>';
    echo '<a href="test-cart.php?action=test_get_cart" class="action-btn">2. 测试获取购物车</a>';
    echo '<a href="test-cart.php?action=test_update_cart" class="action-btn">3. 测试更新购物车</a>';
    echo '<a href="test-cart.php?action=test_delete_cart" class="action-btn">4. 测试删除购物车</a>';
    echo '<a href="test-cart.php?action=test_api" class="action-btn warning">5. 测试API接口</a>';
} else {
    echo '<div class="warning">⚠️ 检测到一些问题，请先解决后再进行测试</div>';
    echo '<h4>建议的修复步骤:</h4>';
    echo '<a href="test-cart.php?action=create_table" class="action-btn primary">1. 创建/修复数据表</a>';
    echo '<a href="test-cart.php?action=add_test_data" class="action-btn warning">2. 添加测试数据</a>';
    echo '<a href="test-cart-status.php" class="action-btn">3. 重新检查状态</a>';
}

echo '</div>';

echo '<div style="margin-top: 30px;">';
echo '<p><a href="test-cart.php" class="action-btn primary">返回主测试页面</a></p>';
echo '<p><a href="test-cart-simple.php" class="action-btn">简化版测试</a></p>';
echo '</div>';

mysqli_close($conn);
echo '</body></html>';
?> 