import request from './request';
import { baseURL } from './config';

// AR体验相关API
export default {
  /**
   * 获取AR体验列表
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.page_size 每页数量
   * @param {String} params.category 分类名称
   * @param {String} params.keyword 搜索关键词
   * @returns {Promise} Promise对象
   */
  getARExperiencesList(params = {}) {
    return request('/api/manage/ar_experiences', 'GET', params);
  },
  
  /**
   * 获取AR体验分类列表
   * @returns {Promise} Promise对象
   */
  getARCategories() {
    return request('/api/manage/ar_experiences/categories', 'GET');
  },
  
  /**
   * 获取AR体验详情
   * @param {Number} id AR体验ID
   * @returns {Promise} Promise对象
   */
  getARExperienceDetail(id) {
    return request('/api/manage/ar_experiences', 'GET', { id });
  },
  
  /**
   * 获取AR体验统计信息
   * @returns {Promise} Promise对象
   */
  getARStats() {
    return request('/api/manage/ar_experiences/stats', 'GET');
  },
  
  /**
   * 添加AR体验
   * @param {Object} data AR体验数据
   * @returns {Promise} Promise对象
   */
  addARExperience(data) {
    return request('/api/manage/ar_experiences', 'POST', data);
  },
  
  /**
   * 更新AR体验
   * @param {Object} data AR体验数据
   * @returns {Promise} Promise对象
   */
  updateARExperience(data) {
    return request('/api/manage/ar_experiences', 'PUT', data);
  },
  
  /**
   * 删除AR体验
   * @param {Number} id AR体验ID
   * @returns {Promise} Promise对象
   */
  deleteARExperience(id) {
    return request('/api/manage/ar_experiences', 'DELETE', { id });
  },
  
  /**
   * 增加AR体验次数
   * @param {Number} id AR体验ID
   * @returns {Promise} Promise对象
   */
  increaseExperienceCount(id) {
    return request('/api/manage/ar_experiences', 'PUT', { 
      id, 
      experience_count_increment: 1 
    });
  },
  
  /**
   * 评价AR体验
   * @param {Number} id AR体验ID
   * @param {Number} rating 评分 (1-5)
   * @param {String} feedback 反馈内容
   * @returns {Promise} Promise对象
   */
  rateARExperience(id, rating, feedback = '') {
    return request('/api/manage/ar_experiences/rate', 'POST', { 
      id, 
      rating, 
      feedback 
    });
  },
  
  /**
   * 获取完整图片URL
   * @param {String} path 图片路径
   * @returns {String} 完整URL
   */
  getImageUrl(path) {
    if (!path) return '';
    // 如果已经是完整URL，直接返回
    if (path.startsWith('http://') || path.startsWith('https://')) {
      return path;
    }
    // 如果是本地路径（以/static开头），直接返回
    if (path.startsWith('/static')) return path;
    // 否则拼接baseURL
    return `${baseURL}${path}`;
  },
  
  /**
   * 格式化AR体验数据（用于显示）
   * @param {Object} experience 原始AR体验数据
   * @returns {Object} 格式化后的数据
   */
  formatARExperience(experience) {
    if (!experience) return null;
    
    return {
      ...experience,
      image: this.getImageUrl(experience.image),
      difficulty_text: this.getDifficultyText(experience.difficulty),
      duration_text: this.getDurationText(experience.duration),
      rating_text: parseFloat(experience.rating).toFixed(1)
    };
  },
  
  /**
   * 获取难度文本
   * @param {Number} difficulty 难度等级
   * @returns {String} 难度文本
   */
  getDifficultyText(difficulty) {
    const difficultyMap = {
      1: '简单',
      2: '中等', 
      3: '困难'
    };
    return difficultyMap[difficulty] || '未知';
  },
  
  /**
   * 获取时长文本
   * @param {Number} duration 时长（分钟）
   * @returns {String} 时长文本
   */
  getDurationText(duration) {
    if (!duration || duration === 0) return '不限时长';
    if (duration < 60) return `${duration}分钟`;
    const hours = Math.floor(duration / 60);
    const minutes = duration % 60;
    return minutes > 0 ? `${hours}小时${minutes}分钟` : `${hours}小时`;
  }
};