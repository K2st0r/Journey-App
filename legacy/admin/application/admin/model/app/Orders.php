<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 订单模型
 */
class Orders extends BaseApp
{
    // 表名
    protected $name = 'orders';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'order_no', 'user_id', 'total_amount', 'pay_amount', 'freight_amount', 
        'status', 'payment_time', 'delivery_time', 'receive_time', 'address_id', 
        'receiver_name', 'receiver_phone', 'receiver_province', 'receiver_city', 
        'receiver_district', 'receiver_address', 'remark', 'create_time', 'update_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '待付款', '1' => '待发货', '2' => '待收货', '3' => '已完成', '4' => '已取消'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}