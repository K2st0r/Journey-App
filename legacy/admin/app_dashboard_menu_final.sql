-- APP数据总览控制台菜单SQL
-- 在智绘日照App管理下添加数据总览页面

INSERT INTO `fa_auth_rule` (`id`, `type`, `pid`, `name`, `title`, `icon`, `url`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`) VALUES
-- APP数据总览控制台（单页面）
(145, 'file', 85, 'app/app_dashboard/index', 'APP数据总览', 'fa fa-tachometer', '', '', '智绘日照APP业务数据总览控制台', 1, NULL, '', '', '', 1704110400, 1704110400, 5, 'normal');