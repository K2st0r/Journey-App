import request from './request';

export default {
  // 获取建筑列表
  getBuildingList(params = {}) {
    return request('/api/manage/buildings', 'GET', params);
  },

  // 获取建筑详情
  getBuildingDetail(id) {
    return request('/api/manage/buildings', 'GET', { id });
  },

  // 获取分类列表
  getCategoryList() {
    return request('/api/manage/buildings/categories', 'GET');
  },

  // 添加建筑
  addBuilding(data) {
    return request('/api/manage/buildings', 'POST', data);
  },

  // 更新建筑
  updateBuilding(data) {
    return request('/api/manage/buildings', 'PUT', data);
  },

  // 删除建筑
  deleteBuilding(id) {
    return request('/api/manage/buildings', 'DELETE', { id });
  },

  // 搜索建筑
  searchBuildings(keyword, params = {}) {
    return request('/api/manage/buildings', 'GET', {
      keyword,
      ...params
    });
  },

  // 增加浏览量
  increaseVisitCount(id) {
    return request('/api/manage/buildings/increase-visit', 'POST', { id });
  },

  // 获取建筑的子景点列表
  getSubSpots(buildingId) {
    return request('/api/manage/buildings/sub-spots', 'GET', { building_id: buildingId });
  },

  // 获取子景点详情
  getSubSpotDetail(id) {
    return request('/api/manage/buildings/sub-spots/detail', 'GET', { id });
  }
}; 