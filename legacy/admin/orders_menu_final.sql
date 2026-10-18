-- 订单管理菜单SQL语句（基于现有fa_auth_rule结构）
-- 在现有的"商城管理"（ID: 92）下添加订单管理

-- 1. 订单管理 (在商城管理下)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(99, 'file', 92, 'app/orders', '订单管理', 'fa fa-file-text-o', '', '', '订单管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 20, 'normal');

-- 2. 订单列表 (订单管理的主页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(100, 'file', 99, 'app/orders/index', '订单列表', 'fa fa-list', '', '', '查看订单列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 3. 订单管理相关操作权限
-- 添加订单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(101, 'file', 99, 'app/orders/add', '添加订单', 'fa fa-plus', '', '', '添加新订单', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 编辑订单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(102, 'file', 99, 'app/orders/edit', '编辑订单', 'fa fa-edit', '', '', '编辑订单信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 删除订单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(103, 'file', 99, 'app/orders/del', '删除订单', 'fa fa-trash', '', '', '删除订单记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(104, 'file', 99, 'app/orders/multi', '批量操作', 'fa fa-list', '', '', '批量操作订单', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');