<?php
/**
 * 论坛分类管理菜单安装脚本
 */

// 引入FastAdmin配置
require_once dirname(__DIR__) . '/application/config.php';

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

    echo "<h2>论坛分类管理菜单安装</h2>";

    // 检查菜单是否已存在
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}auth_rule WHERE name = 'app/forum_categories'");
    $stmt->execute();
    $exists = $stmt->fetchColumn();

    if ($exists > 0) {
        echo "<p style='color: orange;'>⚠️ 论坛分类管理菜单已存在，跳过安装</p>";
    } else {
        // 执行菜单插入
        $menuSql = "INSERT INTO `{$config['prefix']}auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- 论坛分类管理主菜单
(139, 'file', 118, 'app/forum_categories', '分类管理', 'fa fa-tags', '', '', '论坛分类管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal'),

-- 论坛分类管理子菜单
(140, 'file', 139, 'app/forum_categories/index', '分类列表', 'fa fa-list', '', '', '查看论坛分类列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal'),
(141, 'file', 139, 'app/forum_categories/add', '添加分类', 'fa fa-plus', '', '', '添加新论坛分类', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal'),
(142, 'file', 139, 'app/forum_categories/edit', '编辑分类', 'fa fa-edit', '', '', '编辑论坛分类信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal'),
(143, 'file', 139, 'app/forum_categories/del', '删除分类', 'fa fa-trash', '', '', '删除论坛分类记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal'),
(144, 'file', 139, 'app/forum_categories/multi', '批量操作', 'fa fa-list', '', '', '批量操作论坛分类', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal')";

        $pdo->exec($menuSql);
        echo "<p style='color: green;'>✅ 论坛分类管理菜单安装成功</p>";
    }

    // 为超级管理员分配权限
    $stmt = $pdo->prepare("SELECT id FROM {$config['prefix']}admin WHERE username = 'admin' LIMIT 1");
    $stmt->execute();
    $adminId = $stmt->fetchColumn();

    if ($adminId) {
        // 获取管理员当前权限
        $stmt = $pdo->prepare("SELECT rules FROM {$config['prefix']}admin WHERE id = ?");
        $stmt->execute([$adminId]);
        $currentRules = $stmt->fetchColumn();
        
        $rulesArray = $currentRules ? explode(',', $currentRules) : [];
        $newRules = ['139', '140', '141', '142', '143', '144'];
        
        // 合并权限，避免重复
        $allRules = array_unique(array_merge($rulesArray, $newRules));
        $newRulesString = implode(',', $allRules);
        
        // 更新管理员权限
        $stmt = $pdo->prepare("UPDATE {$config['prefix']}admin SET rules = ? WHERE id = ?");
        $stmt->execute([$newRulesString, $adminId]);
        echo "<p style='color: green;'>✅ 超级管理员权限更新成功</p>";
    }

    // 清除缓存
    $cacheFiles = [
        dirname(__DIR__) . '/runtime/cache/auth_rule.php',
        dirname(__DIR__) . '/runtime/temp/'
    ];

    foreach ($cacheFiles as $file) {
        if (is_file($file)) {
            unlink($file);
        } elseif (is_dir($file)) {
            $files = glob($file . '*');
            foreach ($files as $f) {
                if (is_file($f)) {
                    unlink($f);
                }
            }
        }
    }
    
    echo "<p style='color: green;'>✅ 缓存清除成功</p>";
    echo "<p style='color: blue;'>🎉 论坛分类管理模块安装完成！请刷新后台页面查看菜单。</p>";
    echo "<p><strong>菜单位置：</strong>智绘日照App管理 → 社区管理 → 论坛管理 → 分类管理</p>";
    echo "<p><a href='/admin.php' style='color: #007cba; text-decoration: underline;'>返回后台首页</a></p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ 数据库连接失败: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ 安装失败: " . $e->getMessage() . "</p>";
}
?>