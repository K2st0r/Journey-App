<?php
/**
 * 插入测试景点/建筑数据
 * 用于向数据库中添加测试数据
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置内容类型
header('Content-Type: text/html; charset=utf-8');

// 引入配置文件
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

echo "<h1>插入测试景点/建筑数据</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
.success { color: green; background: #f0fff0; padding: 10px; border: 1px solid #90EE90; margin: 10px 0; }
.error { color: red; background: #fff0f0; padding: 10px; border: 1px solid #ffcdd2; margin: 10px 0; }
.info { color: blue; background: #f0f8ff; padding: 10px; border: 1px solid #87ceeb; margin: 10px 0; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>";

// 创建数据库连接
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    echo "<div class='error'>数据库连接失败: " . mysqli_connect_error() . "</div>";
    exit;
}

// 设置字符集
mysqli_set_charset($conn, 'utf8mb4');
echo "<div class='success'>数据库连接成功！</div>";

// 测试景点/建筑数据
$testBuildings = [
    [
        'name' => '晋祠圣母殿',
        'description' => '晋祠圣母殿是晋祠的主体建筑，建于北宋天圣年间（1023-1032年），是中国现存最早的木构建筑之一。殿内供奉着圣母邑姜，是周武王的王后。建筑风格典雅，结构精巧，被誉为古建筑艺术的瑰宝。',
        'image' => '/uploads/buildings/jinci-shengmu.jpg',
        'images' => json_encode([
            '/uploads/buildings/jinci-shengmu-1.jpg',
            '/uploads/buildings/jinci-shengmu-2.jpg',
            '/uploads/buildings/jinci-shengmu-3.jpg'
        ]),
        'location' => '山西省太原市晋源区晋祠镇',
        'longitude' => 112.434568,
        'latitude' => 37.708456,
        'ar_model' => '/models/jinci-shengmu.gltf'
    ],
    [
        'name' => '佛光寺东大殿',
        'description' => '佛光寺东大殿建于唐大中十一年（857年），是中国现存最古老的木构建筑之一。大殿雄伟壮观，结构合理，体现了唐代建筑的宏大气魄和精湛技艺，被梁思成誉为"中国第一国宝"。',
        'image' => '/uploads/buildings/foguang-temple.jpg',
        'images' => json_encode([
            '/uploads/buildings/foguang-temple-1.jpg',
            '/uploads/buildings/foguang-temple-2.jpg',
            '/uploads/buildings/foguang-temple-3.jpg'
        ]),
        'location' => '山西省忻州市五台县豆村镇',
        'longitude' => 113.404212,
        'latitude' => 38.916789,
        'ar_model' => '/models/foguang-temple.gltf'
    ],
    [
        'name' => '应县木塔',
        'description' => '应县木塔全名为佛宫寺释迦塔，建于辽清宁二年（1056年），是世界上现存最高最古老的纯木构塔式建筑。塔高67.31米，底层直径30.27米，全塔共使用红松木料3000立方米，2600多吨，整个建筑没有用一根铁钉。',
        'image' => '/uploads/buildings/yingxian-tower.jpg',
        'images' => json_encode([
            '/uploads/buildings/yingxian-tower-1.jpg',
            '/uploads/buildings/yingxian-tower-2.jpg',
            '/uploads/buildings/yingxian-tower-3.jpg'
        ]),
        'location' => '山西省朔州市应县城西北佛宫寺内',
        'longitude' => 113.186547,
        'latitude' => 39.562834,
        'ar_model' => '/models/yingxian-tower.gltf'
    ],
    [
        'name' => '平遥古城墙',
        'description' => '平遥古城墙建于明洪武三年（1370年），是中国现存最完整的古代县城城墙。城墙周长6163米，高约12米，墙顶宽度3-6米不等。城墙上有3000个垛口、72座敌楼，象征孔子三千弟子及七十二贤人。',
        'image' => '/uploads/buildings/pingyao-wall.jpg',
        'images' => json_encode([
            '/uploads/buildings/pingyao-wall-1.jpg',
            '/uploads/buildings/pingyao-wall-2.jpg',
            '/uploads/buildings/pingyao-wall-3.jpg'
        ]),
        'location' => '山西省晋中市平遥县',
        'longitude' => 112.178568,
        'latitude' => 37.195348,
        'ar_model' => '/models/pingyao-wall.gltf'
    ],
    [
        'name' => '悬空寺',
        'description' => '悬空寺建于北魏后期（约公元491年），是国内现存的唯一的佛、道、儒三教合一的独特寺庙。悬空寺原名"玄空阁"，后改为"悬空寺"，是因为整座寺院悬挂在恒山金龙峡西侧翠屏峰的半崖峭壁间。',
        'image' => '/uploads/buildings/xuankong-temple.jpg',
        'images' => json_encode([
            '/uploads/buildings/xuankong-temple-1.jpg',
            '/uploads/buildings/xuankong-temple-2.jpg',
            '/uploads/buildings/xuankong-temple-3.jpg'
        ]),
        'location' => '山西省大同市浑源县恒山金龙峡西侧翠屏峰',
        'longitude' => 113.718956,
        'latitude' => 39.665432,
        'ar_model' => '/models/xuankong-temple.gltf'
    ],
    [
        'name' => '华严寺大雄宝殿',
        'description' => '华严寺大雄宝殿是辽代建筑的代表作，建于辽重熙七年（1038年）。大殿面阔九间，进深五间，单檐歇山顶，是中国现存辽金时期最大的佛殿之一。殿内的辽代塑像和壁画保存完好，艺术价值极高。',
        'image' => '/uploads/buildings/huayan-temple.jpg',
        'images' => json_encode([
            '/uploads/buildings/huayan-temple-1.jpg',
            '/uploads/buildings/huayan-temple-2.jpg',
            '/uploads/buildings/huayan-temple-3.jpg'
        ]),
        'location' => '山西省大同市平城区大西街',
        'longitude' => 113.295678,
        'latitude' => 40.076543,
        'ar_model' => '/models/huayan-temple.gltf'
    ],
    [
        'name' => '双林寺彩塑',
        'description' => '双林寺创建于北齐武平二年（571年），寺内保存着2000余尊明代彩塑，被誉为"彩塑艺术的宝库"。这些彩塑造型生动，色彩绚丽，技艺精湛，是中国古代彩塑艺术的杰出代表。',
        'image' => '/uploads/buildings/shuanglin-temple.jpg',
        'images' => json_encode([
            '/uploads/buildings/shuanglin-temple-1.jpg',
            '/uploads/buildings/shuanglin-temple-2.jpg',
            '/uploads/buildings/shuanglin-temple-3.jpg'
        ]),
        'location' => '山西省晋中市平遥县中都乡桥头村',
        'longitude' => 112.235689,
        'latitude' => 37.156789,
        'ar_model' => '/models/shuanglin-temple.gltf'
    ],
    [
        'name' => '王家大院',
        'description' => '王家大院是清代民居建筑的集大成者，由静升王氏家族经明清两朝、历300余年修建而成，包括五巷六堡一条街，总面积达25万平方米。它以其宏大的规模、精美的雕刻、严谨的布局被誉为"华夏民居第一宅"。',
        'image' => '/uploads/buildings/wang-family.jpg',
        'images' => json_encode([
            '/uploads/buildings/wang-family-1.jpg',
            '/uploads/buildings/wang-family-2.jpg',
            '/uploads/buildings/wang-family-3.jpg'
        ]),
        'location' => '山西省晋中市灵石县静升镇',
        'longitude' => 111.778456,
        'latitude' => 36.848765,
        'ar_model' => '/models/wang-family.gltf'
    ]
];

echo "<div class='info'>准备插入 " . count($testBuildings) . " 条测试数据...</div>";

// 检查表是否存在
$checkTable = "SHOW TABLES LIKE 'buildings'";
$result = mysqli_query($conn, $checkTable);
if (mysqli_num_rows($result) == 0) {
    echo "<div class='error'>数据表 'buildings' 不存在，请先创建表结构！</div>";
    
    // 提供创建表的SQL
    echo "<div class='info'>请执行以下SQL创建表：</div>";
    echo "<pre style='background:#f5f5f5; padding:15px; border:1px solid #ccc; overflow-x:auto;'>";
    echo "CREATE TABLE `buildings` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='建筑/景点表';";
    echo "</pre>";
    
    mysqli_close($conn);
    exit;
}

echo "<div class='success'>数据表 'buildings' 存在，开始插入数据...</div>";

// 准备插入语句
$insertSQL = "INSERT INTO buildings (name, description, image, images, location, longitude, latitude, ar_model) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insertSQL);

if (!$stmt) {
    echo "<div class='error'>准备SQL语句失败: " . mysqli_error($conn) . "</div>";
    mysqli_close($conn);
    exit;
}

$successCount = 0;
$errorCount = 0;
$errors = [];

echo "<table>";
echo "<tr><th>序号</th><th>建筑名称</th><th>状态</th><th>详细信息</th></tr>";

foreach ($testBuildings as $index => $building) {
    // 检查是否已存在相同名称的建筑
    $checkSQL = "SELECT id FROM buildings WHERE name = ?";
    $checkStmt = mysqli_prepare($conn, $checkSQL);
    mysqli_stmt_bind_param($checkStmt, 's', $building['name']);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    
    if (mysqli_num_rows($checkResult) > 0) {
        $row = mysqli_fetch_assoc($checkResult);
        echo "<tr>";
        echo "<td>" . ($index + 1) . "</td>";
        echo "<td>" . htmlspecialchars($building['name']) . "</td>";
        echo "<td style='color: orange;'>已存在</td>";
        echo "<td>ID: " . $row['id'] . " (跳过插入)</td>";
        echo "</tr>";
        continue;
    }
    
    // 绑定参数并执行插入
    mysqli_stmt_bind_param($stmt, 'sssssdds', 
        $building['name'],
        $building['description'],
        $building['image'],
        $building['images'],
        $building['location'],
        $building['longitude'],
        $building['latitude'],
        $building['ar_model']
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $insertId = mysqli_insert_id($conn);
        $successCount++;
        
        echo "<tr>";
        echo "<td>" . ($index + 1) . "</td>";
        echo "<td>" . htmlspecialchars($building['name']) . "</td>";
        echo "<td style='color: green;'>成功</td>";
        echo "<td>插入ID: " . $insertId . "</td>";
        echo "</tr>";
    } else {
        $error = mysqli_stmt_error($stmt);
        $errorCount++;
        $errors[] = $building['name'] . ": " . $error;
        
        echo "<tr>";
        echo "<td>" . ($index + 1) . "</td>";
        echo "<td>" . htmlspecialchars($building['name']) . "</td>";
        echo "<td style='color: red;'>失败</td>";
        echo "<td>" . htmlspecialchars($error) . "</td>";
        echo "</tr>";
    }
}

echo "</table>";

// 关闭语句和连接
mysqli_stmt_close($stmt);
mysqli_close($conn);

// 显示总结
echo "<div class='info'>";
echo "<h3>插入结果总结：</h3>";
echo "<p>成功插入：<strong style='color: green;'>" . $successCount . "</strong> 条</p>";
echo "<p>插入失败：<strong style='color: red;'>" . $errorCount . "</strong> 条</p>";
echo "<p>总计处理：<strong>" . count($testBuildings) . "</strong> 条</p>";
echo "</div>";

if (!empty($errors)) {
    echo "<div class='error'>";
    echo "<h4>错误详情：</h4>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul>";
    echo "</div>";
}

if ($successCount > 0) {
    echo "<div class='success'>";
    echo "<h4>✅ 数据插入完成！</h4>";
    echo "<p>您现在可以：</p>";
    echo "<ul>";
    echo "<li>访问应用首页查看景点列表</li>";
    echo "<li>使用建筑API获取数据：<code>GET /api/manage/buildings</code></li>";
    echo "<li>查看建筑详情：<code>GET /api/manage/buildings?id=1</code></li>";
    echo "</ul>";
    echo "</div>";
}

echo "<div style='margin-top: 30px; padding: 15px; background: #f0f8ff; border: 1px solid #87ceeb;'>";
echo "<h4>🔗 相关链接：</h4>";
echo "<p><a href='/api/manage/buildings' target='_blank'>测试建筑API接口</a></p>";
echo "<p><a href='/api' target='_blank'>查看API文档</a></p>";
echo "<p><a href='test-db.php' target='_blank'>数据库连接测试</a></p>";
echo "</div>";

echo "<script>
setTimeout(function() {
    if (confirm('数据插入完成！是否要查看建筑API接口？')) {
        window.open('/api/manage/buildings', '_blank');
    }
}, 1000);
</script>";
?> 