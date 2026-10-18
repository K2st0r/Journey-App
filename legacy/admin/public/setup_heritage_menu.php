<?php
/**
 * 文物管理菜单安装脚本
 * 
 * 使用方法：
 * 1. 将此文件放在 admin/public/ 目录下
 * 2. 在浏览器中访问：http://your-domain/admin/public/setup_heritage_menu.php
 * 3. 按照提示完成安装
 */

// 设置页面编码
header('Content-Type: text/html; charset=UTF-8');

// 引入FastAdmin配置
define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(dirname(__FILE__)) . DS);

// 简单的HTML样式
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>文物管理菜单安装</title>";
echo "<style>body{font-family: 'Microsoft YaHei', sans-serif; margin: 40px; background: #f5f5f5;} .container{background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);} .success{color: #4CAF50; font-weight: bold;} .error{color: #f44336; font-weight: bold;} .info{color: #2196F3; font-weight: bold;} .warning{color: #ff9800; font-weight: bold;} h1{color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px;} ul{line-height: 1.8;}</style>";
echo "</head><body><div class='container'>";

echo "<h1>🏛️ 文物管理菜单安装程序</h1>";

try {
    // 尝试连接数据库
    $configFile = ROOT_PATH . 'application/database.php';
    if (!file_exists($configFile)) {
        throw new Exception("数据库配置文件不存在: $configFile");
    }
    
    $config = include $configFile;
    $database = $config['database'];
    
    $dsn = "mysql:host={$database['hostname']};dbname={$database['database']};charset={$database['charset']}";
    $pdo = new PDO($dsn, $database['username'], $database['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p class='success'>✅ 数据库连接成功</p>";
    
    // 检查菜单是否已存在
    $checkSql = "SELECT COUNT(*) FROM `{$database['prefix']}auth_rule` WHERE `name` = 'app/heritage'";
    $result = $pdo->query($checkSql)->fetchColumn();
    
    if ($result > 0) {
        echo "<p class='warning'>⚠️ 文物管理菜单已存在，如需重新安装请先删除现有菜单</p>";
        echo "<p>删除SQL: <code>DELETE FROM `{$database['prefix']}auth_rule` WHERE `name` LIKE 'app/heritage%'</code></p>";
    } else {
        // 插入菜单数据
        $sql = "INSERT INTO `{$database['prefix']}auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
        (155, 'file', 85, 'app/heritage', '文物管理', 'fa fa-diamond', '', '', '文物管理功能', 1, NULL, '', 'wwgl', 'wenwuguanli', 1754651000, 1754651000, 35, 'normal'),
        (156, 'file', 155, 'app/heritage/index', '文物列表', 'fa fa-list', '', '', '查看文物列表', 1, NULL, '', 'wwlb', 'wenwuliebiao', 1754651000, 1754651000, 1, 'normal'),
        (157, 'file', 155, 'app/heritage/add', '添加文物', 'fa fa-plus', '', '', '添加新文物', 0, NULL, '', 'tjww', 'tianjiawenwu', 1754651000, 1754651000, 2, 'normal'),
        (158, 'file', 155, 'app/heritage/edit', '编辑文物', 'fa fa-edit', '', '', '编辑文物信息', 0, NULL, '', 'bjww', 'bianjiwenwu', 1754651000, 1754651000, 3, 'normal'),
        (159, 'file', 155, 'app/heritage/del', '删除文物', 'fa fa-trash', '', '', '删除文物记录', 0, NULL, '', 'scww', 'shanchuwenwu', 1754651000, 1754651000, 4, 'normal'),
        (160, 'file', 155, 'app/heritage/multi', '批量操作', 'fa fa-list', '', '', '批量操作文物', 0, NULL, '', 'plcz', 'piliangoaozuo', 1754651000, 1754651000, 5, 'normal')";
        
        $pdo->exec($sql);
        
        echo "<p class='success'>✅ 文物管理菜单安装成功</p>";
        echo "<p class='info'>📝 已添加6条菜单记录 (ID: 155-160)</p>";
    }

    // 清理缓存
    $cacheFiles = [
        '../runtime/cache/admin_menu.php',
        '../runtime/cache/backend_menu.php',
        '../runtime/temp/'
    ];
    
    foreach ($cacheFiles as $file) {
        if (file_exists($file)) {
            if (is_dir($file)) {
                $files = glob($file . '*');
                foreach ($files as $f) {
                    if (is_file($f)) unlink($f);
                }
            } else {
                unlink($file);
            }
            echo "<p class='info'>🗑️ 已清理缓存: $file</p>";
        }
    }

    echo "<h3>📋 菜单结构预览</h3>";
    echo "<ul>";
    echo "<li>📱 智绘日照App管理</li>";
    echo "<ul>";
    echo "<li>🏛️ 文物管理</li>";
    echo "<ul>";
    echo "<li>📋 文物列表 (可见)</li>";
    echo "<li>➕ 添加文物 (隐藏)</li>";
    echo "<li>✏️ 编辑文物 (隐藏)</li>";
    echo "<li>🗑️ 删除文物 (隐藏)</li>";
    echo "<li>📦 批量操作 (隐藏)</li>";
    echo "</ul>";
    echo "</ul>";
    echo "</ul>";

    echo "<div style='background: #e8f5e8; padding: 10px; margin: 20px 0; border-left: 4px solid #4CAF50;'>";
    echo "<h4>✅ 安装完成！</h4>";
    echo "<p><strong>菜单权重:</strong> 35 (位于景点管理和门票管理之间)</p>";
    echo "<p><strong>访问路径:</strong> 智绘日照App管理 → 文物管理 → 文物列表</p>";
    echo "<p><strong>控制器:</strong> app/heritage/index</p>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<p class='error'>❌ 数据库操作失败: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ 安装失败: " . $e->getMessage() . "</p>";
}

echo "<hr><p><strong>注意事项：</strong></p>";
echo "<ul>";
echo "<li>🔑 管理员账户会自动获得所有权限</li>";
echo "<li>📁 确保已创建对应的控制器、模型、视图和JS文件</li>";
echo "<li>🔄 如遇到权限问题，请在后台权限管理中重新分配</li>";
echo "<li>🗂️ 菜单图标使用 Font Awesome 4.x 版本</li>";
echo "</ul>";

echo "</div></body></html>";
?>
