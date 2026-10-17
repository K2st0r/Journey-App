import request from './request';

// 论坛相关API
export default {
  /**
   * 获取论坛帖子列表
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.page_size 每页数量
   * @param {Number} params.category_id 分类ID
   * @returns {Promise} Promise对象
   */
  getPostList(params = {}) {
    return request('/api/forum', 'GET', params);
  },
  
  /**
   * 获取论坛分类列表
   * @returns {Promise} Promise对象
   */
  getForumCategories() {
    return request('/api/forum/categories', 'GET');
  },
  
  /**
   * 获取帖子详情
   * @param {Number} id 帖子ID
   * @returns {Promise} Promise对象
   */
  getPostDetail(id) {
    return request('/api/forum', 'GET', { id });
  },
  
  /**
   * 发布帖子
   * @param {Object} data 帖子数据
   * @param {String} data.title 帖子标题
   * @param {String} data.content 帖子内容
   * @param {Number} data.categoryId 分类ID
   * @param {Number} data.userId 用户ID
   * @param {String} data.userName 用户名
   * @param {String} data.userAvatar 用户头像
   * @param {Array} data.images 图片数组
   * @returns {Promise} Promise对象
   */
  createForumPost(data) {
    return request('/api/forum', 'POST', data);
  },
  
  /**
   * 更新帖子
   * @param {Object} data 帖子数据
   * @param {Number} data.id 帖子ID
   * @param {String} data.title 帖子标题(可选)
   * @param {String} data.content 帖子内容(可选)
   * @param {Number} data.categoryId 分类ID(可选)
   * @param {Array} data.images 图片数组(可选)
   * @returns {Promise} Promise对象
   */
  updatePost(data) {
    return request('/api/forum', 'PUT', data);
  },
  
  /**
   * 删除帖子
   * @param {Number} id 帖子ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  deletePost(id, userId) {
    return request(`/api/forum?id=${id}&userId=${userId}`, 'DELETE');
  },
  
  /**
   * 上传帖子图片
   * @param {String} filePath 本地文件路径
   * @returns {Promise} Promise对象
   */
  uploadImage(filePath) {
    return new Promise((resolve, reject) => {
      uni.uploadFile({
        url: request.getBaseUrl() + '/api/user/upload-post-image',
        filePath: filePath,
        name: 'file',
        success: (uploadRes) => {
          try {
            const data = JSON.parse(uploadRes.data);
            if (data.code === 200 && data.data) {
              resolve(data.data);
            } else {
              reject(data.msg || '上传失败');
            }
          } catch (e) {
            reject('解析上传结果失败');
          }
        },
        fail: (err) => {
          reject(err.errMsg || '上传失败');
        }
      });
    });
  },
  
  /**
   * 获取论坛帖子列表(供subscribe.vue使用)
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.pageSize 每页数量
   * @param {Number} params.categoryId 分类ID
   * @returns {Promise} Promise对象 - 返回包含帖子列表、分页信息的对象
   */
  getForumPosts(params = {}) {
    // 转换参数格式，确保与后端接口兼容
    const apiParams = {
      page: params.page || 1,
      page_size: params.pageSize || 10
    };
    
    // 只有当categoryId存在且不等于0时，才传递category_id参数
    if (params.categoryId && params.categoryId > 0) {
      apiParams.category_id = params.categoryId;
    }
    
    return request('/api/forum', 'GET', apiParams)
      .then(res => {
        if (res && res.code === 200 && res.data) {
          // 格式化返回数据
          return {
            code: 200,
            msg: '获取成功',
            data: {
              list: res.data.posts || [],
              total: res.data.pagination?.total || 0,
              page: res.data.pagination?.page || 1,
              pageSize: res.data.pagination?.page_size || 10,
              totalPages: res.data.pagination?.total_pages || 1
            }
          };
        }
        return res;
      });
  },
  
  /**
   * 点赞帖子
   * @param {Number} postId 帖子ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  likePost(postId, userId) {
    return request('/api/manage/forum_like', 'POST', { 
      postId, 
      userId,
      targetType: 1 // 1表示帖子点赞
    });
  },
  
  /**
   * 取消点赞帖子
   * @param {Number} postId 帖子ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  unlikePost(postId, userId) {
    return request('/api/manage/forum_like/unlike', 'POST', { 
      postId, 
      userId,
      targetType: 1 // 1表示帖子点赞
    });
  },
  
  /**
   * 检查用户是否已点赞帖子
   * @param {Number} postId 帖子ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  checkLikeStatus(postId, userId) {
    return request('/api/manage/forum_like/check', 'GET', { 
      postId, 
      userId,
      targetType: 1 // 1表示帖子点赞
    });
  },

  /**
   * 获取帖子评论列表
   * @param {Number} postId 帖子ID
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.pageSize 每页数量
   * @returns {Promise} Promise对象
   */
  getForumReplies(postId, params = {}) {
    // 转换参数格式，确保与后端接口兼容
    const apiParams = {
      post_id: postId,
      page: params.page || 1,
      pageSize: params.pageSize || 10
    };
    
    return request('/api/forum/replies', 'GET', apiParams);
  },
  
  /**
   * 发表评论
   * @param {Object} data 评论数据
   * @param {Number} data.postId 帖子ID
   * @param {String} data.content 评论内容
   * @param {Number} data.userId 用户ID
   * @param {String} data.userName 用户名
   * @param {String} data.userAvatar 用户头像
   * @param {Number} data.parentId 父评论ID(回复某条评论时)
   * @returns {Promise} Promise对象
   */
  createForumReply(data) {
    // 转换参数格式，转换驼峰命名为下划线命名
    const convertedData = {
      post_id: data.postId,
      content: data.content,
      user_id: data.userId,
      user_name: data.userName,
      user_avatar: data.userAvatar,
      parent_id: data.parentId || 0
    };
    
    // 添加调试信息
    console.log('准备发送评论请求:', {
      url: '/api/forum/replies',
      method: 'POST',
      data: convertedData
    });
    
    return request('/api/forum/replies', 'POST', convertedData);
  },
  
  /**
   * 删除评论
   * @param {Number} replyId 评论ID
   * @returns {Promise} Promise对象
   */
  deleteForumReply(replyId) {
    return request('/api/forum/replies', 'DELETE', { id: replyId });
  },
  
  /**
   * 点赞评论
   * @param {Number} replyId 评论ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  likeForumReply(replyId, userId) {
    return request('/api/manage/forum_like', 'POST', { 
      postId: replyId, // 复用postId参数，实际是replyId
      userId,
      targetType: 2 // 2表示评论点赞
    });
  },
  
  /**
   * 取消点赞评论
   * @param {Number} replyId 评论ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  unlikeForumReply(replyId, userId) {
    return request('/api/manage/forum_like/unlike', 'POST', { 
      postId: replyId, // 复用postId参数，实际是replyId
      userId,
      targetType: 2 // 2表示评论点赞
    });
  },
  
  /**
   * 检查用户是否已点赞评论
   * @param {Number} replyId 评论ID
   * @param {Number} userId 用户ID
   * @returns {Promise} Promise对象
   */
  checkReplyLikeStatus(replyId, userId) {
    return request('/api/manage/forum_like/check', 'GET', { 
      postId: replyId, 
      userId,
      targetType: 2 // 2表示评论点赞
    });
  },
  
  /**
   * 获取用户发表的帖子列表
   * @param {Object} params - 查询参数
   * @param {Number} params.userId - 用户ID
   * @param {Number} params.page - 页码
   * @param {Number} params.pageSize - 每页数量
   * @returns {Promise} Promise对象 - 返回包含帖子列表、分页信息的对象
   */
  getMyPosts(params = {}) {
    // 转换参数格式，确保与后端接口兼容
    const apiParams = {
      user_id: params.userId,
      page: params.page || 1,
      page_size: params.pageSize || 10
    };
    
    // 添加调试日志
    console.log('获取我的帖子，参数:', apiParams);
    
    return request('/api/forum/my_posts', 'GET', apiParams)
      .then(res => {
        if (res && res.code === 200 && res.data) {
          // 格式化返回数据
          return {
            code: 200,
            msg: '获取成功',
            data: {
              list: res.data.posts || [],
              total: res.data.total || 0,
              page: res.data.page || 1,
              pageSize: res.data.page_size || 10,
              totalPages: Math.ceil((res.data.total || 0) / (res.data.page_size || 10))
            }
          };
        }
        return res;
      });
  }
}; 