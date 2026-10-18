-- 删除之前创建的门票订单管理菜单
-- 如果之前安装了完整版菜单，请先执行此删除语句

DELETE FROM `fa_auth_rule` WHERE `id` IN (137, 138, 139, 140, 141, 142);

-- 或者使用name方式删除
DELETE FROM `fa_auth_rule` WHERE `name` IN (
    'app/ticket_orders', 
    'app/ticket_orders/index', 
    'app/ticket_orders/add', 
    'app/ticket_orders/edit', 
    'app/ticket_orders/del', 
    'app/ticket_orders/multi'
);