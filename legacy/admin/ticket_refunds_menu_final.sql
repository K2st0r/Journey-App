-- 门票退款管理菜单SQL（单页面版本）
-- 在门票管理下添加退款管理单页面

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- 门票退款管理单页面
(138, 'file', 111, 'app/ticket_refunds/index', '退款管理', 'fa fa-undo', '', '', '门票退款管理', 1, NULL, '', '', '', 1704110400, 1704110400, 20, 'normal');