<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 文化活动模型
 */
class CulturalActivities extends BaseApp
{
    // 表名
    protected $name = 'cultural_activities';
    
    // 隐藏字段
    protected $hidden = [
    ];
    
    // 追加属性
    protected $append = [
        'status_text',
        'type_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'name', 'address', 'date_start', 'date_end', 'date_string', 
        'latitude', 'longitude', 'price', 'cover_image', 'images', 
        'tags', 'description', 'highlights', 'notices', 'cultural_background', 
        'type_id', 'city', 'status', 'created_at', 'updated_at'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '已结束', '1' => '正常'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    
    public function getTypeList()
    {
        return ['0' => '未分类', '1' => '展览', '2' => '非遗体验', '3' => '传统表演', '4' => '讲座', '5' => '手工坊'];
    }


    public function getTypeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['type_id']) ? $data['type_id'] : '');
        $list = $this->getTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}
