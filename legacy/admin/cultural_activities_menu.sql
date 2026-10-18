-- 文化活动管理菜单SQL
-- 插入到 fa_auth_rule 表

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(149, 'file', 85, 'app/cultural_activities', '活动管理', 'fa fa-calendar', '', '', '文化活动管理功能', 1, NULL, '', 'hdgl', 'huodongguanli', 1754651000, 1754651000, 25, 'normal'),
(150, 'file', 149, 'app/cultural_activities/index', '活动列表', 'fa fa-list', '', '', '查看文化活动列表', 1, NULL, '', 'hdlb', 'huodongliebiao', 1754651000, 1754651000, 1, 'normal'),
(151, 'file', 149, 'app/cultural_activities/add', '添加活动', 'fa fa-plus', '', '', '添加新文化活动', 0, NULL, '', 'tjhd', 'tianjiahudong', 1754651000, 1754651000, 2, 'normal'),
(152, 'file', 149, 'app/cultural_activities/edit', '编辑活动', 'fa fa-edit', '', '', '编辑文化活动信息', 0, NULL, '', 'bjhd', 'bianjihuodong', 1754651000, 1754651000, 3, 'normal'),
(153, 'file', 149, 'app/cultural_activities/del', '删除活动', 'fa fa-trash', '', '', '删除文化活动记录', 0, NULL, '', 'schd', 'shanchuhuodong', 1754651000, 1754651000, 4, 'normal'),
(154, 'file', 149, 'app/cultural_activities/multi', '批量操作', 'fa fa-list', '', '', '批量操作文化活动', 0, NULL, '', 'plcz', 'piliangoaozuo', 1754651000, 1754651000, 5, 'normal');
