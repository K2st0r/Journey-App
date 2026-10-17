import request from './request';

// 文化活动相关API
export default {
  /**
   * 获取文化活动列表
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.page_size 每页数量
   * @param {Number} params.type_id 活动类型ID
   * @param {String} params.city 城市名称
   * @param {Number} params.lat 纬度（用于计算距离）
   * @param {Number} params.lng 经度（用于计算距离）
   * @returns {Promise} Promise对象
   */
  getActivityList(params = {}) {
    return request('/api/activities', 'GET', params);
  },
  
  /**
   * 获取文化活动类型列表
   * @returns {Promise} Promise对象
   */
  getActivityTypes() {
    return request('/api/activities/types', 'GET');
  },
  
  /**
   * 获取文化活动详情
   * @param {Number} id 活动ID
   * @returns {Promise} Promise对象
   */
  getActivityDetail(id) {
    return request('/api/activities', 'GET', { id });
  },
  
  /**
   * 报名参加文化活动
   * @param {Object} data 报名数据
   * @param {Number} data.activityId 活动ID
   * @param {Number} data.userId 用户ID
   * @param {String} data.name 姓名
   * @param {String} data.phone 手机号
   * @param {Number} data.quantity 报名人数
   * @param {String} data.remark 备注信息
   * @returns {Promise} Promise对象
   */
  registerActivity(data) {
    return request('/api/activity/register', 'POST', data);
  },
  
  /**
   * 获取用户的活动报名列表
   * @param {Object} params 查询参数
   * @param {Number} params.status 状态 (可选)
   * @param {Number} params.page 页码 (可选)
   * @param {Number} params.pageSize 每页数量 (可选)
   * @returns {Promise} Promise对象
   */
  getUserRegistrations(params = {}) {
    return request('/api/activity/registrations', 'GET', params);
  },
  
  /**
   * 取消活动报名
   * @param {Number} registrationId 报名ID
   * @returns {Promise} Promise对象
   */
  cancelActivityRegistration(registrationId) {
    return request('/api/activity/cancel', 'POST', { registrationId });
  },

  // 提交活动报名
  submitRegistration(data) {
    return request('/api/activity_registration', 'POST', data);
  },

  // 获取活动报名记录列表
  getRegistrationsList() {
    return request('/api/activity_registration', 'GET');
  },

  // 获取活动报名详情
  getRegistrationDetail(bookingCode) {
    return request(`/api/activity_registration/${bookingCode}`, 'GET');
  },

  // 取消活动报名
  cancelRegistration(bookingCode) {
    console.log('API调用cancelRegistration，参数:', { bookingCode });
    // 确保参数是对象形式
    const params = typeof bookingCode === 'string' ? { bookingCode } : bookingCode;
    return request('/api/activity_registration/cancel', 'POST', params);
  },
  
  // 获取活动报名数量
  getRegistrationsCount() {
    return request('/api/activity_registration/count', 'GET');
  },

  /**
   * 搜索文化活动
   * @param {Object} params 搜索参数
   * @param {String} params.keyword 搜索关键词
   * @param {Number} params.page 页码
   * @param {Number} params.pageSize 每页数量
   * @returns {Promise} Promise对象
   */
  searchActivities(params = {}) {
    return request('/api/activities', 'GET', params);
  },

  /**
   * 获取活动详情（别名方法，与搜索页面保持一致）
   * @param {Object} params 查询参数
   * @returns {Promise} Promise对象
   */
  getActivities(params = {}) {
    return this.getActivityList(params);
  }
}; 