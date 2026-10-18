<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 用户模型
 */
class Users extends BaseApp
{
    // 表名
    protected $name = 'users';
    
    // 隐藏字段
    protected $hidden = [
        'password'
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'username', 'password', 'nickname', 'email', 'phone', 'status', 'create_time', 'update_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '禁用', '1' => '启用'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}