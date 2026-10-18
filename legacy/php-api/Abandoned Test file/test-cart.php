<?php
/**
 * 购物车功能测试页面
 * 用于测试购物车数据库操作和API功能
 */

// 定义JWT常量（如果未定义）
if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', 'REPLACE_WITH_LOCAL_SECRET');
}
if (!defined('JWT_EXPIRE')) {
    define('JWT_EXPIRE', 3600); // 1小时过期
}

// 简单的日志函数（测试用）
if (!function_exists('logMessage')) {
    function logMessage($level, $message, $data = null) {
        // 在测试环境中，简单地忽略日志或输出到错误日志
        error_log("[$level] $message " . ($data ? json_encode($data) : ''));
    }
}

// 直接定义数据库配置常量（避免配置文件循环引用）
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'api_zwolno_icu');
    define('DB_USER', 'api_zwolno_icu');
    define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');
    define('DB_CHARSET', 'utf8mb4');
}

// 引入必要的文件
require_once __DIR__ . '/utils/auth.php';

// 创建数据库连接
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die("数据库连接失败: " . mysqli_connect_error());
}

// 设置响应头为HTML
header('Content-Type: text/html; charset=utf-8');

// 检查是否有操作参数
$action = isset($_GET['action']) ? $_GET['action'] : '';

// HTML头部
echo '<!DOCTYPE html>
<html>
<head>
    <title>购物车功能测试</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #333;
        }
        .success {
            color: green;
            background-color: #e8f5e9;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .error {
            color: red;
            background-color: #ffebee;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .info {
            color: #1976d2;
            background-color: #e3f2fd;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .btn {
            display: inline-block;
            padding: 10px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 10px 5px;
            border: none;
            cursor: pointer;
        }
        .btn-danger {
            background-color: #f44336;
        }
        .btn-primary {
            background-color: #2196F3;
        }
        .btn-warning {
            background-color: #ff9800;
        }
        .form-group {
            margin: 15px 0;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .test-section {
            border: 1px solid #ddd;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .log {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 15px;
            border-radius: 4px;
            font-family: monospace;
            white-space: pre-wrap;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>购物车功能测试</h1>
';

// 检查数据库连接
if (!$conn) {
    echo '<div class="error">数据库连接失败: ' . mysqli_connect_error() . '</div>';
    exit;
}

echo '<div class="success">数据库连接成功!</div>';

// 执行不同的操作
switch ($action) {
    case 'create_table':
        createCartTable();
        break;
    case 'add_test_data':
        addTestData();
        break;
    case 'test_add_cart':
        testAddCart();
        break;
    case 'test_get_cart':
        testGetCart();
        break;
    case 'test_update_cart':
        testUpdateCart();
        break;
    case 'test_delete_cart':
        testDeleteCart();
        break;
    case 'test_api':
        testCartAPI();
        break;
    case 'clear_cart':
        clearCart();
        break;
    default:
        showMenu();
        break;
}

/**
 * 显示操作菜单
 */
function showMenu() {
    echo '<h2>操作菜单</h2>';
    echo '<div class="test-section">';
    echo '<p>选择要执行的操作：</p>';
    echo '<a href="?action=create_table" class="btn btn-primary">1. 创建购物车表</a>';
    echo '<a href="?action=add_test_data" class="btn">2. 添加测试用户和商品数据</a>';
    echo '<a href="?action=test_add_cart" class="btn">3. 测试添加购物车</a>';
    echo '<a href="?action=test_get_cart" class="btn">4. 测试获取购物车</a>';
    echo '<a href="?action=test_update_cart" class="btn">5. 测试更新购物车</a>';
    echo '<a href="?action=test_delete_cart" class="btn">6. 测试删除购物车商品</a>';
    echo '<a href="?action=test_api" class="btn btn-warning">7. 测试购物车API</a>';
    echo '<a href="?action=clear_cart" class="btn btn-danger">8. 清空购物车数据</a>';
    echo '</div>';
    
    // 显示当前购物车数据
    showCurrentCartData();
}

/**
 * 创建购物车表
 */
function createCartTable() {
    global $conn;
    
    echo '<h2>创建购物车表</h2>';
    
    $sql = "CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        selected TINYINT(1) NOT NULL DEFAULT 1,
        create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        update_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_product (user_id, product_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE CASCADE
    )";
    
    if (mysqli_query($conn, $sql)) {
        echo '<div class="success">购物车表创建成功!</div>';
        
        // 显示表结构
        $result = mysqli_query($conn, "DESCRIBE cart");
        if ($result) {
            echo '<h3>表结构：</h3>';
            echo '<table>';
            echo '<tr><th>字段名</th><th>类型</th><th>是否为空</th><th>键</th><th>默认值</th><th>额外</th></tr>';
            while ($row = mysqli_fetch_assoc($result)) {
                echo '<tr>';
                echo '<td>' . $row['Field'] . '</td>';
                echo '<td>' . $row['Type'] . '</td>';
                echo '<td>' . $row['Null'] . '</td>';
                echo '<td>' . $row['Key'] . '</td>';
                echo '<td>' . $row['Default'] . '</td>';
                echo '<td>' . $row['Extra'] . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
    } else {
        echo '<div class="error">创建表失败: ' . mysqli_error($conn) . '</div>';
    }
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 添加测试数据
 */
function addTestData() {
    global $conn;
    
    echo '<h2>添加测试用户和商品数据</h2>';
    
    // 检查是否存在测试用户
    $userResult = mysqli_query($conn, "SELECT id FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        // 创建测试用户
        $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
        $userSql = "INSERT INTO users (username, phone, password, avatar, create_time) VALUES 
                   ('测试用户', '13800138000', '$hashedPassword', '/static/avatar/default.jpg', NOW())";
        
        if (mysqli_query($conn, $userSql)) {
            echo '<div class="success">测试用户创建成功! (手机号: 13800138000, 密码: 123456)</div>';
        } else {
            echo '<div class="error">创建测试用户失败: ' . mysqli_error($conn) . '</div>';
        }
    } else {
        echo '<div class="info">测试用户已存在</div>';
    }
    
    // 检查商品数据
    $productResult = mysqli_query($conn, "SELECT COUNT(*) as count FROM product");
    $productCount = mysqli_fetch_assoc($productResult)['count'];
    
    if ($productCount == 0) {
        echo '<div class="error">没有商品数据，请先运行商品数据插入测试</div>';
    } else {
        echo '<div class="success">商品数据已存在，共 ' . $productCount . ' 个商品</div>';
    }
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 测试添加购物车
 */
function testAddCart() {
    global $conn;
    
    echo '<h2>测试添加购物车</h2>';
    
    // 获取测试用户ID
    $userResult = mysqli_query($conn, "SELECT id FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        echo '<div class="error">请先添加测试数据</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    $userId = mysqli_fetch_assoc($userResult)['id'];
    
    // 获取可用商品
    $productResult = mysqli_query($conn, "SELECT id, name, price FROM product WHERE status = 1 LIMIT 5");
    $products = [];
    while ($row = mysqli_fetch_assoc($productResult)) {
        $products[] = $row;
    }
    
    if (empty($products)) {
        echo '<div class="error">没有可用商品</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    
    echo '<div class="info">测试用户ID: ' . $userId . '</div>';
    echo '<h3>可用商品：</h3>';
    echo '<table>';
    echo '<tr><th>商品ID</th><th>商品名称</th><th>价格</th><th>操作</th></tr>';
    foreach ($products as $product) {
        echo '<tr>';
        echo '<td>' . $product['id'] . '</td>';
        echo '<td>' . $product['name'] . '</td>';
        echo '<td>¥' . $product['price'] . '</td>';
        echo '<td><button onclick="addToCart(' . $product['id'] . ', ' . $userId . ')" class="btn">添加到购物车</button></td>';
        echo '</tr>';
    }
    echo '</table>';
    
    // 处理添加操作
    if (isset($_POST['add_product_id'])) {
        $productId = (int)$_POST['add_product_id'];
        $quantity = (int)$_POST['quantity'];
        
        // 检查商品是否已在购物车中
        $checkSql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = mysqli_prepare($conn, $checkSql);
        mysqli_stmt_bind_param($stmt, "ii", $userId, $productId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            // 更新数量
            $cartItem = mysqli_fetch_assoc($result);
            $newQuantity = $cartItem['quantity'] + $quantity;
            $updateSql = "UPDATE cart SET quantity = ?, update_time = NOW() WHERE id = ?";
            $updateStmt = mysqli_prepare($conn, $updateSql);
            mysqli_stmt_bind_param($updateStmt, "ii", $newQuantity, $cartItem['id']);
            
            if (mysqli_stmt_execute($updateStmt)) {
                echo '<div class="success">商品数量更新成功！新数量: ' . $newQuantity . '</div>';
            } else {
                echo '<div class="error">更新数量失败: ' . mysqli_error($conn) . '</div>';
            }
        } else {
            // 新增商品
            $insertSql = "INSERT INTO cart (user_id, product_id, quantity, create_time) VALUES (?, ?, ?, NOW())";
            $insertStmt = mysqli_prepare($conn, $insertSql);
            mysqli_stmt_bind_param($insertStmt, "iii", $userId, $productId, $quantity);
            
            if (mysqli_stmt_execute($insertStmt)) {
                echo '<div class="success">商品添加到购物车成功！</div>';
            } else {
                echo '<div class="error">添加失败: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
    
    echo '
    <script>
    function addToCart(productId, userId) {
        var quantity = prompt("请输入数量:", "1");
        if (quantity && quantity > 0) {
            var form = document.createElement("form");
            form.method = "POST";
            form.action = "?action=test_add_cart";
            
            var productInput = document.createElement("input");
            productInput.type = "hidden";
            productInput.name = "add_product_id";
            productInput.value = productId;
            
            var quantityInput = document.createElement("input");
            quantityInput.type = "hidden";
            quantityInput.name = "quantity";
            quantityInput.value = quantity;
            
            form.appendChild(productInput);
            form.appendChild(quantityInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>';
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 测试获取购物车
 */
function testGetCart() {
    global $conn;
    
    echo '<h2>测试获取购物车</h2>';
    
    // 获取测试用户ID
    $userResult = mysqli_query($conn, "SELECT id FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        echo '<div class="error">请先添加测试数据</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    $userId = mysqli_fetch_assoc($userResult)['id'];
    
    // 获取购物车数据
    $sql = "SELECT c.id, c.quantity, c.selected, c.create_time, 
                   p.name, p.price, p.image, p.stock
            FROM cart c 
            JOIN product p ON c.product_id = p.id 
            WHERE c.user_id = ? 
            ORDER BY c.create_time DESC";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        echo '<div class="info">购物车为空</div>';
    } else {
        echo '<h3>购物车内容：</h3>';
        echo '<table>';
        echo '<tr><th>ID</th><th>商品名称</th><th>价格</th><th>数量</th><th>是否选中</th><th>添加时间</th><th>小计</th></tr>';
        
        $total = 0;
        while ($row = mysqli_fetch_assoc($result)) {
            $subtotal = $row['price'] * $row['quantity'];
            if ($row['selected']) {
                $total += $subtotal;
            }
            
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . $row['name'] . '</td>';
            echo '<td>¥' . $row['price'] . '</td>';
            echo '<td>' . $row['quantity'] . '</td>';
            echo '<td>' . ($row['selected'] ? '是' : '否') . '</td>';
            echo '<td>' . $row['create_time'] . '</td>';
            echo '<td>¥' . number_format($subtotal, 2) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '<div class="success">选中商品总计: ¥' . number_format($total, 2) . '</div>';
    }
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 测试更新购物车
 */
function testUpdateCart() {
    global $conn;
    
    echo '<h2>测试更新购物车</h2>';
    
    // 获取测试用户的购物车数据
    $userResult = mysqli_query($conn, "SELECT id FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        echo '<div class="error">请先添加测试数据</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    $userId = mysqli_fetch_assoc($userResult)['id'];
    
    $sql = "SELECT c.id, c.quantity, c.selected, p.name, p.price
            FROM cart c 
            JOIN product p ON c.product_id = p.id 
            WHERE c.user_id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        echo '<div class="info">购物车为空，请先添加商品</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    
    // 处理更新操作
    if (isset($_POST['update_cart_id'])) {
        $cartId = (int)$_POST['update_cart_id'];
        $newQuantity = (int)$_POST['new_quantity'];
        $isSelected = isset($_POST['selected']) ? 1 : 0;
        
        $updateSql = "UPDATE cart SET quantity = ?, selected = ?, update_time = NOW() WHERE id = ?";
        $updateStmt = mysqli_prepare($conn, $updateSql);
        mysqli_stmt_bind_param($updateStmt, "iii", $newQuantity, $isSelected, $cartId);
        
        if (mysqli_stmt_execute($updateStmt)) {
            echo '<div class="success">购物车更新成功！</div>';
        } else {
            echo '<div class="error">更新失败: ' . mysqli_error($conn) . '</div>';
        }
        
        // 重新获取数据
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    }
    
    echo '<h3>当前购物车（点击更新）：</h3>';
    echo '<table>';
    echo '<tr><th>ID</th><th>商品名称</th><th>价格</th><th>数量</th><th>是否选中</th><th>操作</th></tr>';
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . $row['id'] . '</td>';
        echo '<td>' . $row['name'] . '</td>';
        echo '<td>¥' . $row['price'] . '</td>';
        echo '<td>' . $row['quantity'] . '</td>';
        echo '<td>' . ($row['selected'] ? '是' : '否') . '</td>';
        echo '<td><button onclick="updateCart(' . $row['id'] . ', ' . $row['quantity'] . ', ' . $row['selected'] . ')" class="btn">更新</button></td>';
        echo '</tr>';
    }
    echo '</table>';
    
    echo '
    <script>
    function updateCart(cartId, currentQuantity, currentSelected) {
        var newQuantity = prompt("请输入新数量:", currentQuantity);
        if (newQuantity && newQuantity > 0) {
            var isSelected = confirm("是否选中此商品？");
            
            var form = document.createElement("form");
            form.method = "POST";
            form.action = "?action=test_update_cart";
            
            var cartInput = document.createElement("input");
            cartInput.type = "hidden";
            cartInput.name = "update_cart_id";
            cartInput.value = cartId;
            
            var quantityInput = document.createElement("input");
            quantityInput.type = "hidden";
            quantityInput.name = "new_quantity";
            quantityInput.value = newQuantity;
            
            if (isSelected) {
                var selectedInput = document.createElement("input");
                selectedInput.type = "hidden";
                selectedInput.name = "selected";
                selectedInput.value = "1";
                form.appendChild(selectedInput);
            }
            
            form.appendChild(cartInput);
            form.appendChild(quantityInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>';
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 测试删除购物车商品
 */
function testDeleteCart() {
    global $conn;
    
    echo '<h2>测试删除购物车商品</h2>';
    
    // 获取测试用户的购物车数据
    $userResult = mysqli_query($conn, "SELECT id FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        echo '<div class="error">请先添加测试数据</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    $userId = mysqli_fetch_assoc($userResult)['id'];
    
    // 处理删除操作
    if (isset($_POST['delete_cart_id'])) {
        $cartId = (int)$_POST['delete_cart_id'];
        
        $deleteSql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
        $deleteStmt = mysqli_prepare($conn, $deleteSql);
        mysqli_stmt_bind_param($deleteStmt, "ii", $cartId, $userId);
        
        if (mysqli_stmt_execute($deleteStmt)) {
            if (mysqli_affected_rows($conn) > 0) {
                echo '<div class="success">商品删除成功！</div>';
            } else {
                echo '<div class="error">未找到要删除的商品</div>';
            }
        } else {
            echo '<div class="error">删除失败: ' . mysqli_error($conn) . '</div>';
        }
    }
    
    $sql = "SELECT c.id, c.quantity, c.selected, p.name, p.price
            FROM cart c 
            JOIN product p ON c.product_id = p.id 
            WHERE c.user_id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        echo '<div class="info">购物车为空</div>';
    } else {
        echo '<h3>当前购物车（点击删除）：</h3>';
        echo '<table>';
        echo '<tr><th>ID</th><th>商品名称</th><th>价格</th><th>数量</th><th>是否选中</th><th>操作</th></tr>';
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . $row['name'] . '</td>';
            echo '<td>¥' . $row['price'] . '</td>';
            echo '<td>' . $row['quantity'] . '</td>';
            echo '<td>' . ($row['selected'] ? '是' : '否') . '</td>';
            echo '<td><button onclick="deleteCartItem(' . $row['id'] . ')" class="btn btn-danger">删除</button></td>';
            echo '</tr>';
        }
        echo '</table>';
    }
    
    echo '
    <script>
    function deleteCartItem(cartId) {
        if (confirm("确定要删除这个商品吗？")) {
            var form = document.createElement("form");
            form.method = "POST";
            form.action = "?action=test_delete_cart";
            
            var cartInput = document.createElement("input");
            cartInput.type = "hidden";
            cartInput.name = "delete_cart_id";
            cartInput.value = cartId;
            
            form.appendChild(cartInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>';
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 测试购物车API
 */
function testCartAPI() {
    echo '<h2>测试购物车API</h2>';
    
    // 生成测试JWT token
    $userResult = mysqli_query($conn, "SELECT id, phone FROM users WHERE phone = '13800138000' LIMIT 1");
    if (mysqli_num_rows($userResult) == 0) {
        echo '<div class="error">请先添加测试数据</div>';
        echo '<a href="?" class="btn">返回菜单</a>';
        return;
    }
    $user = mysqli_fetch_assoc($userResult);
    
    $payload = [
        'user_id' => $user['id'],
        'phone' => $user['phone'],
        'exp' => time() + 3600
    ];
    $token = generateToken($payload);
    
    echo '<div class="info">测试用户: ' . $user['phone'] . ' (ID: ' . $user['id'] . ')</div>';
    echo '<div class="info">JWT Token: ' . substr($token, 0, 50) . '...</div>';
    
    echo '<div class="test-section">';
    echo '<h3>API测试操作：</h3>';
    echo '<button onclick="testAPI(\'get\', \'' . $token . '\')" class="btn">测试获取购物车</button>';
    echo '<button onclick="testAPI(\'add\', \'' . $token . '\')" class="btn">测试添加商品</button>';
    echo '<button onclick="testAPI(\'update\', \'' . $token . '\')" class="btn">测试更新商品</button>';
    echo '<button onclick="testAPI(\'delete\', \'' . $token . '\')" class="btn btn-danger">测试删除商品</button>';
    echo '</div>';
    
    echo '<div id="api-result" class="log" style="display:none;"></div>';
    
    echo '
    <script>
    function testAPI(action, token) {
        var resultDiv = document.getElementById("api-result");
        resultDiv.style.display = "block";
        resultDiv.innerHTML = "正在测试 " + action + " API...\n";
        
        var url = "manage/cart.php";
        var method = "GET";
        var data = null;
        
        switch(action) {
            case "get":
                method = "GET";
                break;
            case "add":
                method = "POST";
                data = JSON.stringify({
                    product_id: 1,
                    quantity: 2
                });
                break;
            case "update":
                method = "PUT";
                data = JSON.stringify({
                    cart_id: 1,
                    quantity: 3,
                    selected: true
                });
                break;
            case "delete":
                method = "DELETE";
                data = JSON.stringify({
                    cart_id: 1
                });
                break;
        }
        
        fetch(url, {
            method: method,
            headers: {
                "Content-Type": "application/json",
                "Authorization": "Bearer " + token
            },
            body: data
        })
        .then(response => response.json())
        .then(data => {
            resultDiv.innerHTML += "响应结果:\n" + JSON.stringify(data, null, 2);
        })
        .catch(error => {
            resultDiv.innerHTML += "错误: " + error;
        });
    }
    </script>';
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 清空购物车数据
 */
function clearCart() {
    global $conn;
    
    echo '<h2>清空购物车数据</h2>';
    
    if (isset($_POST['confirm_clear'])) {
        $sql = "DELETE FROM cart";
        if (mysqli_query($conn, $sql)) {
            echo '<div class="success">购物车数据清空成功！删除了 ' . mysqli_affected_rows($conn) . ' 条记录</div>';
        } else {
            echo '<div class="error">清空失败: ' . mysqli_error($conn) . '</div>';
        }
    } else {
        echo '<div class="error">确定要清空所有购物车数据吗？此操作不可恢复！</div>';
        echo '<form method="POST">';
        echo '<input type="hidden" name="confirm_clear" value="1">';
        echo '<button type="submit" class="btn btn-danger">确认清空</button>';
        echo '</form>';
    }
    
    echo '<a href="?" class="btn">返回菜单</a>';
}

/**
 * 显示当前购物车数据
 */
function showCurrentCartData() {
    global $conn;
    
    $sql = "SELECT c.id, c.user_id, c.product_id, c.quantity, c.selected, c.create_time,
                   u.username, u.phone,
                   p.name as product_name, p.price, p.image
            FROM cart c 
            LEFT JOIN users u ON c.user_id = u.id 
            LEFT JOIN product p ON c.product_id = p.id 
            ORDER BY c.create_time DESC";
            
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        echo '<div class="error">查询购物车数据失败: ' . mysqli_error($conn) . '</div>';
        return;
    }
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    
    if (empty($data)) {
        echo '<div class="info">购物车为空</div>';
        return;
    }
    
    echo '<div class="cart-data">';
    echo '<h4>当前购物车数据 (' . count($data) . ' 条记录)</h4>';
    echo '<table>';
    echo '<tr>
            <th>ID</th>
            <th>用户</th>
            <th>商品</th>
            <th>价格</th>
            <th>数量</th>
            <th>选中</th>
            <th>创建时间</th>
          </tr>';
    
    foreach ($data as $item) {
        echo '<tr>';
        echo '<td>' . $item['id'] . '</td>';
        echo '<td>' . $item['username'] . ' (' . $item['phone'] . ')</td>';
        echo '<td>' . $item['product_name'] . '</td>';
        echo '<td>¥' . number_format($item['price'], 2) . '</td>';
        echo '<td>' . $item['quantity'] . '</td>';
        echo '<td>' . ($item['selected'] ? '✓' : '✗') . '</td>';
        echo '<td>' . $item['create_time'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    echo '</div>';
}

// 关闭数据库连接
mysqli_close($conn);

echo '</div></body></html>';
?> 