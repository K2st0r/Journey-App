<?php

namespace app\admin\model\app;

use app\admin\model\app\BaseApp;

/**
 * 帖子模型
 */
class ForumPosts extends BaseApp
{
    // 表名
    protected $name = 'forum_posts';
    
    // 隐藏字段
    protected $hidden = [];
    
    // 追加属性
    protected $append = [
        'status_text',
        'is_top_text',
        'is_essence_text'
    ];
    
    // 允许写入的字段
    protected $field = [
        'title', 'content', 'category_id', 'user_id', 'user_name', 'user_avatar', 
        'cover_image', 'images', 'view_count', 'like_count', 'reply_count', 
        'is_top', 'is_essence', 'status', 'create_time', 'update_time'
    ];
    
    // 禁用自动时间戳，手动控制
    protected $autoWriteTimestamp = false;
    
    
    public function getStatusList()
    {
        return ['0' => '删除', '1' => '正常'];
    }

    public function getIsTopList()
    {
        return ['0' => '否', '1' => '是'];
    }

    public function getIsEssenceList()
    {
        return ['0' => '否', '1' => '是'];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsTopTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_top']) ? $data['is_top'] : '');
        $list = $this->getIsTopList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsEssenceTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['is_essence']) ? $data['is_essence'] : '');
        $list = $this->getIsEssenceList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}