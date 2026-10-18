-- 清理错误添加到 fa_user_rule 表中的菜单数据

-- 删除商品相关的错误菜单数据（如果存在）
DELETE FROM `fa_user_rule` WHERE `id` IN (100, 101, 102, 103, 104, 105, 106, 107);

-- 或者根据名称删除
DELETE FROM `fa_user_rule` WHERE `name` IN ('app', 'mall', 'app/product', 'app/product/index', 'app/product/add', 'app/product/edit', 'app/product/del', 'app/product/multi');

-- 或者根据标题删除
DELETE FROM `fa_user_rule` WHERE `title` IN ('智慧日照App', '商城管理', '商品列表', '查看商品', '添加商品', '编辑商品', '删除商品', '批量操作');

-- 检查是否还有相关数据
SELECT * FROM `fa_user_rule` WHERE `name` LIKE '%app%' OR `name` LIKE '%product%' OR `title` LIKE '%商品%' OR `title` LIKE '%商城%';