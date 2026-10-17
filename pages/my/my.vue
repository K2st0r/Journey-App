<template>
	<view class="my">
		<!-- 顶部内容开始 -->
		<view class="background">
			<!-- 背景遮罩 -->
			<view class="backdrop-overlay"></view>
			<view class="user" @tap="goToUserInfo">
				<view class="avatar-container">
					<image class="avatar" :src="getAvatarUrl(userInfo ? userInfo.avatar : null)"
						mode="aspectFill" @click.stop="previewAvatar"></image>
					<view class="avatar-border"></view>
				</view>
				<view class="message">
					<view class="name">{{ userInfo ? userInfo.nickname || userInfo.username : '游客' }}</view>
					<view class="ID">ID：{{ userInfo && userInfo.id ? '100' + userInfo.id : '未登录' }}</view>
				</view>
				<view class="userinfo">
					<uni-icons type="right" size="18" color="#FFFFFF"></uni-icons>
				</view>
			</view>
		</view>
		<!-- 顶部内容结束 -->

		<!-- 选择列表开始 -->
		<view class="list">
			<view class="one" hover-class="item-hover" @tap="goToCollection">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="star" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">收藏</view>
				</view>
				<view class="right">
					<text class="count" v-if="collectionCount > 0">{{ collectionCount }}</text>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToOrders">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="list" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">订单</view>
				</view>
				<view class="right">
					<text class="count" v-if="orderCount > 0">{{ orderCount }}</text>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToCart">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="cart" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">购物车</view>
				</view>
				<view class="right">
					<text class="count" v-if="cartCount > 0">{{ cartCount }}</text>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToAddressList">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="location" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">收货地址</view>
				</view>
				<view class="right">
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToActivities">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="calendar" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">我的活动</view>
				</view>
				<view class="right">
					<text class="count" v-if="activityCount > 0">{{ activityCount }}</text>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToTickets">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="paperplane" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">我的门票</view>
				</view>
				<view class="right">
					<text class="count" v-if="ticketCount > 0">{{ ticketCount }}</text>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="openAIAssistant">
				<view class="left">
					<view class="icon-wrapper ai-wrapper">
						<image src="/static/ai/xiaoyo.png" mode="aspectFit" class="ai-icon"></image>
					</view>
					<view class="text">AI智能助手</view>
				</view>
				<view class="right">
					<view class="ai-badge">小悠</view>
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
			<view class="one" hover-class="item-hover" @tap="goToSettings">
				<view class="left">
					<view class="icon-wrapper">
						<uni-icons type="gear" size="24" color="#2196F3"></uni-icons>
					</view>
					<view class="text">设置</view>
				</view>
				<view class="right">
					<uni-icons type="right" size="16" color="#999"></uni-icons>
				</view>
			</view>
		</view>
		<!-- 选择列表结束 -->

		<!-- 加载状态 -->
		<view class="loading" v-if="isLoading">
			<uni-load-more status="loading" :iconSize="18"
				:contentText="{contentdown: '加载中...',contentrefresh: '加载中...',contentnomore: '没有更多数据了'}" />
		</view>

		<!-- AI助手全屏模态框 -->
		<view class="ai-modal" v-if="showAIModal" @tap="closeAIModal">
			<view class="ai-modal-content" @tap.stop>
				<view class="ai-modal-header">
					<view class="ai-modal-left">
						<view class="ai-modal-back" @tap="goBackInWebview">
							<uni-icons type="back" size="20" color="#ffffff"></uni-icons>
						</view>
						<view class="ai-modal-title">AI智能助手</view>
					</view>
					<view class="ai-modal-close" @tap="closeAIModal">
						<uni-icons type="close" size="24" color="#ffffff"></uni-icons>
					</view>
				</view>
				<view class="ai-modal-body">
					<!-- 加载指示器 -->
					<view class="ai-loading-overlay" v-if="aiWebviewLoading">
						<view class="ai-loading-content">
							<view class="ai-loading-spinner"></view>
							<text class="ai-loading-text">AI助手加载中...</text>
						</view>
					</view>
					<!-- webview -->
					<web-view :src="aiAssistantUrl" class="ai-webview" @load="onWebviewLoad" @error="onWebviewError"></web-view>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';

	export default {
		data() {
			return {
				userInfo: null,
				isLoading: false,
				collectionCount: 0,
				orderCount: 0,
				cartCount: 0,
				addressCount: 0,
				activityCount: 0,
				ticketCount: 0,
				isLoadingData: false, // 标记是否正在加载数据
				lastLoadTime: 0, // 上次加载数据的时间戳
				// AI助手相关
				showAIModal: false, // 控制AI助手模态框显示
				aiAssistantUrl: 'https://www.zwolno.icu/174766490011645/apps/174772464740127?spm=a2ty02.30276013.0.0.714c74a1ydqZEA',
				aiWebviewLoading: true // AI助手webview加载状态
			}
		},
		onLoad() {
			this.getUserInfo();
		},
		onShow() {
			// 使用节流函数控制调用频率，防止短时间内多次调用
			if (!this.isLoadingData && Date.now() - this.lastLoadTime > 1000) {
					this.getUserInfo();
			}
		},

		// 监听返回键
		onBackPress() {
			// 如果AI助手模态框是打开状态，先关闭模态框
			if (this.showAIModal) {
				this.closeAIModal();
				return true; // 阻止默认返回行为
			}
			return false; // 允许默认返回行为
		},
		methods: {
			// 获取头像URL
			getAvatarUrl(avatar) {
				// 处理空值、undefined、null等情况
				if (!avatar || avatar === '' || avatar === 'null' || avatar === 'undefined') {
					console.log('头像为空，返回默认头像');
					return '/static/logo.png';
				}
				
				// 如果已经是默认头像路径，直接返回
				if (avatar === '/static/logo.png') {
					return avatar;
				}
				
				// 如果是本地static路径，直接返回
				if (avatar.startsWith('/static/')) {
					return avatar;
				}
				
				// 如果是完整的URL，直接返回
				if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
					return avatar;
				}
				
				// 如果是相对路径且不是static路径，拼接基础URL
				if (avatar.startsWith('/')) {
					// 其他API相对路径才拼接基础URL
					const baseApiUrl = 'https://api.zwolno.icu';
					return baseApiUrl + avatar;
				}
				
				// 其他情况都返回默认头像
				console.log('头像格式不正确，返回默认头像:', avatar);
				return '/static/logo.png';
			},

			// 获取模拟数据
			async getMockData() {
				try {
					if (!this.userInfo) return;
					
					const promises = [];
					
					// 获取收藏数量
					const favoritesPromise = api.favorites.getFavoritesCount()
						.then(res => {
							if (res && res.code === 200) {
								this.collectionCount = res.data || 0;
							}
						})
						.catch(error => {
							console.error('获取收藏数量失败:', error);
							this.collectionCount = 0;
						});
					promises.push(favoritesPromise);
					
					// 获取购物车数量
					const cartPromise = api.cart.getCartCount()
						.then(res => {
							if (res && res.code === 200) {
								this.cartCount = res.data || 0;
						}
						})
						.catch(error => {
							console.log('获取购物车数量失败:', error);
						this.cartCount = 0;
						});
					promises.push(cartPromise);
					
					// 获取订单数量
					const orderPromise = api.order.getOrderCount()
						.then(res => {
							if (res && res.code === 200) {
								this.orderCount = res.data || 0;
							}
						})
						.catch(error => {
							console.log('获取订单数量失败:', error);
							this.orderCount = 0;
						});
					promises.push(orderPromise);
					
					// 获取地址数量
					const addressPromise = api.address.getAddressList()
						.then(res => {
							if (res && res.code === 200) {
								// 确保res.data是数组
								if (Array.isArray(res.data)) {
									this.addressCount = res.data.length || 0;
								} else {
									this.addressCount = 0;
								}
							} else {
								this.addressCount = 0;
							}
						})
						.catch(error => {
							console.log('获取地址数量失败:', error);
							this.addressCount = 0;
						});
					promises.push(addressPromise);
					
					// 获取活动数量
					const activityPromise = api.activities.getRegistrationsCount()
						.then(res => {
							if (res && res.code === 200) {
								this.activityCount = res.data || 0;
							}
						})
						.catch(error => {
							console.error('获取活动数量失败:', error);
							this.activityCount = 0;
						});
					promises.push(activityPromise);
					
					// 获取门票数量
					const ticketPromise = api.tickets.getTicketsCount()
						.then(res => {
							if (res && res.code === 200) {
								this.ticketCount = res.data || 0;
							}
						})
						.catch(error => {
							console.error('获取门票数量失败:', error);
							this.ticketCount = 0;
						});
					promises.push(ticketPromise);
					
					// 并行请求所有数据，减少加载时间
					await Promise.all(promises);
					
				} catch (error) {
					console.error('获取数据失败:', error);
					// 如果获取失败，使用默认值
					this.collectionCount = 0;
					this.orderCount = 0;
					this.addressCount = 0;
					this.activityCount = 0;
					this.ticketCount = 0;
				}
			},

			// 获取用户信息
			async getUserInfo() {
				// 防止重复调用
				if (this.isLoadingData) return;
				this.isLoadingData = true;
				
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					const token = uni.getStorageSync('token');

					if (!token || !userInfoStr) {
						this.userInfo = null;
						this.isLoadingData = false;
						this.lastLoadTime = Date.now();
						return;
					}

					// 仅在需要加载数据时显示加载状态
					if (!this.userInfo) {
					this.isLoading = true;
					}

					try {
						// 尝试解析存储的用户信息
						let userInfo;
						
						// 检查userInfoStr是否为字符串，如果是才进行解析
						if (typeof userInfoStr === 'string') {
							try {
								userInfo = JSON.parse(userInfoStr);
							} catch (parseError) {
								console.error('JSON解析失败，可能已经是对象:', parseError);
								userInfo = userInfoStr; // 如果解析失败，可能已经是对象
							}
						} else {
							// 如果不是字符串，则直接使用该值（可能已经是对象）
							userInfo = userInfoStr;
						}

						// 检查是否包含必要的基本信息
						if (userInfo && (userInfo.username || userInfo.nickname)) {
							// 确保avatar字段有默认值，统一使用logo.png
							if (!userInfo.avatar || userInfo.avatar === '' || userInfo.avatar === 'null' || userInfo.avatar === 'undefined') {
								userInfo.avatar = '/static/logo.png';
								console.log('为用户设置默认头像:', userInfo.avatar);
							}
							
							// 检查是否需要更新用户信息
							const isNewUser = !this.userInfo || this.userInfo.id !== userInfo.id;
							this.userInfo = userInfo;

							// 同步更新本地存储
							uni.setStorageSync('userInfo', JSON.stringify(userInfo));
							console.log('更新本地存储的用户头像信息');

							// 仅在用户信息改变或首次加载时获取其他数据
							if (isNewUser) {
								await this.getMockData();
							}
						} else {
							uni.removeStorageSync('userInfo');
							this.userInfo = null;
						}
					} catch (parseError) {
						console.error('解析用户信息失败:', parseError);
						uni.removeStorageSync('userInfo');
						this.userInfo = null;
					}

				} catch (e) {
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
					this.isLoadingData = false;
					this.lastLoadTime = Date.now();
				}
			},

			// 跳转到用户信息页面
			goToUserInfo() {
				if (!this.userInfo) {
					uni.navigateTo({
						url: '/pages/login/login'
					});
					return;
				}
				uni.navigateTo({
					url: '/pages/my/userInfo'
				});
			},

			// 跳转到收藏页面
			goToCollection() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/my/collection'
				});
			},

			// 跳转到订单页面
			goToOrders() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/mall/order-list'
				});
			},

			// 跳转到购物车页面
			goToCart() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/mall/cart'
				});
			},

			// 跳转到地址列表页面
			goToAddressList() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/mall/address-list'
				});
			},

			// 跳转到活动页面
			goToActivities() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/user/activities'
				});
			},

			// 跳转到门票页面
			goToTickets() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/user/tickets'
				});
			},

			// 跳转到设置页面
			goToSettings() {
				if (!this.checkLogin()) return;
				uni.navigateTo({
					url: '/pages/my/settings'
				});
			},

			// 检查登录状态
			checkLogin() {
				if (!this.userInfo) {
					uni.showModal({
						title: '提示',
						content: '请先登录',
						success: (res) => {
							if (res.confirm) {
								uni.navigateTo({
									url: '/pages/login/login'
								});
							}
						}
					});
					return false;
				}
				return true;
			},

			// 预览头像
			previewAvatar() {
				// 只有当有自定义头像时才预览（不预览默认头像）
				if (this.userInfo && this.userInfo.avatar && 
					this.userInfo.avatar !== '/static/logo.png' && 
					this.userInfo.avatar !== '' && 
					this.userInfo.avatar !== null) {
					const avatarUrl = this.getAvatarUrl(this.userInfo.avatar);
					console.log('预览头像:', avatarUrl);
					uni.previewImage({
						urls: [avatarUrl],
						current: avatarUrl
					});
				} else {
					console.log('默认头像不支持预览');
				}
			},

			// 打开AI智能助手
			openAIAssistant() {
				console.log('打开AI智能助手');
				
				// 显示震动反馈
				uni.vibrateShort({
					type: 'medium'
				});
				
				// 重置加载状态并显示AI助手模态框
				this.aiWebviewLoading = true;
				this.showAIModal = true;
			},

			// 关闭AI助手模态框
			closeAIModal() {
				this.showAIModal = false;
			},

			// webview返回操作
			goBackInWebview() {
				console.log('webview返回操作');
				
				// 显示震动反馈
				uni.vibrateShort({
					type: 'light'
				});
				
				// 提供用户选择：返回我的页面或刷新AI助手
				uni.showActionSheet({
					itemList: ['返回我的页面', '刷新AI助手'],
					success: (res) => {
						if (res.tapIndex === 0) {
							// 返回我的页面 - 关闭模态框
							this.closeAIModal();
							uni.showToast({
								title: '已返回我的页面',
								icon: 'success',
								duration: 1500
							});
						} else if (res.tapIndex === 1) {
							// 刷新AI助手 - 重新加载webview
							this.refreshAIAssistant();
						}
					},
					fail: () => {
						// 用户取消操作
						console.log('用户取消返回操作');
					}
				});
			},

			// 刷新AI助手
			refreshAIAssistant() {
				console.log('刷新AI助手');
				
				// 显示加载状态
				this.aiWebviewLoading = true;
				
				// 临时隐藏webview并重新显示以实现刷新效果
				const currentUrl = this.aiAssistantUrl;
				this.aiAssistantUrl = '';
				
				this.$nextTick(() => {
					this.aiAssistantUrl = currentUrl;
					uni.showToast({
						title: 'AI助手已刷新',
						icon: 'success',
						duration: 1500
					});
				});
			},

			// webview加载完成
			onWebviewLoad() {
				console.log('AI助手webview加载完成');
				this.aiWebviewLoading = false;
			},

			// webview加载错误
			onWebviewError(e) {
				console.error('AI助手webview加载错误:', e);
				this.aiWebviewLoading = false;
				
				uni.showToast({
					title: 'AI助手加载失败',
					icon: 'error',
					duration: 2000
				});
			}
		}
	}
</script>

<style lang="scss">
	.my {
		background-color: #f5f6fa;
		min-height: 100vh;
		position: relative;

		.background {
			background-image: url('/static/subscribe/4.jpg');
			width: 100%;
			height: 480rpx;
			background-size: cover;
			background-position: center;
			position: relative;
			overflow: hidden;

			// 背景遮罩
			.backdrop-overlay {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background: linear-gradient(to bottom, rgba(33, 150, 243, 0.4), rgba(13, 71, 161, 0.7));
				backdrop-filter: blur(5px);
			}

			.user {
				position: relative;
				z-index: 1;
				display: flex;
				align-items: center;
				padding: 120rpx 50rpx;

				.avatar-container {
					position: relative;
					width: 180rpx;
					height: 180rpx;

					.avatar {
						width: 160rpx;
						height: 160rpx;
						border-radius: 50%;
						border: 4rpx solid rgba(255, 255, 255, 0.9);
						box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.2);
						position: absolute;
						top: 10rpx;
						left: 10rpx;
						z-index: 2;
					}

					.avatar-border {
						position: absolute;
						top: 0;
						left: 0;
						width: 180rpx;
						height: 180rpx;
						border-radius: 50%;
						background: linear-gradient(135deg, #2196F3, #64B5F6, #1976D2);
						z-index: 1;
						animation: rotate 8s linear infinite;
					}
				}

				.message {
					flex: 1;
					margin-left: 30rpx;

					.name {
						font-size: 36rpx;
						font-weight: 600;
						color: #FFFFFF;
						text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.2);
						margin-bottom: 12rpx;
					}

					.ID {
						font-size: 26rpx;
						color: rgba(255, 255, 255, 0.9);
						text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
					}
				}

				.userinfo {
					width: 60rpx;
					height: 60rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					background: rgba(255, 255, 255, 0.2);
					border-radius: 50%;
					transition: all 0.3s ease;
					
					&:active {
						transform: scale(0.92);
						background: rgba(255, 255, 255, 0.3);
					}
				}
			}
		}

		.list {
			margin: -80rpx 30rpx 30rpx;
			position: relative;
			z-index: 2;
			padding-bottom: 30rpx;
			
			&::after {
				content: '';
				position: fixed;
				bottom: 0;
				left: 0;
				right: 0;
				height: 160rpx;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
				background-size: cover;
				opacity: 0.7;
				z-index: 10;
				pointer-events: none;
			}

			.one {
				margin-bottom: 20rpx;
				display: flex;
				justify-content: space-between;
				align-items: center;
				background-color: #fff;
				border-radius: 16rpx;
				height: 110rpx;
				padding: 0 30rpx;
				box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);
				transition: all 0.3s ease;

				.left {
					display: flex;
					align-items: center;

					.icon-wrapper {
						width: 60rpx;
						height: 60rpx;
						margin-right: 20rpx;
						display: flex;
						align-items: center;
						justify-content: center;
						background: rgba(33, 150, 243, 0.1);
						border-radius: 50%;
						
						&.ai-wrapper {
							background: linear-gradient(135deg, rgba(0, 172, 193, 0.15), rgba(30, 136, 229, 0.15));
							border: 1px solid rgba(0, 172, 193, 0.2);
							
							.ai-icon {
								width: 40rpx;
								height: 40rpx;
								border-radius: 50%;
							}
						}
					}

					.text {
						font-size: 28rpx;
						color: #333;
						font-weight: 500;
					}
				}

				.right {
					display: flex;
					align-items: center;

					.count {
						font-size: 24rpx;
						color: #fff;
						background: #FF9800;
						padding: 4rpx 16rpx;
						border-radius: 20rpx;
						margin-right: 12rpx;
						font-weight: bold;
						min-width: 32rpx;
						text-align: center;
						box-shadow: 0 2rpx 6rpx rgba(255, 152, 0, 0.3);
					}
					
					.ai-badge {
						font-size: 22rpx;
						color: #fff;
						background: linear-gradient(135deg, #00ACC1, #1E88E5);
						padding: 4rpx 12rpx;
						border-radius: 16rpx;
						margin-right: 12rpx;
						font-weight: 600;
						text-align: center;
						box-shadow: 0 2rpx 8rpx rgba(0, 172, 193, 0.3);
						letter-spacing: 1rpx;
					}
				}
			}
		}

		.loading {
			position: fixed;
			top: 50%;
			left: 50%;
			transform: translate(-50%, -50%);
			z-index: 999;
			background-color: rgba(255, 255, 255, 0.9);
			border-radius: 12rpx;
			padding: 30rpx 40rpx;
			box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.1);
		}
	}

	// 点击效果
	.item-hover {
		transform: scale(0.98);
		background-color: rgba(33, 150, 243, 0.05) !important;
	}

	// 头像旋转动画
	@keyframes rotate {
		from {
			transform: rotate(0deg);
		}

		to {
			transform: rotate(360deg);
		}
	}

	// AI助手模态框样式
	.ai-modal {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 9999;
		display: flex;
		align-items: center;
		justify-content: center;
		backdrop-filter: blur(8rpx);
		
		.ai-modal-content {
			width: 92%;
			height: 85%;
			background-color: #ffffff;
			border-radius: 24rpx;
			overflow: hidden;
			box-shadow: 0 20rpx 60rpx rgba(0, 0, 0, 0.3);
			display: flex;
			flex-direction: column;
			animation: modalSlideIn 0.3s ease-out;
			
			.ai-modal-header {
				display: flex;
				align-items: center;
				justify-content: space-between;
				padding: 30rpx 40rpx;
				background: linear-gradient(135deg, #1E88E5, #00ACC1);
				color: #ffffff;
				box-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
				
				.ai-modal-left {
					display: flex;
					align-items: center;
					flex: 1;
					
					.ai-modal-back {
						width: 50rpx;
						height: 50rpx;
						background-color: rgba(255, 255, 255, 0.15);
						border-radius: 50%;
						display: flex;
						align-items: center;
						justify-content: center;
						margin-right: 24rpx;
						transition: all 0.3s ease;
						border: 1px solid rgba(255, 255, 255, 0.2);
						
						&:active {
							background-color: rgba(255, 255, 255, 0.25);
							transform: scale(0.9);
						}
					}
					
					.ai-modal-title {
						font-size: 36rpx;
						font-weight: 600;
						text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.2);
					}
				}
				
				.ai-modal-close {
					width: 60rpx;
					height: 60rpx;
					background-color: rgba(255, 255, 255, 0.15);
					border-radius: 50%;
					display: flex;
					align-items: center;
					justify-content: center;
					transition: all 0.3s ease;
					border: 1px solid rgba(255, 255, 255, 0.2);
					
					&:active {
						background-color: rgba(255, 255, 255, 0.25);
						transform: scale(0.9);
					}
				}
			}
			
			.ai-modal-body {
				flex: 1;
				position: relative;
				
				.ai-loading-overlay {
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background-color: #ffffff;
					display: flex;
					align-items: center;
					justify-content: center;
					z-index: 10;
					
					.ai-loading-content {
						display: flex;
						flex-direction: column;
						align-items: center;
						
						.ai-loading-spinner {
							width: 80rpx;
							height: 80rpx;
							border: 6rpx solid rgba(30, 136, 229, 0.2);
							border-top-color: rgba(30, 136, 229, 0.8);
							border-radius: 50%;
							animation: spin 1.2s linear infinite;
							margin-bottom: 30rpx;
						}
						
						.ai-loading-text {
							font-size: 32rpx;
							color: #666;
							font-weight: 500;
						}
					}
				}
				
				.ai-webview {
					width: 100%;
					height: 100%;
				}
			}
		}
	}

	@keyframes modalSlideIn {
		from {
			opacity: 0;
			transform: scale(0.9) translateY(50rpx);
		}
		to {
			opacity: 1;
			transform: scale(1) translateY(0);
		}
	}

	@keyframes spin {
		0% {
			transform: rotate(0deg);
		}
		100% {
			transform: rotate(360deg);
		}
	}
</style>