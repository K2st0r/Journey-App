-- 商品管理菜单SQL语句（基于现有fa_auth_rule结构）
-- 在现有的"智绘日照App管理"（ID: 85）下添加商城管理

-- 1. 商城管理 (在智绘日照App管理下)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(92, 'file', 85, 'app/mall', '商城管理', 'fa fa-shopping-cart', '', '', '商城相关功能管理', 1, NULL, '', '', '', 1704110400, 1704110400, 50, 'normal');

-- 2. 商品管理 (在商城管理下)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(93, 'file', 92, 'app/product', '商品管理', 'fa fa-cube', '', '', '商品管理功能', 1, NULL, '', '', '', 1704110400, 1704110400, 10, 'normal');

-- 3. 商品列表 (商品管理的主页面)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(94, 'file', 93, 'app/product/index', '商品列表', 'fa fa-list', '', '', '查看商品列表', 1, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 4. 商品管理相关操作权限
-- 添加商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(95, 'file', 93, 'app/product/add', '添加商品', 'fa fa-plus', '', '', '添加新商品', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 编辑商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(96, 'file', 93, 'app/product/edit', '编辑商品', 'fa fa-edit', '', '', '编辑商品信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 删除商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(97, 'file', 93, 'app/product/del', '删除商品', 'fa fa-trash', '', '', '删除商品记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(98, 'file', 93, 'app/product/multi', '批量操作', 'fa fa-list', '', '', '批量操作商品', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');