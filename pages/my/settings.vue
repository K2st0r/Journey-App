<template>
	<view class="settings-container" :style="{ paddingTop: (statusBarHeight + 44) + 'px' }">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">设置</text>
			<view class="placeholder" style="width: 60rpx;"></view>
		</view>

		<!-- 设置列表 -->
		<view class="settings-list">
			<!-- 账号安全 -->
			<view class="settings-group">
				<view class="group-title">账号安全</view>
				<view class="settings-item" @tap="handleUpdate('password')">
					<view class="item-left">
						<uni-icons type="locked" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">修改密码</text>
					</view>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
				<view class="settings-item" @tap="handleUpdate('phone')">
					<view class="item-left">
						<uni-icons type="phone" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">手机绑定</text>
					</view>
					<view class="item-value">
						<text>{{ formatPhone(userInfo.phone) }}</text>
						<uni-icons type="right" size="16" color="#999"></uni-icons>
					</view>
				</view>
			</view>

			<!-- 通知设置 -->
			<view class="settings-group">
				<view class="group-title">通知设置</view>
				<view class="settings-item">
					<view class="item-left">
						<uni-icons type="notification" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">订单通知</text>
					</view>
					<switch :checked="notificationSettings.order" @change="toggleNotification('order')" color="#2196F3" />
				</view>
				<view class="settings-item">
					<view class="item-left">
						<uni-icons type="sound" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">系统通知</text>
					</view>
					<switch :checked="notificationSettings.system" @change="toggleNotification('system')" color="#2196F3" />
				</view>
			</view>

			<!-- 其他设置 -->
			<view class="settings-group">
				<view class="group-title">其他设置</view>
				<view class="settings-item" @tap="clearCache">
					<view class="item-left">
						<uni-icons type="trash" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">清除缓存</text>
					</view>
					<view class="item-value">
						<text>{{ cacheSize }}</text>
						<uni-icons type="right" size="16" color="#999"></uni-icons>
					</view>
				</view>
				<view class="settings-item" @tap="navigateTo('/pages/my/about')">
					<view class="item-left">
						<uni-icons type="info" size="22" color="#2196F3"></uni-icons>
						<text class="item-label">关于我们</text>
					</view>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
		</view>

		<!-- 退出登录按钮 -->
		<view class="logout-btn" @tap="handleLogout">
			退出登录
		</view>
	</view>
</template>

<script>
	import api from '@/api/user.js'
	import imageCache from '@/utils/imageCache.js'
	
	export default {
		data() {
			return {
				statusBarHeight: 0,
				userInfo: {
					phone: '' // 初始化为空字符串
				},
				notificationSettings: {
					order: true,
					system: true
				},
				cacheSize: '计算中...', // 初始值
				loading: false
			}
		},
		onShow() {
			// 每次显示页面时获取最新的用户信息
			this.getUserInfo()
			// 计算缓存大小
			this.calculateCacheSize()
		},
		onLoad() {
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync()
			this.statusBarHeight = systemInfo.statusBarHeight
			
			// 获取用户信息
			this.getUserInfo()
			
			// 计算缓存大小
			this.calculateCacheSize()
		},
		methods: {
			// 获取用户信息
			async getUserInfo() {
				if (this.loading) return
				this.loading = true

				const token = uni.getStorageSync('token')
				const localUserInfo = uni.getStorageSync('userInfo')
				
				if (!token) {
					this.loading = false
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					setTimeout(() => {
						uni.reLaunch({
							url: '/pages/login/login'
						})
					}, 1500)
					return
				}

				let userId = null
				if (localUserInfo) {
					try {
						const userInfoObj = JSON.parse(localUserInfo)
						userId = userInfoObj.id || userInfoObj.userId
					} catch (e) {
						console.error('解析本地用户信息失败:', e)
					}
				}

				if (!userId) {
					this.loading = false
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					})
					setTimeout(() => {
						uni.reLaunch({
							url: '/pages/login/login'
						})
					}, 1500)
					return
				}

				try {
					const res = await api.getUserInfo(`?userId=${userId}`)
					this.loading = false
					
					if (res.code === 200 && res.data) {
						this.userInfo = res.data
						// 保存到本地存储
						uni.setStorageSync('userInfo', JSON.stringify(res.data))
					} else if (res.code === 401) {
						uni.removeStorageSync('token')
						uni.removeStorageSync('userInfo')
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						})
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							})
						}, 1500)
					} else {
						throw new Error(res.msg || '获取用户信息失败')
					}
				} catch (e) {
					this.loading = false
					console.error('获取用户信息失败:', e)
					
					// 尝试使用本地缓存数据
					const localUserInfo = uni.getStorageSync('userInfo')
					if (localUserInfo) {
						try {
							this.userInfo = JSON.parse(localUserInfo)
							uni.showToast({
								title: '使用本地缓存数据',
								icon: 'none'
							})
						} catch (parseError) {
							console.error('解析本地用户信息失败:', parseError)
							uni.showToast({
								title: '获取用户信息失败',
								icon: 'none'
							})
						}
					} else {
						uni.showToast({
							title: e.message || '获取用户信息失败',
							icon: 'none'
						})
					}
				}
			},
			
			// 格式化手机号
			formatPhone(phone) {
				if (!phone) return '未绑定'
				return phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
			},
			
			// 返回上一页
			goBack() {
				uni.navigateBack()
			},
			
			// 处理信息更新
			async handleUpdate(type) {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}

				if (type === 'phone') {
					// 跳转到用户信息页面的手机号修改
					uni.navigateTo({
						url: '/pages/my/userInfo?action=phone'
					})
				} else if (type === 'password') {
					// 跳转到用户信息页面的密码修改
					uni.navigateTo({
						url: '/pages/my/userInfo?action=password'
					})
				}
			},
			
			// 显示输入框
			showInputDialog(title, isPassword = false, placeholder = '请输入') {
				return new Promise((resolve) => {
					uni.showModal({
						title,
						editable: true,
						placeholderText: placeholder,
						password: isPassword,
						success: (res) => {
							if (res.confirm && res.content) {
								resolve(res.content.trim())
							} else {
								resolve('')
							}
						},
						fail: () => {
							resolve('')
						}
					})
				})
			},
			
			// 更新用户数据
			async updateUserData(type, value) {
				uni.showLoading({
					title: '更新中...'
				})

				try {
					const res = await api.updateUserInfo({ [type]: value })
					uni.hideLoading()
					
					if (res.code === 200) {
						uni.showToast({
							title: '更新成功',
							icon: 'success'
						})
						this.getUserInfo()
					} else if (res.code === 401) {
						uni.removeStorageSync('token')
						uni.removeStorageSync('userInfo')
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						})
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							})
						}, 1500)
					} else {
						uni.showToast({
							title: res.msg || '更新失败',
							icon: 'none'
						})
					}
				} catch (e) {
					uni.hideLoading()
					console.error('更新信息失败:', e)
					uni.showToast({
						title: '更新失败',
						icon: 'none'
					})
				}
			},
			
			// 切换通知设置
			toggleNotification(type) {
				this.notificationSettings[type] = !this.notificationSettings[type]
				// 这里应该调用接口保存设置
				uni.showToast({
					title: '设置已保存',
					icon: 'success'
				})
			},
			
			// 计算缓存大小
			calculateCacheSize() {
				// 获取缓存信息
				uni.getSavedFileList({
					success: (res) => {
						const files = res.fileList || [];
						let totalSize = 0;
						let imgCacheFiles = [];
						
						// 计算图片缓存总大小
						files.forEach(file => {
							// 检查文件路径或存储键中是否包含缓存前缀
							// 注意：在某些平台上，filePath可能不包含img_cache_前缀
							// 因此我们需要检查存储中的所有键
							if (file.filePath && (
								file.filePath.indexOf('img_cache_') !== -1 || 
								file.filePath.indexOf('_doc/storage/') !== -1 || 
								file.filePath.indexOf('_doc/uniapp_save/') !== -1)
							) {
								totalSize += file.size;
								imgCacheFiles.push(file);
							}
						});
						
						// 如果没有找到缓存文件，尝试通过Storage查找
						if (imgCacheFiles.length === 0) {
							try {
								const storageInfo = uni.getStorageInfoSync();
								const keys = storageInfo.keys || [];
								
								// 查找所有以img_cache_开头的键
								const cacheKeys = keys.filter(key => key.startsWith('img_cache_'));
								
								// 更新UI显示
								if (cacheKeys.length > 0) {
									console.log(`通过Storage找到${cacheKeys.length}个缓存项`);
									// 由于无法直接获取大小，我们估算一个值
									totalSize = cacheKeys.length * 200 * 1024; // 假设每张图片平均200KB
								}
							} catch (e) {
								console.error('获取Storage信息失败:', e);
							}
						}
						
						// 格式化缓存大小
						if (totalSize > 1024 * 1024) {
							this.cacheSize = (totalSize / 1024 / 1024).toFixed(2) + 'MB';
						} else if (totalSize > 1024) {
							this.cacheSize = (totalSize / 1024).toFixed(2) + 'KB';
						} else {
							this.cacheSize = totalSize + 'B';
						}
						
						if (totalSize === 0) {
							this.cacheSize = '0B';
						}
						
						console.log(`图片缓存: ${imgCacheFiles.length}个文件, 总大小: ${this.cacheSize}`);
					},
					fail: (err) => {
						console.error('获取缓存信息失败:', err);
						this.cacheSize = '获取失败';
					}
				});
			},
			
			// 清除缓存
			clearCache() {
				uni.showModal({
					title: '提示',
					content: '确定要清除图片缓存吗？',
					success: (res) => {
						if (res.confirm) {
							uni.showLoading({
								title: '清理中...'
							});
							
							// 调用图片缓存工具类的清理方法
							imageCache.clearAllImageCache();
							
							// 延迟更新UI，确保清理操作完成
							setTimeout(() => {
								this.calculateCacheSize();
								uni.hideLoading();
								uni.showToast({
									title: '清除成功',
									icon: 'success'
								});
							}, 1000);
						}
					}
				});
			},
			
			// 页面跳转
			navigateTo(url) {
				uni.showToast({
					title: '功能开发中',
					icon: 'none'
				})
			},
			
			// 退出登录
			async handleLogout() {
				uni.showModal({
					title: '提示',
					content: '确定要退出登录吗？',
					success: async (res) => {
						if (res.confirm) {
							uni.showLoading({
								title: '退出中...'
							})

							try {
								const res = await api.logout()
								uni.hideLoading()
								
								if (res.code === 200) {
									// 清除本地存储
									uni.removeStorageSync('token')
									uni.removeStorageSync('userInfo')
									
									uni.showToast({
										title: '退出成功',
										icon: 'success'
									})
									
									// 延迟跳转
									setTimeout(() => {
										uni.reLaunch({
											url: '/pages/login/login'
										})
									}, 1500)
								} else {
									// 即使接口失败也清除本地存储
									uni.removeStorageSync('token')
									uni.removeStorageSync('userInfo')
									
									uni.showToast({
										title: '已退出登录',
										icon: 'success'
									})
									
									setTimeout(() => {
										uni.reLaunch({
											url: '/pages/login/login'
										})
									}, 1500)
								}
							} catch (e) {
								uni.hideLoading()
								console.error('退出登录失败:', e)
								// 发生错误也清除本地存储
								uni.removeStorageSync('token')
								uni.removeStorageSync('userInfo')
								
								uni.showToast({
									title: '已退出登录',
									icon: 'success'
								})
								
								setTimeout(() => {
									uni.reLaunch({
										url: '/pages/login/login'
									})
								}, 1500)
							}
						}
					}
				})
			}
		}
	}
</script>

<style lang="scss">
	.settings-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		padding-bottom: 40rpx;
		padding-top: calc(var(--status-bar-height) + 70rpx);
		box-sizing: border-box;
		position: relative;
	}

	.header {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		height: 88rpx;
		background: linear-gradient(135deg, #2196F3, #1976D2);
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 0 30rpx;
		z-index: 100;
		box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);
		
		&::before {
			content: '';
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			height: 100%;
			background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23FFFFFF" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,181.3C384,203,480,213,576,192C672,171,768,117,864,117.3C960,117,1056,171,1152,197.3C1248,224,1344,224,1392,224L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
			background-size: cover;
			opacity: 0.2;
			z-index: -1;
		}
	}

	.back-btn {
		width: 60rpx;
		height: 60rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		background-color: rgba(255, 255, 255, 0.15);
		border-radius: 50%;
		transition: all 0.3s ease;
		box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
		
		&:active {
			transform: scale(0.9);
			background-color: rgba(255, 255, 255, 0.25);
		}
	}

	.title {
		flex: 1;
		text-align: center;
		font-size: 34rpx;
		font-weight: 600;
		color: #fff;
		text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
		letter-spacing: 2rpx;
	}
	
	.placeholder {
		width: 60rpx;
	}

	.settings-list {
		padding: 5rpx 20rpx;
		margin-top: 0;
	}

	.settings-group {
		background: #fff;
		border-radius: 16rpx;
		margin-bottom: 20rpx;
		overflow: hidden;
		box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);
		border: 1rpx solid rgba(33, 150, 243, 0.1);
		
		.group-title {
			font-size: 28rpx;
			color: #666;
			padding: 20rpx 30rpx;
			font-weight: 500;
			border-bottom: 1rpx solid rgba(33, 150, 243, 0.1);
			background-color: rgba(33, 150, 243, 0.03);
		}
	}

	.settings-item {
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 30rpx;
		background: #fff;
		border-bottom: 1rpx solid rgba(33, 150, 243, 0.1);
		transition: all 0.3s ease;
		
		&:active {
			background-color: rgba(33, 150, 243, 0.05);
		}
		
		&:last-child {
			border-bottom: none;
		}
		
		.item-left {
			display: flex;
			align-items: center;
			
			uni-icons {
				margin-right: 20rpx;
			}
		}
		
		.item-label {
			font-size: 30rpx;
			color: #333;
		}
		
		.item-value {
			display: flex;
			align-items: center;
			
			text {
				font-size: 28rpx;
				color: #999;
				margin-right: 10rpx;
			}
		}
	}

	.logout-btn {
		margin: 60rpx 30rpx;
		height: 88rpx;
		line-height: 88rpx;
		text-align: center;
		background: linear-gradient(135deg, #FF5252, #FF1744);
		color: #fff;
		font-size: 32rpx;
		border-radius: 44rpx;
		box-shadow: 0 4rpx 12rpx rgba(255, 82, 82, 0.3);
		transition: all 0.3s ease;
		
		&:active {
			transform: scale(0.98);
			box-shadow: 0 2rpx 6rpx rgba(255, 82, 82, 0.2);
		}
	}
</style> 