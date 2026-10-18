<?php

// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

return [
    // FastAdmin 默认连接配置（fa_前缀表）- 使用直接配置
    'type'            => 'mysql',
    // 服务器地址
    'hostname'        => '127.0.0.1',
    // 数据库名 - 修改为与app相同的数据库
    'database'        => 'api_zwolno_icu',
    // 用户名 - 修改为与app相同的用户
    'username'        => 'api_zwolno_icu',
    // 密码 - 修改为与app相同的密码
    'password'        => 'REPLACE_WITH_LOCAL_SECRET',
    // 端口
    'hostport'        => '3306',
    // 连接dsn
    'dsn'             => '',
    // 数据库连接参数
    'params'          => [],
    // 数据库编码默认采用 utf8mb4
    'charset'         => 'utf8mb4',
    // 数据库表前缀 - FastAdmin系统表使用fa_前缀
    'prefix'          => 'fa_',
    // 数据库调试模式
    'debug'           => false,
    // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
    'deploy'          => 0,
    // 数据库读写是否分离 主从式有效
    'rw_separate'     => false,
    // 读写分离后 主服务器数量
    'master_num'      => 1,
    // 指定从服务器序号
    'slave_no'        => '',
    // 是否严格检查字段是否存在
    'fields_strict'   => true,
    // 数据集返回类型
    'resultset_type'  => 'array',
    // 自动写入时间戳字段
    'auto_timestamp'  => false,
    // 时间字段取出后的默认时间格式,默认为Y-m-d H:i:s
    'datetime_format' => false,
    // 是否需要进行SQL性能分析
    'sql_explain'     => false,
    
    // App业务表连接配置（无前缀表）- 使用直接配置
    'app' => [
        'type'            => 'mysql',
        'hostname'        => '127.0.0.1',
        'database'        => 'api_zwolno_icu',
        'username'        => 'api_zwolno_icu', 
        'password'        => 'REPLACE_WITH_LOCAL_SECRET',
        'hostport'        => '3306',
        'charset'         => 'utf8mb4',
        'prefix'          => '', // APP业务表无前缀
        'debug'           => false,
        'deploy'          => 0,
        'rw_separate'     => false,
        'master_num'      => 1,
        'slave_no'        => '',
        'fields_strict'   => true,
        'resultset_type'  => 'array',
        'auto_timestamp'  => false,
        'datetime_format' => false,
        'sql_explain'     => false,
    ],
];
