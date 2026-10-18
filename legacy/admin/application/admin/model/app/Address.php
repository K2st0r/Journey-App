<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 收货地址模型
 */
class Address extends BaseApp
{
    // 表名
    protected $name = 'address';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'is_default_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'user_id', 'name', 'phone', 'province', 'city', 'district', 'detail', 'is_default', 'create_time', 'update_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getIsDefaultList()
    {
        return ['0' => '否', '1' => '是'];
    }


    public function getIsDefaultTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_default']) ? $data['is_default'] : '');
        $list = $this->getIsDefaultList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}