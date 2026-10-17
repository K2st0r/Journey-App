import request from './request.js'

// 地址相关API
export default {
  // 获取用户地址列表
  getAddressList: () => {
    console.log('API调用: 获取地址列表');
    return request('/api/manage/address', 'GET');
  },

  // 获取默认地址
  getDefaultAddress: () => {
    console.log('API调用: 获取默认地址');
    return request('/api/manage/address/default', 'GET');
  },

  // 根据ID获取地址详情
  getAddressDetail: (id) => {
    console.log('API调用: 获取地址详情', id);
    return request(`/api/manage/address/${id}`, 'GET');
  },

  // 添加新地址
  addAddress: (addressData) => {
    console.log('API调用: 添加地址', addressData);
    return request('/api/manage/address', 'POST', addressData);
  },

  // 更新地址
  updateAddress: (id, addressData) => {
    console.log('API调用: 更新地址', id, addressData);
    return request(`/api/manage/address/${id}`, 'PUT', addressData);
  },

  // 删除地址
  deleteAddress: (id) => {
    console.log('API调用: 删除地址', id);
    return request(`/api/manage/address/${id}`, 'DELETE');
  },

  // 设置默认地址
  setDefaultAddress: (id) => {
    console.log('API调用: 设置默认地址', id);
    return request(`/api/manage/address/${id}/default`, 'PUT');
  }
} 