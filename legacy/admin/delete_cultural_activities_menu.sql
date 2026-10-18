-- 删除文化活动管理菜单SQL (如果需要清理)
-- 从 fa_auth_rule 表中删除

DELETE FROM `fa_auth_rule` WHERE `id` IN (149, 150, 151, 152, 153, 154);

-- 或者按名称删除
-- DELETE FROM `fa_auth_rule` WHERE `name` LIKE 'app/cultural_activities%';
