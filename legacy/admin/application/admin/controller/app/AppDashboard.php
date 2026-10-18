<?php

namespace app\admin\controller\app;

use app\common\controller\Backend;
use think\Db;
use fast\Date;

/**
 * APP数据总览控制台
 *
 * @icon   fa fa-tachometer
 * @remark 智绘日照APP业务数据总览，展示核心业务指标和趋势分析
 */
class AppDashboard extends Backend
{

    /**
     * 查看
     */
    public function index()
    {
        try {
            \think\Db::execute("SET @@sql_mode='';");
        } catch (\Exception $e) {
            // 忽略SQL模式设置错误
        }

        // 时间范围设置
        $column = [];
        $starttime = Date::unixtime('day', -6);
        $endtime = Date::unixtime('day', 0, 'end');

        // 构建日期数组
        for ($time = $starttime; $time <= $endtime;) {
            $column[] = date("Y-m-d", $time);
            $time += 86400;
        }

        // 初始化默认值
        $totalAppUsers = $todayAppUsers = $weekAppUsers = 0;
        $totalProducts = $activeProducts = $totalOrders = $todayOrders = 0;
        $totalSales = $todayOrderAmount = $thisWeekOrders = 0;
        $totalBuildings = $activeBuildings = $totalTickets = 0;
        $totalTicketOrders = $todayTicketOrders = $ticketRevenue = 0;
        $totalRefunds = $todayRefunds = $totalRefundAmount = $pendingRefunds = 0;
        $totalPosts = $todayPosts = $totalReplies = $todayReplies = 0;
        $totalCategories = $totalAddresses = 0;
        $totalHeritage = $newHeritage = $featuredHeritage = $todayHeritage = 0;
        $userGrowthRate = $orderGrowthRate = $refundRate = 0;
        
        // 初始化趋势数据
        $userTrendData = array_fill_keys($column, 0);
        $orderTrendData = array_fill_keys($column, 0);
        $postTrendData = array_fill_keys($column, 0);
        $heritageTrendData = array_fill_keys($column, 0);

        // 尝试连接数据库并获取数据
        try {
            // 尝试连接app数据库，如果失败则使用默认数据库
            try {
                $appDb = Db::connect('app');
                $appDb->query("SELECT 1");
            } catch (\Exception $e) {
                $appDb = Db();
            }

            // === 用户数据统计 ===
            try {
                // 检测字段名和字段类型
                $userTimeField = 'create_time';
                $isTimestampField = false;
                
                try {
                    $fields = $appDb->query("SHOW COLUMNS FROM users");
                    foreach ($fields as $field) {
                        if ($field['Field'] == 'jointime') {
                            $userTimeField = 'jointime';
                            $isTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'createtime') {
                            $userTimeField = 'createtime';
                            $isTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'create_time') {
                            $userTimeField = 'create_time';
                            $isTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    // 使用默认字段名
                }

                $totalAppUsers = $appDb->table('users')->count();
                
                // 根据字段类型选择查询方式
                if ($isTimestampField) {
                    // Unix时间戳字段查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    $weekAgo = strtotime('-7 days', $today);
                    
                    $todayAppUsers = $appDb->table('users')
                        ->where($userTimeField, 'between', [$today, $todayEnd])
                        ->count();
                    
                    $weekAppUsers = $appDb->table('users')
                        ->where($userTimeField, '>', $weekAgo)
                        ->count();
                } else {
                    // 日期时间字符串字段查询
                    $todayStr = date('Y-m-d');
                    $weekAgoStr = date('Y-m-d', strtotime('-7 days'));
                    
                    $todayAppUsers = $appDb->table('users')
                        ->whereRaw("DATE({$userTimeField}) = '{$todayStr}'")
                        ->count();
                    
                    $weekAppUsers = $appDb->table('users')
                        ->whereRaw("DATE({$userTimeField}) >= '{$weekAgoStr}'")
                        ->count();
                }
                    
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 商城数据统计 ===
            try {
                $totalProducts = $appDb->table('product')->count();
                $activeProducts = $appDb->table('product')->where('status', 1)->count();
                $totalOrders = $appDb->table('orders')->count();
                
                // 检测订单表时间字段类型
                $orderTimeField = 'create_time';
                $isOrderTimestampField = false;
                
                try {
                    $fields = $appDb->query("SHOW COLUMNS FROM orders");
                    foreach ($fields as $field) {
                        if ($field['Field'] == 'createtime') {
                            $orderTimeField = 'createtime';
                            $isOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'create_time') {
                            $orderTimeField = 'create_time';
                            $isOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'created_at') {
                            $orderTimeField = 'created_at';
                            $isOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    // 使用默认字段名
                }
                
                // 根据字段类型选择查询方式
                if ($isOrderTimestampField) {
                    // Unix时间戳字段查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    $weekAgo = strtotime('-7 days', $today);
                    
                    $todayOrders = $appDb->table('orders')
                        ->where($orderTimeField, 'between', [$today, $todayEnd])
                        ->count();
                        
                    $thisWeekOrders = $appDb->table('orders')
                        ->where($orderTimeField, '>', $weekAgo)
                        ->count();
                        
                    $todayOrderAmount = $appDb->table('orders')
                        ->where($orderTimeField, 'between', [$today, $todayEnd])
                        ->sum('total_amount') ?: 0;
                } else {
                    // 日期时间字符串字段查询
                    $todayStr = date('Y-m-d');
                    $weekAgoStr = date('Y-m-d', strtotime('-7 days'));
                    
                    $todayOrders = $appDb->table('orders')
                        ->whereRaw("DATE({$orderTimeField}) = '{$todayStr}'")
                        ->count();
                        
                    $thisWeekOrders = $appDb->table('orders')
                        ->whereRaw("DATE({$orderTimeField}) >= '{$weekAgoStr}'")
                        ->count();
                        
                    $todayOrderAmount = $appDb->table('orders')
                        ->whereRaw("DATE({$orderTimeField}) = '{$todayStr}'")
                        ->sum('total_amount') ?: 0;
                }
                
                $totalSales = $appDb->table('orders')
                    ->where('status', 'in', [2, 3])
                    ->sum('total_amount') ?: 0;
                    
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 景点门票数据统计 ===
            try {
                $totalBuildings = $appDb->table('buildings')->count();
                $activeBuildings = $appDb->table('buildings')->where('status', 1)->count();
                $totalTickets = $appDb->table('tickets')->count();
                $totalTicketOrders = $appDb->table('ticket_orders')->count();
                
                // 检测门票订单表时间字段类型
                $ticketOrderTimeField = 'created_at';
                $isTicketOrderTimestampField = false;
                
                try {
                    $fields = $appDb->query("SHOW COLUMNS FROM ticket_orders");
                    foreach ($fields as $field) {
                        if ($field['Field'] == 'createtime') {
                            $ticketOrderTimeField = 'createtime';
                            $isTicketOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'create_time') {
                            $ticketOrderTimeField = 'create_time';
                            $isTicketOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'created_at') {
                            $ticketOrderTimeField = 'created_at';
                            $isTicketOrderTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    // 使用默认字段名
                }
                
                // 根据字段类型选择查询方式
                if ($isTicketOrderTimestampField) {
                    // Unix时间戳字段查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    
                    $todayTicketOrders = $appDb->table('ticket_orders')
                        ->where($ticketOrderTimeField, 'between', [$today, $todayEnd])
                        ->count();
                } else {
                    // 日期时间字符串字段查询
                    $todayStr = date('Y-m-d');
                    
                    $todayTicketOrders = $appDb->table('ticket_orders')
                        ->whereRaw("DATE({$ticketOrderTimeField}) = '{$todayStr}'")
                        ->count();
                }
                
                $ticketRevenue = $appDb->table('ticket_orders')
                    ->where('status', 'in', [2, 7])
                    ->sum('total_price') ?: 0;
                    
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 退款数据统计 ===
            try {
                $totalRefunds = $appDb->table('ticket_refunds')->count();
                $totalRefundAmount = $appDb->table('ticket_refunds')
                    ->where('status', 2)
                    ->sum('refund_amount') ?: 0;
                $pendingRefunds = $appDb->table('ticket_refunds')
                    ->where('status', 'in', [0, 1])
                    ->count();
                $refundRate = $totalTicketOrders > 0 ? round($totalRefunds / $totalTicketOrders * 100, 2) : 0;
                
                // 今日退款数据（使用与门票订单相同的时间字段处理方式）
                if ($isTicketOrderTimestampField) {
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    $todayRefunds = $appDb->table('ticket_refunds')
                        ->where($ticketOrderTimeField, 'between', [$today, $todayEnd])
                        ->count();
                } else {
                    $todayStr = date('Y-m-d');
                    $todayRefunds = $appDb->table('ticket_refunds')
                        ->whereRaw("DATE({$ticketOrderTimeField}) = '{$todayStr}'")
                        ->count();
                }
            } catch (\Exception $e) {
                $todayRefunds = 0;
                // 保持默认值
            }

            // === 社区数据统计 ===
            try {
                $totalPosts = $appDb->table('forum_posts')->count();
                $totalReplies = $appDb->table('forum_replies')->count();
                $totalCategories = $appDb->table('forum_categories')->count();
                $totalAddresses = $appDb->table('address')->count();
                
                // 检测帖子表时间字段类型
                $postTimeField = 'create_time';
                $isPostTimestampField = false;
                
                try {
                    $fields = $appDb->query("SHOW COLUMNS FROM forum_posts");
                    foreach ($fields as $field) {
                        if ($field['Field'] == 'createtime') {
                            $postTimeField = 'createtime';
                            $isPostTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'create_time') {
                            $postTimeField = 'create_time';
                            $isPostTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'created_at') {
                            $postTimeField = 'created_at';
                            $isPostTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    // 使用默认字段名
                }
                
                // 根据字段类型选择查询方式
                if ($isPostTimestampField) {
                    // Unix时间戳字段查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    
                    $todayPosts = $appDb->table('forum_posts')
                        ->where($postTimeField, 'between', [$today, $todayEnd])
                        ->count();
                        
                    $todayReplies = $appDb->table('forum_replies')
                        ->where($postTimeField, 'between', [$today, $todayEnd])
                        ->count();
                } else {
                    // 日期时间字符串字段查询
                    $todayStr = date('Y-m-d');
                    
                    $todayPosts = $appDb->table('forum_posts')
                        ->whereRaw("DATE({$postTimeField}) = '{$todayStr}'")
                        ->count();
                        
                    $todayReplies = $appDb->table('forum_replies')
                        ->whereRaw("DATE({$postTimeField}) = '{$todayStr}'")
                        ->count();
                }
                    
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 文物数据统计 ===
            try {
                $totalHeritage = $appDb->table('heritage')->count();
                $newHeritage = $appDb->table('heritage')->where('is_new', 1)->count();
                $featuredHeritage = $appDb->table('heritage')->where('is_featured', 1)->count();
                
                // 检测文物表时间字段类型
                $heritageTimeField = 'created_at';
                $isHeritageTimestampField = false;
                
                try {
                    $fields = $appDb->query("SHOW COLUMNS FROM heritage");
                    foreach ($fields as $field) {
                        if ($field['Field'] == 'createtime') {
                            $heritageTimeField = 'createtime';
                            $isHeritageTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'create_time') {
                            $heritageTimeField = 'create_time';
                            $isHeritageTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        } elseif ($field['Field'] == 'created_at') {
                            $heritageTimeField = 'created_at';
                            $isHeritageTimestampField = (strpos($field['Type'], 'int') !== false);
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    // 使用默认字段名
                }
                
                // 根据字段类型选择查询方式
                if ($isHeritageTimestampField) {
                    // Unix时间戳字段查询
                    $today = strtotime(date('Y-m-d'));
                    $todayEnd = $today + 86399;
                    
                    $todayHeritage = $appDb->table('heritage')
                        ->where($heritageTimeField, 'between', [$today, $todayEnd])
                        ->count();
                } else {
                    // 日期时间字符串字段查询
                    $todayStr = date('Y-m-d');
                    
                    $todayHeritage = $appDb->table('heritage')
                        ->whereRaw("DATE({$heritageTimeField}) = '{$todayStr}'")
                        ->count();
                }
                    
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 填充趋势数据 ===
            try {
                // 查询每日用户注册趋势
                foreach ($column as $date) {
                    if ($isTimestampField ?? false) {
                        // Unix时间戳查询
                        $dayStart = strtotime($date);
                        $dayEnd = $dayStart + 86399;
                        $userTrendData[$date] = $appDb->table('users')
                            ->where($userTimeField, 'between', [$dayStart, $dayEnd])
                            ->count();
                    } else {
                        // 日期时间字符串查询
                        $userTrendData[$date] = $appDb->table('users')
                            ->whereRaw("DATE({$userTimeField}) = '{$date}'")
                            ->count();
                    }
                }
                
                // 查询每日订单趋势
                foreach ($column as $date) {
                    if ($isOrderTimestampField ?? false) {
                        // Unix时间戳查询
                        $dayStart = strtotime($date);
                        $dayEnd = $dayStart + 86399;
                        $orderTrendData[$date] = $appDb->table('orders')
                            ->where($orderTimeField, 'between', [$dayStart, $dayEnd])
                            ->count();
                    } else {
                        // 日期时间字符串查询
                        $orderTrendData[$date] = $appDb->table('orders')
                            ->whereRaw("DATE({$orderTimeField}) = '{$date}'")
                            ->count();
                    }
                }
                
                // 查询每日帖子趋势
                foreach ($column as $date) {
                    if ($isPostTimestampField ?? false) {
                        // Unix时间戳查询
                        $dayStart = strtotime($date);
                        $dayEnd = $dayStart + 86399;
                        $postTrendData[$date] = $appDb->table('forum_posts')
                            ->where($postTimeField, 'between', [$dayStart, $dayEnd])
                            ->count();
                    } else {
                        // 日期时间字符串查询
                        $postTrendData[$date] = $appDb->table('forum_posts')
                            ->whereRaw("DATE({$postTimeField}) = '{$date}'")
                            ->count();
                    }
                }
                
                // 查询每日文物趋势
                foreach ($column as $date) {
                    if ($isHeritageTimestampField ?? false) {
                        // Unix时间戳查询
                        $dayStart = strtotime($date);
                        $dayEnd = $dayStart + 86399;
                        $heritageTrendData[$date] = $appDb->table('heritage')
                            ->where($heritageTimeField, 'between', [$dayStart, $dayEnd])
                            ->count();
                    } else {
                        // 日期时间字符串查询
                        $heritageTrendData[$date] = $appDb->table('heritage')
                            ->whereRaw("DATE({$heritageTimeField}) = '{$date}'")
                            ->count();
                    }
                }
                
            } catch (\Exception $e) {
                // 保持默认值
            }

            // === 计算增长率 ===
            try {
                // 计算用户增长率（本周vs上周）
                $lastWeekUsers = 0;
                $lastWeekOrders = 0;
                
                if ($isTimestampField ?? false) {
                    // Unix时间戳查询
                    $twoWeeksAgo = strtotime('-14 days', strtotime(date('Y-m-d')));
                    $oneWeekAgo = strtotime('-7 days', strtotime(date('Y-m-d')));
                    
                    $lastWeekUsers = $appDb->table('users')
                        ->where($userTimeField, 'between', [$twoWeeksAgo, $oneWeekAgo])
                        ->count();
                } else {
                    // 日期时间字符串查询
                    $twoWeeksAgoStr = date('Y-m-d', strtotime('-14 days'));
                    $oneWeekAgoStr = date('Y-m-d', strtotime('-7 days'));
                    
                    $lastWeekUsers = $appDb->table('users')
                        ->whereRaw("DATE({$userTimeField}) BETWEEN '{$twoWeeksAgoStr}' AND '{$oneWeekAgoStr}'")
                        ->count();
                }
                
                $userGrowthRate = $lastWeekUsers > 0 ? round(($weekAppUsers - $lastWeekUsers) / $lastWeekUsers * 100, 1) : 0;
                
                // 计算订单增长率
                if ($isOrderTimestampField ?? false) {
                    $twoWeeksAgo = strtotime('-14 days', strtotime(date('Y-m-d')));
                    $oneWeekAgo = strtotime('-7 days', strtotime(date('Y-m-d')));
                    
                    $lastWeekOrders = $appDb->table('orders')
                        ->where($orderTimeField, 'between', [$twoWeeksAgo, $oneWeekAgo])
                        ->count();
                } else {
                    $twoWeeksAgoStr = date('Y-m-d', strtotime('-14 days'));
                    $oneWeekAgoStr = date('Y-m-d', strtotime('-7 days'));
                    
                    $lastWeekOrders = $appDb->table('orders')
                        ->whereRaw("DATE({$orderTimeField}) BETWEEN '{$twoWeeksAgoStr}' AND '{$oneWeekAgoStr}'")
                        ->count();
                }
                
                $orderGrowthRate = $lastWeekOrders > 0 ? round(($thisWeekOrders - $lastWeekOrders) / $lastWeekOrders * 100, 1) : 0;
                
            } catch (\Exception $e) {
                $userGrowthRate = $orderGrowthRate = 0;
            }

        } catch (\Exception $e) {
            // 如果所有数据库操作都失败，使用默认值
        }

        // 赋值给视图
        $this->view->assign([
            // 用户数据
            'totalAppUsers' => $totalAppUsers,
            'todayAppUsers' => $todayAppUsers,
            'weekAppUsers' => $weekAppUsers,
            'userGrowthRate' => $userGrowthRate,
            
            // 商城数据  
            'totalProducts' => $totalProducts,
            'activeProducts' => $activeProducts,
            'totalOrders' => $totalOrders,
            'todayOrders' => $todayOrders,
            'totalSales' => $totalSales,
            'todayOrderAmount' => $todayOrderAmount,
            'thisWeekOrders' => $thisWeekOrders,
            
            // 景点门票数据
            'totalBuildings' => $totalBuildings,
            'activeBuildings' => $activeBuildings,
            'totalTickets' => $totalTickets,
            'totalTicketOrders' => $totalTicketOrders,
            'todayTicketOrders' => $todayTicketOrders,
            'ticketRevenue' => $ticketRevenue,
            
            // 退款数据
            'totalRefunds' => $totalRefunds,
            'todayRefunds' => $todayRefunds,
            'totalRefundAmount' => $totalRefundAmount,
            'pendingRefunds' => $pendingRefunds,
            'refundRate' => $refundRate,
            
            // 社区数据
            'totalPosts' => $totalPosts,
            'todayPosts' => $todayPosts,
            'totalReplies' => $totalReplies,
            'todayReplies' => $todayReplies,
            'totalCategories' => $totalCategories,
            'totalAddresses' => $totalAddresses,
            
            // 文物数据
            'totalHeritage' => $totalHeritage,
            'newHeritage' => $newHeritage,
            'featuredHeritage' => $featuredHeritage,
            'todayHeritage' => $todayHeritage,
            
            // 增长率
            'orderGrowthRate' => $orderGrowthRate,
        ]);

        // 配置图表数据
        $this->assignconfig('column', $column);
        $this->assignconfig('userTrendData', array_values($userTrendData));
        $this->assignconfig('orderTrendData', array_values($orderTrendData));
        $this->assignconfig('postTrendData', array_values($postTrendData));
        $this->assignconfig('heritageTrendData', array_values($heritageTrendData));

        return $this->view->fetch();
    }
}