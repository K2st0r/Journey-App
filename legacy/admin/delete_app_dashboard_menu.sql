-- 删除APP数据总览控制台菜单
-- 如果需要删除之前安装的APP数据总览菜单，请执行此SQL

DELETE FROM `fa_auth_rule` WHERE `id` = 145;

-- 或者使用name方式删除
DELETE FROM `fa_auth_rule` WHERE `name` = 'app/app_dashboard/index';