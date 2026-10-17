import request from './request';

// 门票相关API
export default {
  /**
   * 获取门票列表
   * @param {Object} params 请求参数对象
   * @param {Number} params.page 页码
   * @param {Number} params.page_size 每页数量
   * @param {Number} params.category_id 分类ID
   * @returns {Promise} Promise对象
   */
  getTicketList(params = {}) {
    // 设置默认的分页参数，确保能获取全部数据
    const defaultParams = {
      page: 1,
      page_size: 100 // 设置较大的页面大小以获取更多数据
    };
    
    // 合并默认参数和用户传入的参数
    const mergedParams = { ...defaultParams, ...params };
    
    return request('/api/tickets', 'GET', mergedParams);
  },
  
  /**
   * 获取门票分类列表
   * @returns {Promise} Promise对象
   */
  getTicketCategories() {
    return request('/api/tickets/categories', 'GET');
  },
  
  /**
   * 获取门票详情
   * @param {Number} id 门票ID
   * @returns {Promise} Promise对象
   */
  getTicketDetail(id) {
    return request('/api/tickets', 'GET', { id });
  },
  
  /**
   * 创建门票订单
   * @param {Object} data 订单数据
   * @param {Number} data.ticketId 门票ID
   * @param {Number} data.userId 用户ID
   * @param {Number} data.quantity 购买数量
   * @param {Number} data.totalPrice 总价
   * @param {String} data.visitDate 参观日期 YYYY-MM-DD
   * @param {String} data.visitorName 访客姓名
   * @param {String} data.visitorPhone 访客手机号
   * @param {String} data.visitorIdCard 访客身份证号
   * @returns {Promise} Promise对象
   */
  createTicketOrder(data) {
    return request('/api/ticket_order', 'POST', data);
  },
  
  /**
   * 获取用户门票订单列表
   * @param {Object} params 查询参数
   * @param {Number} params.status 订单状态 (可选)
   * @param {Number} params.page 页码 (可选)
   * @param {Number} params.pageSize 每页数量 (可选)
   * @returns {Promise} Promise对象
   */
  getTicketOrders(params = {}) {
    return request('/api/ticket_orders', 'GET', params);
  },
  
  /**
   * 获取用户门票数量
   * @returns {Promise} Promise对象
   */
  getTicketsCount() {
    return request('/api/ticket_order/count', 'GET');
  },
  
  /**
   * 获取门票订单详情
   * @param {String} orderNo 订单编号
   * @returns {Promise} Promise对象
   */
  getTicketOrderDetail(orderNo) {
    return request(`/api/ticket_order/${orderNo}`, 'GET');
  },
  
  /**
   * 支付门票订单
   * @param {String} orderNo 订单编号
   * @param {String} paymentMethod 支付方式 (可选)
   * @returns {Promise} Promise对象
   */
  payTicketOrder(orderNo, paymentMethod = 'wechat') {
    return request('/api/ticket_order/pay', 'POST', { orderNo, paymentMethod });
  },
  
  /**
   * 取消门票订单
   * @param {String} orderNo 订单编号
   * @returns {Promise} Promise对象
   */
  cancelTicketOrder(orderNo) {
    return request('/api/ticket_order/cancel', 'POST', { orderNo });
  },
  
  /**
   * 申请退款
   * @param {String} orderNo 订单编号
   * @returns {Promise} Promise对象
   */
  requestRefund(orderNo) {
    return request(`/api/ticket_order/refund`, 'POST', { orderNo });
  },

  /**
   * 搜索门票
   * @param {Object} params 搜索参数
   * @param {String} params.keyword 搜索关键词
   * @param {Number} params.page 页码
   * @param {Number} params.pageSize 每页数量
   * @returns {Promise} Promise对象
   */
  searchTickets(params = {}) {
    return request('/api/tickets', 'GET', params);
  }
};