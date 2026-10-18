<?php
/**
 * 测试插入商品和分类数据
 * 这个脚本用于向数据库中插入测试商品数据和分类数据
 */

// 引入配置文件
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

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
    <title>商品数据和分类数据插入测试</title>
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
            max-width: 1000px;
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
            margin: 10px 0;
        }
        .btn-danger {
            background-color: #f44336;
        }
        .btn-primary {
            background-color: #2196F3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>商品数据和分类数据插入测试</h1>
';

// 检查数据库连接
if (!$conn) {
    echo '<div class="error">数据库连接失败: ' . mysqli_connect_error() . '</div>';
    exit;
}

echo '<div>数据库连接成功!</div>';

// 定义分类数据
$categories = [
    [
        'name' => '趣味文创',
        'image' => '/static/mall/category-1.png',
        'sort' => 100,
        'status' => 1
    ],
    [
        'name' => '特产美食',
        'image' => '/static/mall/category-2.jpg',
        'sort' => 90,
        'status' => 1
    ],
    [
        'name' => '特色非遗',
        'image' => '/static/mall/category-3.jpg',
        'sort' => 80,
        'status' => 1
    ]
];

// 定义商品数据
$products = [
    [
        'name' => '晋祠文创杯',
        'category_id' => 1, // 趣味文创
        'price' => 39.90,
        'original_price' => 49.90,
        'stock' => 100,
        'sales' => 256,
        'image' => 'https://tse3-mm.cn.bing.net/th/id/OIP-C.6UjZKkjEc7WtnGKMd82_PgHaHa?w=202&h=202&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse3-mm.cn.bing.net/th/id/OIP-C.6UjZKkjEc7WtnGKMd82_PgHaHa?w=202&h=202&c=7&r=0&o=5&pid=1.7']),
        'description' => '以晋祠建筑为灵感的文创水杯，精美实用',
        'details' => '<p>晋祠文创杯采用高品质陶瓷材质，杯身印有晋祠经典建筑元素，设计精美，实用性强。</p><p>容量：350ml</p><p>材质：优质陶瓷</p>',
        'status' => 1,
        'is_featured' => 0,
        'sort_order' => 50
    ],
    [
        'name' => '山西老陈醋',
        'category_id' => 2, // 特产美食
        'price' => 29.90,
        'original_price' => 35.90,
        'stock' => 200,
        'sales' => 1890,
        'image' => 'https://tse1-mm.cn.bing.net/th/id/OIP-C.Iz-_i_ejeRGBSv0Woe-jvQHaHa?w=200&h=200&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse1-mm.cn.bing.net/th/id/OIP-C.Iz-_i_ejeRGBSv0Woe-jvQHaHa?w=200&h=200&c=7&r=0&o=5&pid=1.7']),
        'description' => '正宗山西老陈醋，传统工艺酿造',
        'details' => '<p>山西老陈醋是中国四大名醋之一，具有悠久的历史，采用传统工艺酿造。</p><p>净含量：500ml</p><p>原料：高粱、大麦、豌豆等</p>',
        'status' => 1,
        'is_featured' => 0,
        'sort_order' => 90
    ],
    [
        'name' => '手工剪纸',
        'category_id' => 3, // 特色非遗
        'price' => 19.90,
        'original_price' => 25.90,
        'stock' => 50,
        'sales' => 158,
        'image' => 'https://tse1-mm.cn.bing.net/th/id/OIP-C.pfaRHCYBwyjYCiwtqXr01QHaKd?w=150&h=211&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse1-mm.cn.bing.net/th/id/OIP-C.pfaRHCYBwyjYCiwtqXr01QHaKd?w=150&h=211&c=7&r=0&o=5&pid=1.7']),
        'description' => '传统手工剪纸艺术，精美绝伦',
        'details' => '<p>传统手工剪纸是中国非物质文化遗产，每一幅作品都是匠人精心创作。</p><p>材质：优质红纸</p><p>尺寸：30*30cm</p>',
        'status' => 1,
        'is_featured' => 1,
        'sort_order' => 70
    ],
    [
        'name' => '太谷饼',
        'category_id' => 2, // 特产美食
        'price' => 25.80,
        'original_price' => 32.00,
        'stock' => 300,
        'sales' => 2560,
        'image' => 'https://tse3-mm.cn.bing.net/th/id/OIP-C.78A-kzuqg6lWKP6kiZaepwAAAA?w=211&h=181&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse3-mm.cn.bing.net/th/id/OIP-C.78A-kzuqg6lWKP6kiZaepwAAAA?w=211&h=181&c=7&r=0&o=5&pid=1.7']),
        'description' => '正宗太谷饼，香甜可口',
        'details' => '<p>太谷饼是山西省著名的传统小吃，口感酥脆，层次分明，回味甘甜。</p><p>净含量：300g</p><p>保质期：45天</p>',
        'status' => 1,
        'is_featured' => 1,
        'sort_order' => 85
    ],
    [
        'name' => '晋祠建筑模型',
        'category_id' => 1, // 趣味文创
        'price' => 128.00,
        'original_price' => 158.00,
        'stock' => 30,
        'sales' => 89,
        'image' => 'https://tse4-mm.cn.bing.net/th/id/OIP-C.PPVQh88hvG0FHwLHRUU9VwHaHa?w=196&h=195&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse4-mm.cn.bing.net/th/id/OIP-C.PPVQh88hvG0FHwLHRUU9VwHaHa?w=196&h=195&c=7&r=0&o=5&pid=1.7']),
        'description' => '精致的晋祠圣母殿微缩模型',
        'details' => '<p>晋祠建筑模型是根据真实建筑按比例缩小的精美复制品，还原了晋祠建筑的独特魅力。</p><p>材质：木质</p><p>尺寸：30*20*15cm</p>',
        'status' => 1,
        'is_featured' => 1,
        'sort_order' => 60
    ],
    [
        'name' => '晋祠纪念套装',
        'category_id' => 1, // 趣味文创
        'price' => 99.00,
        'original_price' => 128.00,
        'stock' => 50,
        'sales' => 128,
        'image' => 'https://tse3-mm.cn.bing.net/th/id/OIP-C.cESysGw3wi25Ysfb92W0TAHaHa?w=175&h=180&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse3-mm.cn.bing.net/th/id/OIP-C.cESysGw3wi25Ysfb92W0TAHaHa?w=175&h=180&c=7&r=0&o=5&pid=1.7']),
        'description' => '晋祠特制纪念套装，含微缩模型、明信片等',
        'details' => '<p>晋祠纪念套装包含晋祠圣母殿微缩模型、精美明信片set、文创徽章等多种纪念品。</p><p>套装内含：微缩模型*1、明信片*5、徽章*2</p>',
        'status' => 1,
        'is_featured' => 1,
        'sort_order' => 100
    ],
    [
        'name' => '晋祠AR互动书',
        'category_id' => 1, // 趣味文创
        'price' => 49.90,
        'original_price' => 59.90,
        'stock' => 100,
        'sales' => 168,
        'image' => 'https://tse2-mm.cn.bing.net/th/id/OIP-C.nO4iQdcwOzBGjScNOfEhEQHaFi?w=257&h=192&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse2-mm.cn.bing.net/th/id/OIP-C.nO4iQdcwOzBGjScNOfEhEQHaFi?w=257&h=192&c=7&r=0&o=5&pid=1.7']),
        'description' => 'AR技术呈现晋祠历史文化',
        'details' => '<p>通过AR增强现实技术，将平面图书变成立体互动体验，让读者更直观地了解晋祠的历史文化。</p><p>页数：100页</p><p>AR内容：20处互动场景</p>',
        'status' => 1,
        'is_featured' => 0,
        'sort_order' => 40
    ],
    [
        'name' => '手工艺品展示盒',
        'category_id' => 3, // 特色非遗
        'price' => 299.00,
        'original_price' => 358.00,
        'stock' => 20,
        'sales' => 45,
        'image' => 'https://tse4-mm.cn.bing.net/th/id/OIP-C.EFojHXM-_SQlLtvfFB1CyQAAAA?w=289&h=192&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse4-mm.cn.bing.net/th/id/OIP-C.EFojHXM-_SQlLtvfFB1CyQAAAA?w=289&h=192&c=7&r=0&o=5&pid=1.7']),
        'description' => '精美手工艺品展示收纳盒',
        'details' => '<p>采用优质实木制作，内置LED照明，完美展示收藏品。精致的设计，既是展示收藏品的理想选择，也是家居装饰的艺术品。</p><p>材质：实木</p><p>尺寸：40*30*15cm</p>',
        'status' => 1,
        'is_featured' => 1,
        'sort_order' => 55
    ],
    [
        'name' => '传统工艺茶具套装',
        'category_id' => 3, // 特色非遗
        'price' => 468.00,
        'original_price' => 598.00,
        'stock' => 15,
        'sales' => 78,
        'image' => 'https://tse1-mm.cn.bing.net/th/id/OIP-C.GvHibVGyDO8OktU_ON2shQHaHa?w=192&h=192&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse1-mm.cn.bing.net/th/id/OIP-C.GvHibVGyDO8OktU_ON2shQHaHa?w=192&h=192&c=7&r=0&o=5&pid=1.7']),
        'description' => '传统手工制作茶具套装',
        'details' => '<p>传统工艺制作的茶具套装，一壶四杯，送精美收纳盒。每一件茶具都是匠人手工精制，保留了传统工艺的精髓。</p><p>材质：紫砂</p><p>套装内含：茶壶*1、茶杯*4、收纳盒*1</p>',
        'status' => 1,
        'is_featured' => 0,
        'sort_order' => 75
    ],
    [
        'name' => '晋祠文创T恤',
        'category_id' => 1, // 趣味文创
        'price' => 89.00,
        'original_price' => 119.00,
        'stock' => 80,
        'sales' => 56,
        'image' => 'https://tse1-mm.cn.bing.net/th/id/OIP-C.GvHibVGyDO8OktU_ON2shQHaHa?w=192&h=192&c=7&r=0&o=5&pid=1.7',
        'images' => json_encode(['https://tse1-mm.cn.bing.net/th/id/OIP-C.GvHibVGyDO8OktU_ON2shQHaHa?w=192&h=192&c=7&r=0&o=5&pid=1.7']),
        'description' => '舒适面料，独特晋祠元素设计',
        'details' => '<p>采用100%优质棉质面料，舒适透气。T恤正面印有晋祠元素的独特设计，将传统建筑元素与现代设计结合。</p><p>材质：100%纯棉</p><p>尺码：S/M/L/XL/XXL</p>',
        'status' => 1,
        'is_featured' => 0,
        'sort_order' => 30
    ]
];

// 处理不同的操作
switch ($action) {
    case 'insert_categories':
        insertCategories();
        break;
    case 'insert_products':
        insertProducts();
        break;
    case 'clean_all':
        cleanAll();
        break;
    default:
        showMenu();
        break;
}

// 显示主菜单
function showMenu() {
    global $conn;
    
    // 查询分类和商品数量
    $categoryCount = 0;
    $productCount = 0;
    
    $result = $conn->query("SELECT COUNT(*) as count FROM category");
    if ($result && $row = $result->fetch_assoc()) {
        $categoryCount = $row['count'];
    }
    
    $result = $conn->query("SELECT COUNT(*) as count FROM product");
    if ($result && $row = $result->fetch_assoc()) {
        $productCount = $row['count'];
    }
    
    echo '<div>
        <p>当前数据库状态：</p>
        <ul>
            <li>分类数量: ' . $categoryCount . '</li>
            <li>商品数量: ' . $productCount . '</li>
        </ul>
        <div>
            <a href="?action=insert_categories" class="btn btn-primary">插入分类数据</a>
            <a href="?action=insert_products" class="btn btn-primary">插入商品数据</a>
            <a href="?action=clean_all" class="btn btn-danger" onclick="return confirm(\'确认要清空所有分类和商品数据吗？\');">清空所有数据</a>
        </div>
    </div>';
    
    // 显示现有分类
    $result = $conn->query("SELECT id, name, image, sort FROM category ORDER BY sort DESC");
    if ($result && $result->num_rows > 0) {
        echo '<h2>现有分类</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>图片</th>
                    <th>排序</th>
                </tr>
            </thead>
            <tbody>';
        
        while ($row = $result->fetch_assoc()) {
            echo '<tr>
                <td>' . $row['id'] . '</td>
                <td>' . $row['name'] . '</td>
                <td>' . $row['image'] . '</td>
                <td>' . $row['sort'] . '</td>
            </tr>';
        }
        
        echo '</tbody></table>';
    }
    
    // 显示现有商品
    $result = $conn->query("SELECT p.id, p.name, c.name as category_name, p.price, p.stock, p.sales, p.status 
                            FROM product p
                            LEFT JOIN category c ON p.category_id = c.id
                            ORDER BY p.id DESC
                            LIMIT 10");
    if ($result && $result->num_rows > 0) {
        echo '<h2>最新10个商品</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>分类</th>
                    <th>价格</th>
                    <th>库存</th>
                    <th>销量</th>
                    <th>状态</th>
                </tr>
            </thead>
            <tbody>';
        
        while ($row = $result->fetch_assoc()) {
            $status = $row['status'] ? '上架' : '下架';
            echo '<tr>
                <td>' . $row['id'] . '</td>
                <td>' . $row['name'] . '</td>
                <td>' . $row['category_name'] . '</td>
                <td>¥' . $row['price'] . '</td>
                <td>' . $row['stock'] . '</td>
                <td>' . $row['sales'] . '</td>
                <td>' . $status . '</td>
            </tr>';
        }
        
        echo '</tbody></table>';
    }
}

// 插入分类数据
function insertCategories() {
    global $conn, $categories;
    
    // 检查表是否存在
    $tableExists = $conn->query("SHOW TABLES LIKE 'category'")->num_rows > 0;
    
    if (!$tableExists) {
        // 创建分类表
        $sql = "CREATE TABLE IF NOT EXISTS `category` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
            `image` VARCHAR(255) COMMENT '分类图标',
            `sort` INT NOT NULL DEFAULT 0 COMMENT '排序',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品分类表'";
        
        if (!$conn->query($sql)) {
            echo '<div class="error">创建分类表失败: ' . $conn->error . '</div>';
            return;
        }
        
        echo '<div class="success">成功创建分类表!</div>';
    }
    
    // 插入分类数据
    $successCount = 0;
    $errorMessages = [];
    
    foreach ($categories as $category) {
        $stmt = $conn->prepare("INSERT INTO category (name, image, sort, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $category['name'], $category['image'], $category['sort'], $category['status']);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $errorMessages[] = "插入分类 '{$category['name']}' 失败: " . $stmt->error;
        }
        
        $stmt->close();
    }
    
    if ($successCount > 0) {
        echo '<div class="success">成功插入 ' . $successCount . ' 个分类!</div>';
    }
    
    foreach ($errorMessages as $error) {
        echo '<div class="error">' . $error . '</div>';
    }
    
    echo '<a href="' . $_SERVER['PHP_SELF'] . '" class="btn">返回主菜单</a>';
}

// 插入商品数据
function insertProducts() {
    global $conn, $products;
    
    // 检查表是否存在
    $tableExists = $conn->query("SHOW TABLES LIKE 'product'")->num_rows > 0;
    
    if (!$tableExists) {
        // 创建商品表
        $sql = "CREATE TABLE IF NOT EXISTS `product` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL COMMENT '商品名称',
            `category_id` BIGINT NOT NULL COMMENT '分类ID',
            `price` DECIMAL(10,2) NOT NULL COMMENT '商品价格',
            `original_price` DECIMAL(10,2) COMMENT '原价',
            `stock` INT NOT NULL DEFAULT 0 COMMENT '库存',
            `sales` INT NOT NULL DEFAULT 0 COMMENT '销量',
            `image` VARCHAR(255) NOT NULL COMMENT '主图',
            `images` TEXT COMMENT '商品图片，JSON数组',
            `description` TEXT COMMENT '商品描述',
            `details` TEXT COMMENT '商品详情',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-下架，1-上架',
            `is_featured` TINYINT NOT NULL DEFAULT 0 COMMENT '是否特色商品：0-否，1-是',
            `sort_order` INT NOT NULL DEFAULT 0 COMMENT '排序',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品表'";
        
        if (!$conn->query($sql)) {
            echo '<div class="error">创建商品表失败: ' . $conn->error . '</div>';
            return;
        }
        
        echo '<div class="success">成功创建商品表!</div>';
    }
    
    // 检查分类是否存在
    $result = $conn->query("SELECT COUNT(*) as count FROM category");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        echo '<div class="error">没有找到分类数据，请先插入分类数据!</div>';
        echo '<a href="?action=insert_categories" class="btn btn-primary">插入分类数据</a> ';
        echo '<a href="' . $_SERVER['PHP_SELF'] . '" class="btn">返回主菜单</a>';
        return;
    }
    
    // 插入商品数据
    $successCount = 0;
    $errorMessages = [];
    
    foreach ($products as $product) {
        $stmt = $conn->prepare("INSERT INTO product 
            (name, category_id, price, original_price, stock, sales, image, images, description, details, status, is_featured, sort_order) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param(
            "siddiissssiii", 
            $product['name'], 
            $product['category_id'], 
            $product['price'], 
            $product['original_price'], 
            $product['stock'], 
            $product['sales'], 
            $product['image'], 
            $product['images'], 
            $product['description'], 
            $product['details'], 
            $product['status'], 
            $product['is_featured'], 
            $product['sort_order']
        );
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $errorMessages[] = "插入商品 '{$product['name']}' 失败: " . $stmt->error;
        }
        
        $stmt->close();
    }
    
    if ($successCount > 0) {
        echo '<div class="success">成功插入 ' . $successCount . ' 个商品!</div>';
    }
    
    foreach ($errorMessages as $error) {
        echo '<div class="error">' . $error . '</div>';
    }
    
    echo '<a href="' . $_SERVER['PHP_SELF'] . '" class="btn">返回主菜单</a>';
}

// 清空所有数据
function cleanAll() {
    global $conn;
    
    // 删除商品数据
    if ($conn->query("TRUNCATE TABLE product")) {
        echo '<div class="success">成功清空商品数据!</div>';
    } else {
        echo '<div class="error">清空商品数据失败: ' . $conn->error . '</div>';
    }
    
    // 删除分类数据
    if ($conn->query("TRUNCATE TABLE category")) {
        echo '<div class="success">成功清空分类数据!</div>';
    } else {
        echo '<div class="error">清空分类数据失败: ' . $conn->error . '</div>';
    }
    
    echo '<a href="' . $_SERVER['PHP_SELF'] . '" class="btn">返回主菜单</a>';
}

// HTML尾部
echo '</div></body></html>';

// 关闭数据库连接
$conn->close();
?> 