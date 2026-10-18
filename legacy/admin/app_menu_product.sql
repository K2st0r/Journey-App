-- 商品管理菜单SQL语句
-- 表结构：fa_user_rule

-- 1. 智慧日照app 主菜单 (如果不存在)
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(100, 0, 'app', '智慧日照App', '智慧日照App管理模块', 1, 1704110400, 1704110400, 100, 'normal');

-- 2. 商城管理 子菜单
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(101, 100, 'mall', '商城管理', '商城相关功能管理', 1, 1704110400, 1704110400, 10, 'normal');

-- 3. 商品列表 子菜单
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(102, 101, 'app/product', '商品列表', '商品管理列表', 1, 1704110400, 1704110400, 1, 'normal');

-- 4. 商品管理相关操作权限
-- 查看商品列表
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(103, 102, 'app/product/index', '查看商品', '查看商品列表', 0, 1704110400, 1704110400, 1, 'normal');

-- 添加商品
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(104, 102, 'app/product/add', '添加商品', '添加新商品', 0, 1704110400, 1704110400, 2, 'normal');

-- 编辑商品
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(105, 102, 'app/product/edit', '编辑商品', '编辑商品信息', 0, 1704110400, 1704110400, 3, 'normal');

-- 删除商品
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(106, 102, 'app/product/del', '删除商品', '删除商品记录', 0, 1704110400, 1704110400, 4, 'normal');

-- 批量操作
INSERT INTO `fa_user_rule` (`id`, `pid`, `name`, `title`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
(107, 102, 'app/product/multi', '批量操作', '批量操作商品', 0, 1704110400, 1704110400, 5, 'normal');