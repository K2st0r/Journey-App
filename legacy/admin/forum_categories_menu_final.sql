-- 论坛分类管理菜单SQL
-- 在论坛管理下添加论坛分类管理模块

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- 论坛分类管理主菜单
(139, 'file', 118, 'app/forum_categories', '分类管理', 'fa fa-tags', '', '', '论坛分类管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal'),

-- 论坛分类管理子菜单
(140, 'file', 139, 'app/forum_categories/index', '分类列表', 'fa fa-list', '', '', '查看论坛分类列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal'),
(141, 'file', 139, 'app/forum_categories/add', '添加分类', 'fa fa-plus', '', '', '添加新论坛分类', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal'),
(142, 'file', 139, 'app/forum_categories/edit', '编辑分类', 'fa fa-edit', '', '', '编辑论坛分类信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal'),
(143, 'file', 139, 'app/forum_categories/del', '删除分类', 'fa fa-trash', '', '', '删除论坛分类记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal'),
(144, 'file', 139, 'app/forum_categories/multi', '批量操作', 'fa fa-list', '', '', '批量操作论坛分类', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');