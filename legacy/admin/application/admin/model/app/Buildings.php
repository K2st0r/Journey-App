<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 景点模型
 */
class Buildings extends BaseApp
{
    // 表名
    protected $name = 'buildings';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text',
        'category_text',
        'is_featured_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'description', 'image', 'images', 'location', 'longitude', 'latitude', 
        'ar_model', 'visit_count', 'status', 'create_time', 'update_time', 'category_id', 
        'period', 'is_featured', 'rating', 'tags', 'features', 'opening_hours', 
        'ticket_price', 'suggested_visit_time', 'best_season'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '下架', '1' => '上架'];
    }

    public function getCategoryList()
    {
        return [
            '0' => '全部', 
            '1' => '海滨景观', 
            '2' => '历史古迹', 
            '3' => '山水风光', 
            '4' => '文化场馆', 
            '5' => '宗教建筑', 
            '6' => '乡村旅游', 
            '7' => '现代建筑'
        ];
    }

    public function getIsFeaturedList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getCategoryTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['category_id']) ? $data['category_id'] : '');
        $list = $this->getCategoryList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsFeaturedTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_featured']) ? $data['is_featured'] : '');
        $list = $this->getIsFeaturedList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}