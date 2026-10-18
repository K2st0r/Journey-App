<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 门票模型
 */
class Tickets extends BaseApp
{
    // 表名
    protected $name = 'tickets';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text',
        'is_vip_text',
        'is_discount_text',
        'is_holiday_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'category_id', 'price', 'description', 'stock', 'daily_limit', 
        'status', 'badge', 'is_vip', 'is_discount', 'is_holiday', 
        'start_date', 'end_date', 'created_at', 'updated_at'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '停售', '1' => '在售'];
    }

    public function getBadgeList()
    {
        return ['特享', '优惠', '热销', '假日'];
    }

    public function getVipList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getDiscountList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getHolidayList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsVipTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_vip']) ? $data['is_vip'] : '');
        $list = $this->getVipList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsDiscountTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_discount']) ? $data['is_discount'] : '');
        $list = $this->getDiscountList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsHolidayTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_holiday']) ? $data['is_holiday'] : '');
        $list = $this->getHolidayList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}