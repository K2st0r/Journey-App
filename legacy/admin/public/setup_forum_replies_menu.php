<?php
/**
 * 论坛评论管理菜单安装页面
 */
// 防止直接访问
defined('ADMIN_PATH') or define('ADMIN_PATH', dirname(dirname(__FILE__)) . DIRECTORY_SEPARATOR);

// 引入ThinkPHP
require_once ADMIN_PATH . 'thinkphp/start.php';

// 数据库配置
$config = include ADMIN_PATH . 'application/database.php';
$dbConfig = $config['default'] ?? $config;

try {
    // 创建PDO连接
    $pdo = new PDO(
        "mysql:host={$dbConfig['hostname']};port={$dbConfig['hostport']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}", 
        $dbConfig['username'], 
        $dbConfig['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>论坛评论管理菜单安装工具</h2>";
    
    // 检查是否已安装
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM fa_auth_rule WHERE name = 'app/forum_replies'");
    $stmt->execute();
    $exists = $stmt->fetchColumn() > 0;
    
    if ($exists) {
        echo "<div style='color: orange;'>⚠️ 论坛评论管理菜单已存在</div><br>";
    } else {
        echo "<div style='color: green;'>✅ 可以安装论坛评论管理菜单</div><br>";
    }
    
    // 如果POST请求，执行安装
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
        try {
            // 菜单数据
            $menus = [
                // 评论管理
                [125, 'file', 118, 'app/forum_replies', '评论管理', 'fa fa-comments-o', '', '', '评论管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 20, 'normal'],
                // 评论列表
                [126, 'file', 125, 'app/forum_replies/index', '评论列表', 'fa fa-list', '', '', '查看评论列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal'],
                // 添加评论
                [127, 'file', 125, 'app/forum_replies/add', '添加评论', 'fa fa-plus', '', '', '添加新评论', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal'],
                // 编辑评论
                [128, 'file', 125, 'app/forum_replies/edit', '编辑评论', 'fa fa-edit', '', '', '编辑评论信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal'],
                // 删除评论
                [129, 'file', 125, 'app/forum_replies/del', '删除评论', 'fa fa-trash', '', '', '删除评论记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal'],
                // 批量操作
                [130, 'file', 125, 'app/forum_replies/multi', '批量操作', 'fa fa-list', '', '', '批量操作评论', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal']
            ];
            
            $pdo->beginTransaction();
            
            // 插入菜单项
            foreach ($menus as $menu) {
                // 检查是否存在
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM fa_auth_rule WHERE id = ?");
                $checkStmt->execute([$menu[0]]);
                if ($checkStmt->fetchColumn() == 0) {
                    $insertStmt = $pdo->prepare("INSERT INTO fa_auth_rule (id, type, pid, name, title, icon, url, condition, remark, ismenu, menutype, extend, py, pinyin, createtime, updatetime, weigh, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $insertStmt->execute($menu);
                }
            }
            
            // 给超级管理员组分配权限
            $adminGroupId = 1; // 超级管理员组ID通常为1
            $stmt = $pdo->prepare("SELECT rules FROM fa_auth_group WHERE id = ?");
            $stmt->execute([$adminGroupId]);
            $currentRules = $stmt->fetchColumn();
            
            if ($currentRules) {
                $rulesArray = explode(',', $currentRules);
                $newRules = [125, 126, 127, 128, 129, 130];
                $rulesArray = array_unique(array_merge($rulesArray, $newRules));
                $newRulesStr = implode(',', $rulesArray);
                
                $updateStmt = $pdo->prepare("UPDATE fa_auth_group SET rules = ? WHERE id = ?");
                $updateStmt->execute([$newRulesStr, $adminGroupId]);
            }
            
            $pdo->commit();
            
            // 清理缓存
            $cacheDir = ADMIN_PATH . 'runtime';
            if (is_dir($cacheDir)) {
                function deleteDir($dir) {
                    if (!is_dir($dir)) return false;
                    $files = array_diff(scandir($dir), array('.', '..'));
                    foreach ($files as $file) {
                        $path = $dir . DIRECTORY_SEPARATOR . $file;
                        is_dir($path) ? deleteDir($path) : unlink($path);
                    }
                    return rmdir($dir);
                }
                
                $subdirs = ['cache', 'log', 'temp'];
                foreach ($subdirs as $subdir) {
                    $path = $cacheDir . DIRECTORY_SEPARATOR . $subdir;
                    if (is_dir($path)) {
                        deleteDir($path);
                        mkdir($path, 0755, true);
                    }
                }
            }
            
            echo "<div style='color: green; margin: 20px 0; padding: 10px; border: 1px solid green; background: #f0fff0;'>";
            echo "✅ 论坛评论管理菜单安装成功！<br>";
            echo "✅ 权限已分配给超级管理员组<br>";
            echo "✅ 缓存已清理<br>";
            echo "请刷新后台页面查看新菜单";
            echo "</div>";
            
        } catch (Exception $e) {
            $pdo->rollback();
            echo "<div style='color: red;'>安装失败: " . $e->getMessage() . "</div>";
        }
    }
    
    echo "<h3>菜单结构预览:</h3>";
    echo "<pre>";
    echo "智绘日照App管理\n";
    echo "  ├── 用户管理\n";
    echo "  ├── 商城管理\n";
    echo "  │   ├── 商品管理\n";
    echo "  │   └── 订单管理\n";
    echo "  ├── 景点管理\n";
    echo "  ├── 门票管理\n";
    echo "  └── 社区管理\n";
    echo "      └── 论坛管理\n";
    echo "          ├── 帖子管理\n";
    echo "          └── 评论管理 (新增)\n";
    echo "              ├── 评论列表\n";
    echo "              ├── 添加评论\n";
    echo "              ├── 编辑评论\n";
    echo "              ├── 删除评论\n";
    echo "              └── 批量操作\n";
    echo "</pre>";
    
    if (!$exists) {
        echo '<form method="post">';
        echo '<button type="submit" name="install" style="background: #5cb85c; color: white; border: none; padding: 10px 20px; cursor: pointer;">安装论坛评论管理菜单</button>';
        echo '</form>';
    }
    
    echo "<h3>后续步骤:</h3>";
    echo "<ol>";
    echo "<li>安装菜单（点击上面的安装按钮）</li>";
    echo "<li>确保控制器文件存在: application/admin/controller/app/ForumReplies.php</li>";
    echo "<li>确保模型文件存在: application/admin/model/app/ForumReplies.php</li>";
    echo "<li>确保视图文件存在: application/admin/view/app/forum_replies/</li>";
    echo "<li>确保JS文件存在: public/assets/js/backend/app/forum_replies.js</li>";
    echo "<li>刷新后台页面查看新菜单</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<div style='color: red;'>数据库连接失败: " . $e->getMessage() . "</div>";
}
?>