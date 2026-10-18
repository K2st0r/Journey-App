-- 论坛评论管理菜单SQL
-- 需要按顺序执行以下SQL语句

-- 1. 评论管理 (三级菜单，与帖子管理并列)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(125, 'file', 118, 'app/forum_replies', '评论管理', 'fa fa-comments-o', '', '', '评论管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 20, 'normal');

-- 2. 评论列表 (页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(126, 'file', 125, 'app/forum_replies/index', '评论列表', 'fa fa-list', '', '', '查看评论列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 3. 添加评论 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(127, 'file', 125, 'app/forum_replies/add', '添加评论', 'fa fa-plus', '', '', '添加新评论', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 4. 编辑评论 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(128, 'file', 125, 'app/forum_replies/edit', '编辑评论', 'fa fa-edit', '', '', '编辑评论信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 5. 删除评论 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(129, 'file', 125, 'app/forum_replies/del', '删除评论', 'fa fa-trash', '', '', '删除评论记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 6. 批量操作 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(130, 'file', 125, 'app/forum_replies/multi', '批量操作', 'fa fa-list', '', '', '批量操作评论', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');