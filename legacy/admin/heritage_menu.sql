-- 文物管理菜单SQL语句
-- 插入到 fa_auth_rule 表中

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(155, 'file', 85, 'app/heritage', '文物管理', 'fa fa-diamond', '', '', '文物管理功能', 1, NULL, '', 'wwgl', 'wenwuguanli', 1754651000, 1754651000, 35, 'normal'),
(156, 'file', 155, 'app/heritage/index', '文物列表', 'fa fa-list', '', '', '查看文物列表', 1, NULL, '', 'wwlb', 'wenwuliebiao', 1754651000, 1754651000, 1, 'normal'),
(157, 'file', 155, 'app/heritage/add', '添加文物', 'fa fa-plus', '', '', '添加新文物', 0, NULL, '', 'tjww', 'tianjiawenwu', 1754651000, 1754651000, 2, 'normal'),
(158, 'file', 155, 'app/heritage/edit', '编辑文物', 'fa fa-edit', '', '', '编辑文物信息', 0, NULL, '', 'bjww', 'bianjiwenwu', 1754651000, 1754651000, 3, 'normal'),
(159, 'file', 155, 'app/heritage/del', '删除文物', 'fa fa-trash', '', '', '删除文物记录', 0, NULL, '', 'scww', 'shanchuwenwu', 1754651000, 1754651000, 4, 'normal'),
(160, 'file', 155, 'app/heritage/multi', '批量操作', 'fa fa-list', '', '', '批量操作文物', 0, NULL, '', 'plcz', 'piliangoaozuo', 1754651000, 1754651000, 5, 'normal');
