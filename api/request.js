import { baseUrl } from './config.js'

// 请求基础路径
const BASE_URL = 'https://api.zwolno.icu';

/**
 * 获取基础URL
 * @returns {string} 基础URL
 */
const getBaseUrl = () => {
	return BASE_URL;
};

/**
 * 通用请求方法
 * @param {string} url 请求路径
 * @param {string} method 请求方法
 * @param {object} data 请求数据
 * @param {object} options 其他选项
 * @returns {Promise} 请求结果Promise
 */
const request = (url, method, data = {}, options = {}) => {
	return new Promise((resolve, reject) => {
		// 获取token
		const token = uni.getStorageSync('token');
		
		// 调试请求数据
		console.log(`开始请求: ${method} ${url}`);
		console.log('请求数据:', data);
		
		// 请求头设置
		const header = {
			'Content-Type': 'application/json'
		};
		
		// 如果有token，添加到请求头
		if (token) {
			// 确保token格式正确
			if (token.startsWith('Bearer ')) {
				header['Authorization'] = token;
			} else {
				header['Authorization'] = `Bearer ${token}`;
			}
			
			// 添加调试信息
			console.log('请求发送前的Authorization头:', header['Authorization']);
		}
		
		// 合并自定义header
		if (options.header) {
			Object.assign(header, options.header);
		}
		
		// 添加loading效果 - 默认不显示加载提示
		if (options.showLoading) {
			uni.showLoading({
				title: '加载中...'
			});
		}
		
		// 发起请求
		uni.request({
			url: BASE_URL + url,
			method: method,
			data: data,
			header: header,
			success: (res) => {
				// 请求成功 - 200和201都视为成功状态
				if (res.statusCode === 200 || res.statusCode === 201) {
					resolve(res.data);
				} 
							// token失效
			else if (res.statusCode === 401) {
				// 判断是否是登录请求
				const isLoginRequest = url.includes('/user/login') || url.includes('/user/register');
				
				// 判断是否是需要保持会话的请求
				const isSpecialProcess = url.includes('/ticket_order') || 
					url.includes('/tickets') || 
					url.includes('/address');
				
				if (isLoginRequest) {
					// 登录请求失败，直接返回错误，不要跳转
					console.log('登录请求401错误，直接返回错误信息');
					reject(res.data);
				} else if (isSpecialProcess) {
					// 特殊流程中，尝试保留登录状态，只显示警告
					console.warn('特殊流程中遇到401错误，但将尝试保留会话状态:', { url, method });
					
					// 显示更友好的错误提示
					uni.showToast({
						title: '获取数据失败，请重试',
						icon: 'none'
					});
					
					// 返回错误但不清除登录状态
					reject({
						code: 401,
						message: '登录状态异常，请稍后再试',
						retryable: true
					});
				} else {
					// 其他情况，清除本地token
					uni.removeStorageSync('token');
					uni.removeStorageSync('userInfo');
					
					// 跳转到登录页
					uni.showToast({
						title: '登录已过期，请重新登录',
						icon: 'none'
					});
					
					setTimeout(() => {
						uni.navigateTo({
							url: '/pages/login/login'
						});
					}, 1500);
					
					reject(res.data);
				}
			} 
				// 其他错误
				else {
					uni.showToast({
						title: res.data.message || '请求失败',
						icon: 'none'
					});
					reject(res.data);
				}
			},
			fail: (err) => {
				// 网络错误等
				uni.showToast({
					title: '网络请求失败',
					icon: 'none'
				});
				console.error('请求失败:', err);
				reject(err);
			},
			complete: () => {
				// 隐藏loading
				if (options.showLoading) {
					uni.hideLoading();
				}
			}
		});
	});
};

// 在request对象上添加getBaseUrl方法
request.getBaseUrl = getBaseUrl;

// 导出请求方法
export default request; 