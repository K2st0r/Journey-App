import request from './request'

/**
 * 获取收藏列表
 * @param {Number} type 收藏类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验
 * @returns {Promise}
 */
export function getFavoritesList(type = 3) {
  return request('/api/manage/favorites', 'get', { type });
}

/**
 * 获取收藏数量
 * @param {Number} type 收藏类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验，0-所有类型
 * @returns {Promise}
 */
export function getFavoritesCount(type = 0) {
  return request('/api/manage/favorites/count', 'get', { type });
}

/**
 * 检查是否已收藏
 * @param {Number} targetId 目标ID
 * @param {Number} type 收藏类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验
 * @returns {Promise}
 */
export function checkFavoriteStatus(targetId, type = 3) {
  return request('/api/manage/favorites/check', 'get', { targetId, type });
}

/**
 * 添加收藏
 * @param {Number} targetId 目标ID
 * @param {Number} type 收藏类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验
 * @returns {Promise}
 */
export function addFavorite(targetId, type = 3) {
  return request('/api/manage/favorites', 'post', { targetId, type });
}

/**
 * 取消收藏
 * @param {Number} targetId 目标ID
 * @param {Number} type 收藏类型：1-文章，2-帖子，3-商品，4-景点，5-文物，6-文化活动，7-AR体验
 * @returns {Promise}
 */
export function deleteFavorite(targetId, type = 3) {
  return request(`/api/manage/favorites?targetId=${targetId}&type=${type}`, 'delete');
}

export default {
  getFavoritesList,
  getFavoritesCount,
  checkFavoriteStatus,
  addFavorite,
  deleteFavorite
} 