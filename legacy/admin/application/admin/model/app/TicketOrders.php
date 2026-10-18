<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 门票订单模型
 */
class TicketOrders extends BaseApp
{
    // 表名
    protected $name = 'ticket_orders';
    
    // 隐藏字段
    protected $hidden = [
        'visitor_id_card'
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'order_no', 'user_id', 'ticket_id', 'quantity', 'total_price', 'visit_date', 
        'visitor_name', 'visitor_phone', 'visitor_id_card', 'status', 'qr_code', 
        'created_at', 'updated_at', 'expire_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '待支付', '1' => '支付中', '2' => '已支付/待使用', '3' => '已取消', '4' => '已过期', '5' => '退款中', '6' => '已退款', '7' => '已使用'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}