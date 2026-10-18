-- 景点管理菜单SQL语句（基于现有fa_auth_rule结构）
-- 在现有的"智绘日照App管理"（ID: 85）下添加景点管理

-- 1. 景点管理 (在智绘日照App管理下)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(105, 'file', 85, 'app/buildings', '景点管理', 'fa fa-building-o', '', '', '景点管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 30, 'normal');

-- 2. 景点列表 (景点管理的主页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(106, 'file', 105, 'app/buildings/index', '景点列表', 'fa fa-list', '', '', '查看景点列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 3. 景点管理相关操作权限
-- 添加景点
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(107, 'file', 105, 'app/buildings/add', '添加景点', 'fa fa-plus', '', '', '添加新景点', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 编辑景点
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(108, 'file', 105, 'app/buildings/edit', '编辑景点', 'fa fa-edit', '', '', '编辑景点信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 删除景点
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(109, 'file', 105, 'app/buildings/del', '删除景点', 'fa fa-trash', '', '', '删除景点记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(110, 'file', 105, 'app/buildings/multi', '批量操作', 'fa fa-list', '', '', '批量操作景点', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');