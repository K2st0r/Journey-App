-- 删除论坛分类管理菜单
-- 如果需要删除之前安装的论坛分类管理菜单，请执行此SQL

DELETE FROM `fa_auth_rule` WHERE `id` IN (139, 140, 141, 142, 143, 144);

-- 或者使用name方式删除
DELETE FROM `fa_auth_rule` WHERE `name` IN (
    'app/forum_categories', 
    'app/forum_categories/index', 
    'app/forum_categories/add', 
    'app/forum_categories/edit', 
    'app/forum_categories/del', 
    'app/forum_categories/multi'
);