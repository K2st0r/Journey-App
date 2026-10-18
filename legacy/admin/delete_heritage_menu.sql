-- 删除文物管理菜单SQL (如果需要清理)
-- 从 fa_auth_rule 表中删除

DELETE FROM `fa_auth_rule` WHERE `id` IN (155, 156, 157, 158, 159, 160);

-- 或者按名称删除
-- DELETE FROM `fa_auth_rule` WHERE `name` LIKE 'app/heritage%';
