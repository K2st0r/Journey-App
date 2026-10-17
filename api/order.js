import request from './request';

// 订单相关接口
export default {
    // 创建订单
    createOrder: (data) => {
        return request('/api/manage/order', 'POST', data);
    },
    
    // 获取订单列表
    getOrders: (params) => {
        const queryString = params ? `?${Object.entries(params).map(([key, value]) => `${key}=${value}`).join('&')}` : '';
        return request(`/api/manage/order${queryString}`, 'GET');
    },
    
    // 获取订单详情
    getOrderDetail: (orderNo) => {
        return request(`/api/manage/order/${orderNo}`, 'GET');
    },
    
    // 获取订单数量
    getOrderCount: () => {
        return request('/api/manage/order/count', 'GET');
    },
    
    // 支付订单
    payOrder: (orderNo, paymentMethod) => {
        return request('/api/manage/order/pay', 'POST', { orderNo, paymentMethod });
    },
    
    // 取消订单
    cancelOrder: (orderNo) => {
        return request('/api/manage/order/cancel', 'POST', { orderNo });
    },
    
    // 申请退款
    requestRefund: (orderNo) => {
        return request('/api/manage/order/refund', 'POST', { orderNo });
    },
    
    // 更新订单状态
    updateOrderStatus: (orderNo, status) => {
        return request(`/api/manage/order/${orderNo}`, 'PUT', { orderNo, status });
    }
}; 