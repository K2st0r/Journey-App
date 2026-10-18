-- 商品管理菜单SQL语句（正确版本）
-- 表结构：fa_auth_rule

-- 1. 智慧日照app 主菜单 (如果不存在)
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1000, 'file', 0, 'app', '智慧日照App', 'fa fa-mobile', '', '', '智慧日照App管理模块', 1, NULL, '', 'zhrzapp', 'zhihuirizhaoapp', 1704110400, 1704110400, 100, 'normal');

-- 2. 商城管理 子菜单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1001, 'file', 1000, 'app/mall', '商城管理', 'fa fa-shopping-cart', '', '', '商城相关功能管理', 1, NULL, '', 'scgl', 'shangchengguanli', 1704110400, 1704110400, 10, 'normal');

-- 3. 商品列表 子菜单
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1002, 'file', 1001, 'app/product', '商品列表', 'fa fa-list', '', '', '商品管理列表', 1, NULL, '', 'splb', 'shangpinliebiao', 1704110400, 1704110400, 1, 'normal');

-- 4. 商品管理相关操作权限
-- 查看商品列表
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1003, 'file', 1002, 'app/product/index', 'View', 'fa fa-circle-o', '', '', '查看商品列表', 0, NULL, '', '', '', 1704110400, 1704110400, 1, 'normal');

-- 添加商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1004, 'file', 1002, 'app/product/add', 'Add', 'fa fa-circle-o', '', '', '添加新商品', 0, NULL, '', '', '', 1704110400, 1704110400, 2, 'normal');

-- 编辑商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1005, 'file', 1002, 'app/product/edit', 'Edit', 'fa fa-circle-o', '', '', '编辑商品信息', 0, NULL, '', '', '', 1704110400, 1704110400, 3, 'normal');

-- 删除商品
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1006, 'file', 1002, 'app/product/del', 'Del', 'fa fa-circle-o', '', '', '删除商品记录', 0, NULL, '', '', '', 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(1007, 'file', 1002, 'app/product/multi', 'Multi', 'fa fa-circle-o', '', '', '批量操作商品', 0, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');