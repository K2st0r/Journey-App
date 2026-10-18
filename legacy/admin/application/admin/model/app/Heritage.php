<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 文物模型
 */
class Heritage extends BaseApp
{
    // 表名
    protected $name = 'heritage';
    
    // 隐藏字段
    protected $hidden = [
    ];
    
    // 追加属性
    protected $append = [
        'is_new_text',
        'is_featured_text',
        'category_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'image', 'images', 'period', 'description', 'location', 
        'category_id', 'tags', 'rating', 'historical_value', 'artistic_value', 
        'preservation_state', 'is_new', 'is_featured', 'view_count', 
        'favorite_count', 'coordinates', 'created_at', 'updated_at'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getIsNewList()
    {
        return ['0' => '普通', '1' => '新增'];
    }


    public function getIsNewTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_new']) ? $data['is_new'] : '');
        $list = $this->getIsNewList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    
    public function getIsFeaturedList()
    {
        return ['0' => '普通', '1' => '推荐'];
    }


    public function getIsFeaturedTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_featured']) ? $data['is_featured'] : '');
        $list = $this->getIsFeaturedList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    
    public function getCategoryList()
    {
        return ['1' => '陶瓷', '2' => '古建筑', '3' => '革命遗产', '4' => '陶瓷器', '5' => '青铜器'];
    }


    public function getCategoryTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['category_id']) ? $data['category_id'] : '');
        $list = $this->getCategoryList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}
