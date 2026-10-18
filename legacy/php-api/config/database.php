<?php
/**
 * 数据库配置文件
 * 包含数据库连接配置和初始化数据库的功能
 */

// 数据库配置
define('DB_HOST', 'localhost');  // 数据库服务器
define('DB_NAME', 'api_zwolno_icu');  // 数据库名称
define('DB_USER', 'api_zwolno_icu');  // 数据库用户名
define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');  // 数据库密码
define('DB_CHARSET', 'utf8mb4');  // 字符集

/**
 * 获取数据库连接
 * @return PDO 数据库连接对象
 */
function getDbConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            // 创建PDO连接
            $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // 检查数据库是否存在，不存在则创建
            initializeDatabase($pdo);
            
        } catch (PDOException $e) {
            // 记录错误日志
            error_log('数据库连接错误: ' . $e->getMessage());
            die('数据库连接失败，请检查配置');
        }
    }
    
    return $pdo;
}

/**
 * 初始化数据库
 * @param PDO $pdo 数据库连接对象
 */
function initializeDatabase($pdo) {
    try {
        // 检查数据库是否存在
        $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
        $dbExists = $stmt->fetchColumn();
        
        if (!$dbExists) {
            // 创建数据库
            $pdo->exec("CREATE DATABASE `" . DB_NAME . "` CHARACTER SET " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci");
            echo "数据库 " . DB_NAME . " 创建成功<br>";
        }
        
        // 选择数据库
        $pdo->exec("USE `" . DB_NAME . "`");
        
        // 创建数据表
        createTables($pdo);
        
    } catch (PDOException $e) {
        error_log('初始化数据库错误: ' . $e->getMessage());
        die('初始化数据库失败: ' . $e->getMessage());
    }
}

/**
 * 创建数据表
 * @param PDO $pdo 数据库连接对象
 */
function createTables($pdo) {
    // 定义要创建的表SQL语句
    $tables = [
        // 用户表
        "CREATE TABLE IF NOT EXISTS `users` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `username` VARCHAR(50) NOT NULL COMMENT '用户名',
            `password` VARCHAR(255) NOT NULL COMMENT '密码',
            `nickname` VARCHAR(50) COMMENT '昵称',
            `avatar` VARCHAR(255) COMMENT '头像',
            `gender` TINYINT DEFAULT 0 COMMENT '性别: 0-未知, 1-男, 2-女',
            `phone` VARCHAR(20) COMMENT '手机号',
            `email` VARCHAR(100) COMMENT '邮箱',
            `birthday` DATE COMMENT '生日',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
            `role` TINYINT NOT NULL DEFAULT 0 COMMENT '角色：0-普通用户，1-管理员',
            `last_login` DATETIME COMMENT '最后登录时间',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表'",
        
        // 商品表
        "CREATE TABLE IF NOT EXISTS `product` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品表'",
        
        // 商品分类表
        "CREATE TABLE IF NOT EXISTS `category` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
            `image` VARCHAR(255) COMMENT '分类图标',
            `sort` INT NOT NULL DEFAULT 0 COMMENT '排序',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品分类表'",
        
        // 购物车表
        "CREATE TABLE IF NOT EXISTS `cart` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `product_id` BIGINT NOT NULL COMMENT '商品ID',
            `quantity` INT NOT NULL DEFAULT 1 COMMENT '数量',
            `selected` TINYINT NOT NULL DEFAULT 1 COMMENT '是否选中：0-否，1-是',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_user_product` (`user_id`, `product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='购物车表'",
        
        // 订单表
        "CREATE TABLE IF NOT EXISTS `orders` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `order_no` VARCHAR(32) NOT NULL COMMENT '订单号',
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `total_amount` DECIMAL(10,2) NOT NULL COMMENT '订单总金额',
            `pay_amount` DECIMAL(10,2) NOT NULL COMMENT '实付金额',
            `freight_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '运费',
            `status` TINYINT NOT NULL DEFAULT 0 COMMENT '订单状态：0-待付款，1-待发货，2-待收货，3-已完成，4-已取消',
            `payment_time` DATETIME COMMENT '支付时间',
            `delivery_time` DATETIME COMMENT '发货时间',
            `receive_time` DATETIME COMMENT '收货时间',
            `address_id` BIGINT NOT NULL COMMENT '收货地址ID',
            `receiver_name` VARCHAR(50) NOT NULL COMMENT '收货人姓名',
            `receiver_phone` VARCHAR(20) NOT NULL COMMENT '收货人电话',
            `receiver_province` VARCHAR(20) NOT NULL COMMENT '省份',
            `receiver_city` VARCHAR(20) NOT NULL COMMENT '城市',
            `receiver_district` VARCHAR(20) NOT NULL COMMENT '区县',
            `receiver_address` VARCHAR(200) NOT NULL COMMENT '详细地址',
            `remark` VARCHAR(500) COMMENT '订单备注',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表'",
        
        // 订单商品表
        "CREATE TABLE IF NOT EXISTS `order_item` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `order_id` BIGINT NOT NULL COMMENT '订单ID',
            `product_id` BIGINT NOT NULL COMMENT '商品ID',
            `product_name` VARCHAR(100) NOT NULL COMMENT '商品名称',
            `product_image` VARCHAR(255) NOT NULL COMMENT '商品图片',
            `price` DECIMAL(10,2) NOT NULL COMMENT '商品单价',
            `quantity` INT NOT NULL COMMENT '购买数量',
            `total_amount` DECIMAL(10,2) NOT NULL COMMENT '商品总价',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单商品表'",
        
        // 收货地址表
        "CREATE TABLE IF NOT EXISTS `address` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `name` VARCHAR(50) NOT NULL COMMENT '收货人姓名',
            `phone` VARCHAR(20) NOT NULL COMMENT '收货人电话',
            `province` VARCHAR(20) NOT NULL COMMENT '省份',
            `city` VARCHAR(20) NOT NULL COMMENT '城市',
            `district` VARCHAR(20) NOT NULL COMMENT '区县',
            `detail` VARCHAR(200) NOT NULL COMMENT '详细地址',
            `is_default` TINYINT NOT NULL DEFAULT 0 COMMENT '是否默认地址：0-否，1-是',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收货地址表'",
        
        // 建筑/景点表
        "CREATE TABLE IF NOT EXISTS `buildings` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL COMMENT '建筑名称',
            `description` TEXT COMMENT '建筑描述',
            `image` VARCHAR(255) COMMENT '主图',
            `images` TEXT COMMENT '图片集，JSON数组',
            `location` VARCHAR(255) COMMENT '地理位置',
            `longitude` DECIMAL(10,7) COMMENT '经度',
            `latitude` DECIMAL(10,7) COMMENT '纬度',
            `ar_model` VARCHAR(255) COMMENT 'AR模型文件路径',
            `visit_count` INT NOT NULL DEFAULT 0 COMMENT '访问量',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-下架，1-上架',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='建筑/景点表'",
        
        // 论坛分类表
        "CREATE TABLE IF NOT EXISTS `forum_categories` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
            `description` VARCHAR(255) COMMENT '分类描述',
            `icon` VARCHAR(255) COMMENT '图标',
            `sort` INT NOT NULL DEFAULT 0 COMMENT '排序',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='论坛分类表'",
        
        // 论坛帖子表
        "CREATE TABLE IF NOT EXISTS `forum_posts` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `category_id` BIGINT NOT NULL COMMENT '分类ID',
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `title` VARCHAR(200) NOT NULL COMMENT '标题',
            `content` TEXT NOT NULL COMMENT '内容',
            `images` TEXT COMMENT '图片，JSON数组',
            `view_count` INT NOT NULL DEFAULT 0 COMMENT '浏览量',
            `like_count` INT NOT NULL DEFAULT 0 COMMENT '点赞数',
            `comment_count` INT NOT NULL DEFAULT 0 COMMENT '评论数',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-删除，1-正常',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='论坛帖子表'",
        
        // 论坛回复表
        "CREATE TABLE IF NOT EXISTS `forum_replies` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `post_id` BIGINT NOT NULL COMMENT '帖子ID',
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `content` TEXT NOT NULL COMMENT '内容',
            `parent_id` BIGINT DEFAULT NULL COMMENT '父回复ID，用于回复嵌套',
            `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：0-删除，1-正常',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='论坛回复表'",
        
        // 收藏表
        "CREATE TABLE IF NOT EXISTS `favorites` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `type` TINYINT NOT NULL COMMENT '类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验',
            `target_id` BIGINT NOT NULL COMMENT '目标ID',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_user_type_target` (`user_id`, `type`, `target_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收藏表'",
        
        // 门票表
        "CREATE TABLE IF NOT EXISTS `tickets` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `order_no` VARCHAR(32) NOT NULL COMMENT '订单号',
            `user_id` BIGINT NOT NULL COMMENT '用户ID',
            `building_id` BIGINT NOT NULL COMMENT '景点ID',
            `ticket_date` DATE NOT NULL COMMENT '参观日期',
            `adult_num` INT NOT NULL DEFAULT 0 COMMENT '成人数量',
            `child_num` INT NOT NULL DEFAULT 0 COMMENT '儿童数量',
            `amount` DECIMAL(10,2) NOT NULL COMMENT '总金额',
            `status` TINYINT NOT NULL DEFAULT 0 COMMENT '状态：0-待付款，1-已付款，2-已使用，3-已取消',
            `qrcode` VARCHAR(255) COMMENT '二维码地址',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='门票表'",
        
        // AR体验表
        "CREATE TABLE IF NOT EXISTS `ar_experiences` (
            `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
            `title` VARCHAR(100) NOT NULL COMMENT 'AR体验标题',
            `description` TEXT COMMENT 'AR体验描述',
            `image` VARCHAR(255) NOT NULL COMMENT 'AR体验封面图片路径',
            `url` VARCHAR(500) NOT NULL COMMENT 'AR体验链接URL',
            `tag` VARCHAR(50) DEFAULT '体验说明' COMMENT '体验标签',
            `category` VARCHAR(50) DEFAULT 'AR互动' COMMENT 'AR体验分类',
            `difficulty` TINYINT DEFAULT 1 COMMENT '难度等级：1-简单，2-中等，3-困难',
            `duration` INT DEFAULT 0 COMMENT '预估体验时长（分钟）',
            `view_count` INT DEFAULT 0 COMMENT '浏览次数',
            `experience_count` INT DEFAULT 0 COMMENT '体验次数',
            `rating` DECIMAL(3,2) DEFAULT 5.00 COMMENT '评分（1-5分）',
            `is_featured` TINYINT DEFAULT 0 COMMENT '是否推荐：0-否，1-是',
            `status` TINYINT DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
            `sort_order` INT DEFAULT 0 COMMENT '排序权重，数字越大越靠前',
            `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
            `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
            INDEX `idx_category` (`category`),
            INDEX `idx_status` (`status`),
            INDEX `idx_sort` (`sort_order` DESC),
            INDEX `idx_featured` (`is_featured`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='AR体验表'"
    ];
    
    // 执行创建表SQL
    foreach ($tables as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            error_log('创建表错误: ' . $e->getMessage());
            echo '创建表错误: ' . $e->getMessage() . '<br>';
        }
    }
}

// 测试数据库连接
function testDbConnection() {
    try {
        $pdo = getDbConnection();
        echo '数据库连接成功！';
        return $pdo;
    } catch (Exception $e) {
        echo '数据库连接测试失败: ' . $e->getMessage();
        return null;
    }
}

// 如果直接访问此文件，测试数据库连接
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    testDbConnection();
}