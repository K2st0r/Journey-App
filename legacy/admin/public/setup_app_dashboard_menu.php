<?php
/**
 * APP数据总览控制台菜单安装脚本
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

    echo "<h2>APP数据总览控制台菜单安装</h2>";

    // 检查菜单是否已存在
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$config['prefix']}auth_rule WHERE name = 'app/app_dashboard/index'");
    $stmt->execute();
    $exists = $stmt->fetchColumn();

    if ($exists > 0) {
        echo "<p style='color: orange;'>⚠️ APP数据总览菜单已存在，跳过安装</p>";
    } else {
        // 执行菜单插入（单页面版本）
        $menuSql = "INSERT INTO `{$config['prefix']}auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- APP数据总览控制台单页面
(145, 'file', 85, 'app/app_dashboard/index', 'APP数据总览', 'fa fa-tachometer', '', '', '智绘日照APP业务数据总览控制台', 1, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal')";

        $pdo->exec($menuSql);
        echo "<p style='color: green;'>✅ APP数据总览菜单安装成功</p>";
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
        $newRules = ['145'];
        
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
    echo "<p style='color: blue;'>🎉 APP数据总览控制台安装完成！请刷新后台页面查看菜单。</p>";
    echo "<p><strong>菜单位置：</strong>智绘日照App管理 → APP数据总览</p>";
    echo "<p><strong>功能特性：</strong></p>";
    echo "<ul>";
    echo "<li>📊 用户数据统计 - 总数、今日新增、本周增长</li>";
    echo "<li>🛒 商城数据分析 - 商品、订单、销售额</li>";  
    echo "<li>🎫 门票业务统计 - 景点、门票、订单收入</li>";
    echo "<li>💬 社区数据展示 - 帖子、回复、分类</li>";
    echo "<li>📈 趋势图表分析 - 最近7天业务趋势</li>";
    echo "<li>⚡ 实时数据更新 - 当日业务指标</li>";
    echo "</ul>";
    echo "<p><a href='/admin.php' style='color: #007cba; text-decoration: underline;'>返回后台首页</a></p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ 数据库连接失败: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ 安装失败: " . $e->getMessage() . "</p>";
}
?>