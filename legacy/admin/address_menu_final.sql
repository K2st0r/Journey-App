-- 商城地址管理菜单SQL
-- 需要按顺序执行以下SQL语句

-- 1. 地址管理 (三级菜单，与商品管理、订单管理并列)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(131, 'file', 92, 'app/address', '地址管理', 'fa fa-map-marker', '', '', '地址管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 30, 'normal');

-- 2. 地址列表 (页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(132, 'file', 131, 'app/address/index', '地址列表', 'fa fa-list', '', '', '查看地址列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 3. 添加地址 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(133, 'file', 131, 'app/address/add', '添加地址', 'fa fa-plus', '', '', '添加新地址', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 4. 编辑地址 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(134, 'file', 131, 'app/address/edit', '编辑地址', 'fa fa-edit', '', '', '编辑地址信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 5. 删除地址 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(135, 'file', 131, 'app/address/del', '删除地址', 'fa fa-trash', '', '', '删除地址记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 6. 批量操作 (权限节点)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(136, 'file', 131, 'app/address/multi', '批量操作', 'fa fa-list', '', '', '批量操作地址', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');