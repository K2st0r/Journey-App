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
    // FastAdmin 默认连接配置（fa_前缀表）
    'type'            => 'mysql',
    'hostname'        => '127.0.0.1',
    'database'        => 'api_zwolno_icu',
    'username'        => 'api_zwolno_icu',
    'password'        => 'REPLACE_WITH_LOCAL_SECRET',
    'hostport'        => '3306',
    'dsn'             => '',
    'params'          => [],
    'charset'         => 'utf8mb4',
    'prefix'          => 'fa_',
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
    
    // App业务表连接配置（无前缀表）
    'app' => [
        'type'            => 'mysql',
        'hostname'        => '127.0.0.1',
        'database'        => 'api_zwolno_icu',
        'username'        => 'api_zwolno_icu',
        'password'        => 'REPLACE_WITH_LOCAL_SECRET',
        'hostport'        => '3306',
        'charset'         => 'utf8mb4',
        'prefix'          => '',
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