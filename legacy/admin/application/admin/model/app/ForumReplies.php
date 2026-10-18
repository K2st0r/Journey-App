<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 论坛回复模型
 */
class ForumReplies extends BaseApp
{
    // 表名
    protected $name = 'forum_replies';
    
    // 隐藏字段
    protected $hidden = [
        
    ];
    
    // 追加属性
    protected $append = [
        'status_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'post_id', 'content', 'parent_id', 'user_id', 'like_count', 'status', 'create_time', 'update_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '删除', '1' => '正常'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}