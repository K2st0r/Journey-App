-- 删除门票退款管理菜单
-- 如果需要删除之前安装的退款管理菜单，请执行此SQL

DELETE FROM `fa_auth_rule` WHERE `id` = 138;

-- 或者使用name方式删除
DELETE FROM `fa_auth_rule` WHERE `name` = 'app/ticket_refunds/index';