import request from './request';
import { baseURL } from './config';

// 文物相关API
export default {
  /**
   * 获取文物列表
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.page_size 每页数量
   * @param {Number} params.category_id 分类ID
   * @param {String} params.keyword 搜索关键词
   * @returns {Promise} Promise对象
   */
  getHeritageList(params = {}) {
    return request('/api/manage/heritage', 'GET', params);
  },
  
  /**
   * 获取文物分类列表
   * @returns {Promise} Promise对象
   */
  getHeritageCategories() {
    return request('/api/manage/heritage/categories', 'GET');
  },
  
  /**
   * 获取文物详情
   * @param {Number} id 文物ID
   * @returns {Promise} Promise对象
   */
  getHeritageDetail(id) {
    return request('/api/manage/heritage', 'GET', { id });
  },
  
  /**
   * 获取同一地区的文物列表
   * @param {String} location 地区名称
   * @param {Number} currentId 当前文物ID（排除自身）
   * @param {Number} limit 返回数量限制
   * @returns {Promise} Promise对象
   */
  getNearbyHeritages(location, currentId, limit = 4) {
    return request('/api/manage/heritage/nearby', 'GET', { 
      location, 
      current_id: currentId,
      limit
    });
  },
  
  /**
   * 获取同一分类的文物列表
   * @param {String|Number} category 分类ID或分类名称
   * @param {Number} currentId 当前文物ID（排除自身）
   * @param {Number} limit 返回数量限制
   * @returns {Promise} Promise对象
   */
  getRelatedHeritages(category, currentId, limit = 4) {
    return request('/api/manage/heritage/related', 'GET', { 
      category, 
      current_id: currentId,
      limit
    });
  },
  
  /**
   * 添加文物
   * @param {Object} data 文物数据
   * @returns {Promise} Promise对象
   */
  addHeritage(data) {
    return request('/api/manage/heritage', 'POST', data);
  },
  
  /**
   * 更新文物
   * @param {Object} data 文物数据
   * @returns {Promise} Promise对象
   */
  updateHeritage(data) {
    return request('/api/manage/heritage', 'PUT', data);
  },
  
  /**
   * 删除文物
   * @param {Number} id 文物ID
   * @returns {Promise} Promise对象
   */
  deleteHeritage(id) {
    return request('/api/manage/heritage', 'DELETE', { id });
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
    // 否则拼接baseURL
    return `${baseURL}${path}`;
  }
}; 