-- 社区管理论坛帖子管理菜单SQL
-- 需要按顺序执行以下SQL语句

-- 1. 社区管理 (一级菜单)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(117, 'file', 85, 'app/community', '社区管理', 'fa fa-comments', '', '', '社区相关功能管理', 1, NULL, '', '', '', 1704110400, 1704110400, 60, 'normal');

-- 2. 论坛管理 (二级菜单)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(118, 'file', 117, 'app/forum', '论坛管理', 'fa fa-comment', '', '', '论坛管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 10, 'normal');

-- 3. 帖子管理 (三级菜单)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(119, 'file', 118, 'app/forum_posts', '帖子管理', 'fa fa-file-text-o', '', '', '帖子管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 10, 'normal');

-- 4. 帖子列表 (页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(120, 'file', 119, 'app/forum_posts/index', '帖子列表', 'fa fa-list', '', '', '查看帖子列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 5. 添加帖子 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(121, 'file', 119, 'app/forum_posts/add', '添加帖子', 'fa fa-plus', '', '', '添加新帖子', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 6. 编辑帖子 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(122, 'file', 119, 'app/forum_posts/edit', '编辑帖子', 'fa fa-edit', '', '', '编辑帖子信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 7. 删除帖子 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(123, 'file', 119, 'app/forum_posts/del', '删除帖子', 'fa fa-trash', '', '', '删除帖子记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 8. 批量操作 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(124, 'file', 119, 'app/forum_posts/multi', '批量操作', 'fa fa-list', '', '', '批量操作帖子', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');