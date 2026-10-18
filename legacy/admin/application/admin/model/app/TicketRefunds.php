<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 门票退款模型
 */
class TicketRefunds extends BaseApp
{
    // 表名
    protected $name = 'ticket_refunds';
    
    // 隐藏字段
    protected $hidden = [
        'refund_no'
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'order_no', 'user_id', 'refund_no', 'refund_amount', 'status', 'reason', 
        'refund_time', 'created_at', 'updated_at', 'remark'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '申请中', '1' => '退款中', '2' => '已退款', '3' => '退款失败'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}