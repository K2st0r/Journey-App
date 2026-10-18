-- 门票订单管理菜单SQL（单页面版本）
-- 在门票管理下添加订单管理单页面

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- 门票订单管理单页面
(137, 'file', 111, 'app/ticket_orders/index', '订单管理', 'fa fa-shopping-bag', '', '', '门票订单管理', 1, NULL, '', '', '', 1704110400, 1704110400, 10, 'normal');