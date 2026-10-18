<?php
namespace app\admin\model\app;

use think\Model;

class BaseApp extends Model
{
    // 使用app数据库连接
    protected $connection = 'app';
    
    // 自动时间戳（使用datetime类型，匹配数据库字段类型）
    protected $autoWriteTimestamp = 'datetime';
    
    // 定义时间戳字段名（根据你的数据库表结构）
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
}