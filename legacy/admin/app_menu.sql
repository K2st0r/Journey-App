-- 智绘日照App管理菜单SQL脚本
-- 根据改造计划第三阶段菜单结构设计

-- 插入App管理根菜单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(NULL, 'file', 0, 'app', '智绘日照App管理', 'fa fa-mobile', '', 'App业务数据管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 10, 'normal');

-- 获取刚插入的App根菜单ID
SET @app_root_id = LAST_INSERT_ID();

-- 插入用户管理菜单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(NULL, 'file', @app_root_id, 'app/users', '用户管理', 'fa fa-users', '', 'App用户管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 100, 'normal');

-- 获取用户管理菜单ID
SET @users_menu_id = LAST_INSERT_ID();

-- 插入用户管理子菜单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(NULL, 'file', @users_menu_id, 'app/users/index', '用户列表', 'fa fa-list', '', '', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'),
(NULL, 'file', @users_menu_id, 'app/users/add', '添加用户', 'fa fa-plus', '', '', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'),
(NULL, 'file', @users_menu_id, 'app/users/edit', '编辑用户', 'fa fa-edit', '', '', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'),
(NULL, 'file', @users_menu_id, 'app/users/del', '删除用户', 'fa fa-trash', '', '', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'),
(NULL, 'file', @users_menu_id, 'app/users/multi', '批量操作', 'fa fa-list', '', '', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal');