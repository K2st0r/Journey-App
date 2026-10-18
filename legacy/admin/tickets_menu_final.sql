-- 门票管理菜单SQL语句（基于现有fa_auth_rule结构）
-- 在现有的"智绘日照App管理"（ID: 85）下添加门票管理

-- 1. 门票管理 (在智绘日照App管理下)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(111, 'file', 85, 'app/tickets', '门票管理', 'fa fa-ticket', '', '', '门票管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 40, 'normal');

-- 2. 门票列表 (门票管理的主页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(112, 'file', 111, 'app/tickets/index', '门票列表', 'fa fa-list', '', '', '查看门票列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 3. 门票管理相关操作权限
-- 添加门票
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(113, 'file', 111, 'app/tickets/add', '添加门票', 'fa fa-plus', '', '', '添加新门票', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 编辑门票
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(114, 'file', 111, 'app/tickets/edit', '编辑门票', 'fa fa-edit', '', '', '编辑门票信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 删除门票
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(115, 'file', 111, 'app/tickets/del', '删除门票', 'fa fa-trash', '', '', '删除门票记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(116, 'file', 111, 'app/tickets/multi', '批量操作', 'fa fa-list', '', '', '批量操作门票', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');