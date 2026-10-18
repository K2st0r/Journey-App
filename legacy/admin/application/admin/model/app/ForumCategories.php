<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 论坛分类模型
 */
class ForumCategories extends BaseApp
{
    // 表名
    protected $name = 'forum_categories';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'sort_order', 'status', 'create_time'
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