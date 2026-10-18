<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 商品模型
 */
class Product extends BaseApp
{
    // 表名
    protected $name = 'product';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text',
        'is_featured_text',
        'category_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'category_id', 'price', 'original_price', 'stock', 'sales', 
        'image', 'images', 'description', 'details', 'status', 'create_time', 
        'update_time', 'is_featured', 'sort_order', 'rating'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '下架', '1' => '上架'];
    }

    public function getIsFeaturedList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getCategoryList()
    {
        return ['1' => '趣味文创', '2' => '特产美食', '3' => '特色非遗'];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsFeaturedTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_featured']) ? $data['is_featured'] : '');
        $list = $this->getIsFeaturedList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getCategoryTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['category_id']) ? $data['category_id'] : '');
        $list = $this->getCategoryList();
        return isset($list[$value]) ? $list[$value] : '未知分类';
    }




}