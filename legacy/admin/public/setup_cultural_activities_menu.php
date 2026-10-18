<?php
/**
 * 文化活动管理菜单安装脚本
 */

// 设置执行时间和内存限制
set_time_limit(300);
ini_set('memory_limit', '256M');

echo "<!DOCTYPE html>";
echo "<html><head><title>文化活动管理菜单安装</title>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";
echo "</head><body>";

echo "<h2>📅 文化活动管理菜单安装</h2>";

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

    // 检查是否已存在
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}auth_rule WHERE name = 'app/cultural_activities'");
    $stmt->execute();
    $exists = $stmt->fetchColumn();

    if ($exists > 0) {
        echo "<p class='error'>⚠️ 文化活动管理菜单已存在，跳过安装</p>";
    } else {
        // 执行插入
        $sql = "INSERT INTO `{$config['prefix']}auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
        (149, 'file', 85, 'app/cultural_activities', '活动管理', 'fa fa-calendar', '', '', '文化活动管理功能', 1, NULL, '', 'hdgl', 'huodongguanli', 1754651000, 1754651000, 25, 'normal'),
        (150, 'file', 149, 'app/cultural_activities/index', '活动列表', 'fa fa-list', '', '', '查看文化活动列表', 1, NULL, '', 'hdlb', 'huodongliebiao', 1754651000, 1754651000, 1, 'normal'),
        (151, 'file', 149, 'app/cultural_activities/add', '添加活动', 'fa fa-plus', '', '', '添加新文化活动', 0, NULL, '', 'tjhd', 'tianjiahudong', 1754651000, 1754651000, 2, 'normal'),
        (152, 'file', 149, 'app/cultural_activities/edit', '编辑活动', 'fa fa-edit', '', '', '编辑文化活动信息', 0, NULL, '', 'bjhd', 'bianjihuodong', 1754651000, 1754651000, 3, 'normal'),
        (153, 'file', 149, 'app/cultural_activities/del', '删除活动', 'fa fa-trash', '', '', '删除文化活动记录', 0, NULL, '', 'schd', 'shanchuhuodong', 1754651000, 1754651000, 4, 'normal'),
        (154, 'file', 149, 'app/cultural_activities/multi', '批量操作', 'fa fa-list', '', '', '批量操作文化活动', 0, NULL, '', 'plcz', 'piliangoaozuo', 1754651000, 1754651000, 5, 'normal')";
        
        $pdo->exec($sql);
        
        echo "<p class='success'>✅ 文化活动管理菜单安装成功</p>";
        echo "<p class='info'>📝 已添加6条菜单记录 (ID: 149-154)</p>";
    }

    // 清理缓存
    $cacheFiles = [
        '../runtime/cache/admin_menu.php',
        '../runtime/cache/menu.php'
    ];
    
    foreach ($cacheFiles as $file) {
        if (file_exists($file)) {
            unlink($file);
            echo "<p class='info'>🗑️ 已清理缓存文件: $file</p>";
        }
    }

    echo "<h3>📋 菜单结构预览</h3>";
    echo "<ul>";
    echo "<li>📱 智绘日照App管理</li>";
    echo "<ul>";
    echo "<li>📅 活动管理</li>";
    echo "<ul>";
    echo "<li>📋 活动列表 (可见)</li>";
    echo "<li>➕ 添加活动 (隐藏)</li>";
    echo "<li>✏️ 编辑活动 (隐藏)</li>";
    echo "<li>🗑️ 删除活动 (隐藏)</li>";
    echo "<li>📦 批量操作 (隐藏)</li>";
    echo "</ul>";
    echo "</ul>";
    echo "</ul>";

    echo "<div style='background: #e8f5e8; padding: 10px; margin: 20px 0; border-left: 4px solid #4CAF50;'>";
    echo "<h4>✅ 安装完成！</h4>";
    echo "<p><strong>菜单权重:</strong> 25 (位于用户管理和商城管理之间)</p>";
    echo "<p><strong>访问路径:</strong> 智绘日照App管理 → 活动管理 → 活动列表</p>";
    echo "<p><strong>控制器:</strong> app/cultural_activities/index</p>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<p class='error'>❌ 数据库操作失败: " . $e->getMessage() . "</p>";
}

echo "<p style='margin-top: 30px;'><a href='/admin.php' style='color: #007cba;'>返回后台管理</a></p>";
echo "</body></html>";
?>
