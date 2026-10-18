<?php
// 商品管理菜单设置工具
require_once '../application/common.php';

echo "<h2>商品管理菜单设置工具</h2>";

try {
    echo "<h3>1. 检查菜单是否存在</h3>";
    
    // 检查菜单是否已添加
    $checkMenu = \think\Db::name('auth_rule')->where('name', 'app/product')->find();
    if ($checkMenu) {
        echo "<p style='color:green;'>✅ 商品管理菜单已存在 (ID: {$checkMenu['id']})</p>";
    } else {
        echo "<p style='color:red;'>❌ 商品管理菜单不存在，请先执行 product_menu_final.sql</p>";
        echo "<p><strong>操作步骤：</strong></p>";
        echo "<ol>";
        echo "<li>先删除 fa_user_rule 表中错误添加的菜单记录</li>";
        echo "<li>执行 product_menu_final.sql 添加到 fa_auth_rule 表</li>";
        echo "<li>刷新此页面继续操作</li>";
        echo "</ol>";
        exit;
    }
    
    echo "<h3>2. 清除权限缓存</h3>";
    
    // 清除权限相关缓存
    \think\Cache::clear();
    \think\Cache::rm('__menu__');
    
    // 清除文件缓存
    $cacheDir = ROOT_PATH . 'runtime/cache/';
    if (is_dir($cacheDir)) {
        $files = glob($cacheDir . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
    
    echo "<p style='color:green;'>✅ 权限缓存已清除</p>";
    
    echo "<h3>3. 分配权限给超级管理员用户组</h3>";
    
    // 获取超级管理员组ID (通常是1)
    $adminGroup = \think\Db::name('auth_group')->where('id', 1)->find();
    if (!$adminGroup) {
        echo "<p style='color:red;'>❌ 未找到超级管理员用户组</p>";
        exit;
    }
    
    echo "<p>找到管理员组: {$adminGroup['name']} (ID: {$adminGroup['id']})</p>";
    
    // 获取所有商品相关的权限ID
    $productRules = \think\Db::name('auth_rule')
        ->where('name', 'like', 'app%')
        ->whereOr('name', 'like', '%product%')
        ->field('id,name,title')
        ->select();
    
    if (!$productRules) {
        echo "<p style='color:red;'>❌ 未找到商品相关权限节点</p>";
        exit;
    }
    
    $ruleIds = [];
    echo "<p>找到以下权限节点：</p>";
    echo "<ul>";
    foreach ($productRules as $rule) {
        echo "<li>ID: {$rule['id']}, Name: {$rule['name']}, Title: {$rule['title']}</li>";
        $ruleIds[] = $rule['id'];
    }
    echo "</ul>";
    
    // 获取现有权限
    $existingRules = $adminGroup['rules'] ? explode(',', $adminGroup['rules']) : [];
    
    // 合并权限ID
    $allRules = array_unique(array_merge($existingRules, $ruleIds));
    $newRulesStr = implode(',', $allRules);
    
    // 更新管理员组权限
    $result = \think\Db::name('auth_group')->where('id', 1)->update([
        'rules' => $newRulesStr,
        'updatetime' => time()
    ]);
    
    if ($result !== false) {
        echo "<p style='color:green;'>✅ 权限分配成功</p>";
        echo "<p>管理员组新的权限字符串: {$newRulesStr}</p>";
    } else {
        echo "<p style='color:red;'>❌ 权限分配失败</p>";
    }
    
    echo "<h3>4. 验证设置</h3>";
    
    // 检查控制器文件是否存在
    $controllerFile = ROOT_PATH . 'application/admin/controller/app/Product.php';
    if (file_exists($controllerFile)) {
        echo "<p style='color:green;'>✅ 商品控制器文件存在</p>";
    } else {
        echo "<p style='color:red;'>❌ 商品控制器文件不存在: {$controllerFile}</p>";
    }
    
    // 检查模型文件是否存在
    $modelFile = ROOT_PATH . 'application/admin/model/app/Product.php';
    if (file_exists($modelFile)) {
        echo "<p style='color:green;'>✅ 商品模型文件存在</p>";
    } else {
        echo "<p style='color:red;'>❌ 商品模型文件不存在: {$modelFile}</p>";
    }
    
    // 检查视图文件是否存在
    $viewDir = ROOT_PATH . 'application/admin/view/app/product/';
    if (is_dir($viewDir)) {
        echo "<p style='color:green;'>✅ 商品视图目录存在</p>";
        $viewFiles = ['index.html', 'add.html', 'edit.html'];
        foreach ($viewFiles as $viewFile) {
            if (file_exists($viewDir . $viewFile)) {
                echo "<p style='color:green;'>✅ 视图文件存在: {$viewFile}</p>";
            } else {
                echo "<p style='color:red;'>❌ 视图文件不存在: {$viewFile}</p>";
            }
        }
    } else {
        echo "<p style='color:red;'>❌ 商品视图目录不存在: {$viewDir}</p>";
    }
    
    // 检查JS文件是否存在
    $jsFile = ROOT_PATH . 'public/assets/js/backend/app/product.js';
    if (file_exists($jsFile)) {
        echo "<p style='color:green;'>✅ 商品JS文件存在</p>";
    } else {
        echo "<p style='color:red;'>❌ 商品JS文件不存在: {$jsFile}</p>";
    }
    
    echo "<h3>5. 完成设置</h3>";
    echo "<div style='background:#e8f5e8;padding:15px;border-radius:5px;'>";
    echo "<p><strong>设置完成！请按以下步骤操作：</strong></p>";
    echo "<ol>";
    echo "<li><strong style='color:red;'>退出后台并重新登录</strong>（重要！）</li>";
    echo "<li>登录后在左侧菜单中查找 '智慧日照App' > '商城管理' > '商品列表'</li>";
    echo "<li>如果仍然看不到，请刷新浏览器缓存 (Ctrl+F5)</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (\Exception $e) {
    echo "<p style='color:red;'>❌ 设置过程中出现错误: " . $e->getMessage() . "</p>";
    echo "<p>详细错误信息: " . $e->getFile() . ":" . $e->getLine() . "</p>";
}
?>