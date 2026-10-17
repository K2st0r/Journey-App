import request from './request.js'

/**
 * 用户主页相关API
 */
export default {
	/**
	 * 获取用户详细信息
	 * @param {number} userId - 用户ID
	 * @returns {Promise} API响应
	 */
	getUserProfile(userId) {
		return request('/api/manage/user_profile', 'GET', {
			action: 'getUserProfile',
			userId: userId
		}).then(res => {
			console.log('获取用户信息响应:', res);
			return res;
		}).catch(err => {
			console.error('获取用户信息失败:', err);
			throw err;
		});
	},

	/**
	 * 获取用户的帖子列表
	 * @param {number} userId - 用户ID
	 * @param {number} page - 页码，默认为1
	 * @param {number} pageSize - 每页数量，默认为20
	 * @returns {Promise} API响应
	 */
	getUserPosts(userId, page = 1, pageSize = 20) {
		return request('/api/manage/user_profile', 'GET', {
			action: 'getUserPosts',
			userId: userId,
			page: page,
			pageSize: pageSize
		}).then(res => {
			console.log('获取用户帖子响应:', res);
			return res;
		}).catch(err => {
			console.error('获取用户帖子失败:', err);
			throw err;
		});
	},

	/**
	 * 获取用户主页完整数据（用户信息 + 帖子列表）
	 * @param {number} userId - 用户ID
	 * @param {number} page - 页码，默认为1
	 * @param {number} pageSize - 每页数量，默认为20
	 * @returns {Promise} 包含用户信息和帖子列表的对象
	 */
	async getUserProfileData(userId, page = 1, pageSize = 20) {
		try {
			// 并行获取用户信息和帖子列表
			const [profileRes, postsRes] = await Promise.all([
				this.getUserProfile(userId),
				this.getUserPosts(userId, page, pageSize)
			]);

			// 检查响应状态
			if (profileRes.code !== 200) {
				throw new Error(profileRes.message || '获取用户信息失败');
			}

			if (postsRes.code !== 200) {
				throw new Error(postsRes.message || '获取用户帖子失败');
			}

			return {
				code: 200,
				message: '获取用户主页数据成功',
				data: {
					profile: profileRes.data,
					posts: postsRes.data
				}
			};
		} catch (error) {
			console.error('获取用户主页数据失败:', error);
			throw error;
		}
	}
}