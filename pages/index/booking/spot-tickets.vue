<template>
	<view class="booking-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>
			
			<!-- 我的门票按钮 -->
			<view class="my-tickets-btn" @tap="goToMyTickets">
				<uni-icons type="ticket" size="20" color="#fff"></uni-icons>
				<text>我的门票</text>
			</view>
			
			<view class="title-box">
				<text class="title">{{ spotName || '景点门票' }}</text>
				<text class="subtitle">预订{{ spotName || '景点' }}门票，畅享日照文化之旅</text>
			</view>
		</view>
		
		<!-- 类别筛选标签 -->
		<view class="filter-tabs">
			<view 
				class="tab-item" 
				v-for="(tab, index) in filterTabs" 
				:key="index"
				:class="{'active': activeTab === index}"
				@tap="switchTab(index)"
			>
				<text>{{ tab.name }}</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载门票信息...</text>
		</view>
		
		<!-- 错误提示 -->
		<view class="error-container" v-else-if="hasError">
			<uni-icons type="error" size="50" color="#d81e06"></uni-icons>
			<text class="error-text">{{ errorMsg }}</text>
			<button class="retry-btn" @tap="getSpotTickets">重新加载</button>
		</view>
		
		<!-- 门票列表 -->
		<view class="ticket-list" v-else-if="filteredTickets && filteredTickets.length > 0">
			<view class="ticket-card" v-for="ticket in filteredTickets" :key="ticket.id" @tap="selectTicket(ticket)">
				<view class="ticket-header">
					<view class="ticket-name">{{ ticket.name }}</view>
					<view class="ticket-status-wrapper">
						<!-- 票种标签 - 移到与状态并列位置 -->
						<view class="ticket-badge" v-if="ticket.badge">
							{{ ticket.badge }}
						</view>
						<view class="ticket-status" :class="{'status-active': ticket.status === 1, 'status-inactive': ticket.status !== 1}">
							{{ ticket.status === 1 ? '在售' : '停售' }}
						</view>
					</view>
				</view>
				
				<view class="ticket-content">
					<view class="ticket-desc">{{ ticket.description }}</view>
					<view class="ticket-meta">
						<view class="price">
							<!-- 免费门票显示 -->
							<text v-if="ticket.price == 0 || ticket.price === '0'" class="free-text">免费</text>
							<!-- 付费门票显示 -->
							<template v-else>
								<text class="currency">¥</text>
								<text class="amount">{{ formatPrice(ticket.price) }}</text>
							</template>
						</view>
						<view class="stock">
							<uni-icons type="info" size="14" color="#666"></uni-icons>
							<text>剩余: {{ ticket.stock }}</text>
						</view>
						<view class="limit">
							<uni-icons type="calendar" size="14" color="#666"></uni-icons>
							<text>日限: {{ ticket.daily_limit }}</text>
						</view>
					</view>
				</view>
				
				<view class="ticket-button" :class="{'disabled': ticket.status !== 1 || ticket.stock <= 0}">
					<text>{{ ticket.status === 1 && ticket.stock > 0 ? '立即预订' : '暂无法预订' }}</text>
					<uni-icons v-if="ticket.status === 1 && ticket.stock > 0" type="right" size="14" color="#fff"></uni-icons>
				</view>
			</view>
		</view>
		
		<!-- 空状态提示 -->
		<view class="empty-container" v-else>
			<image src="/static/empty.png" mode="aspectFit"></image>
			<text class="empty-text">{{ spotName ? `未找到「${spotName}」的相关门票` : '该景点暂无门票信息' }}</text>
			<view class="empty-tips">
				<text>{{ spotName ? '可能门票名称不匹配，或暂未上架相关门票' : '请联系客服或查看其他景点' }}</text>
			</view>
		</view>
		
		<!-- 底部装饰元素 -->
		<view class="bottom-decoration">
			<view class="deco-pattern"></view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	
	export default {
		data() {
			return {
				spotId: null, // 景点ID
				spotName: '', // 景点名称
				tickets: [], // 门票列表
				isLoading: false, // 加载状态
				hasError: false, // 错误状态
				errorMsg: '加载失败，请重试', // 错误信息
				filterTabs: [
					{ name: '全部', type: 'all' },
					{ name: '成人票', type: 'adult' },
					{ name: '优惠票', type: 'discount' },
					{ name: '特殊票', type: 'special' }
				],
				activeTab: 0, // 当前激活的标签
				isLogin: false, // 登录状态
				// 添加分页相关数据
				pagination: {
					page: 1,
					totalPages: 1,
					hasMore: false
				}
			};
		},
		computed: {
			// 根据过滤条件过滤门票
			filteredTickets() {
				// 首先过滤掉id为1的门票
				const filteredByIdList = this.tickets.filter(ticket => ticket.id !== 1);
				
				// 如果选择的是"全部"标签，返回所有门票
				if (this.activeTab === 0) return filteredByIdList;
				
				// 根据选中的标签类型进行分类筛选
				const tabType = this.filterTabs[this.activeTab].type;
				return filteredByIdList.filter(ticket => {
					// 获取门票的分类ID，可能的字段名：category_id, type_id, ticket_type
					const categoryId = ticket.category_id || ticket.type_id || ticket.ticket_type;
					
					console.log(`门票[${ticket.name}] - categoryId: ${categoryId}, tabType: ${tabType}`);
					
					// 根据分类ID进行筛选
					if (tabType === 'adult' && categoryId === 2) return true;      // 成人票
					if (tabType === 'discount' && categoryId === 3) return true;   // 优惠票  
					if (tabType === 'special' && categoryId === 4) return true;    // 特殊票
					
					// 如果没有分类ID，回退到名称匹配（兼容旧数据）
					if (!categoryId) {
						if (tabType === 'adult' && ticket.name.includes('成人')) return true;
						if (tabType === 'discount' && (ticket.is_discount === 1 || ticket.name.includes('优惠') || ticket.name.includes('学生') || ticket.name.includes('老人'))) return true;
						if (tabType === 'special' && (ticket.is_vip === 1 || ticket.name.includes('VIP') || ticket.name.includes('团体') || ticket.name.includes('特殊'))) return true;
					}
					
					return false;
				});
			}
		},
		onLoad(option) {
			// 获取传入的景点参数
			if (option && option.spotId) {
				this.spotId = parseInt(option.spotId);
			}
			if (option && option.spotName) {
				this.spotName = decodeURIComponent(option.spotName);
			}
			
			// 如果没有景点ID，返回上一页
			if (!this.spotId) {
				uni.showToast({
					title: '景点信息不完整',
					icon: 'none'
				});
				setTimeout(() => {
					uni.navigateBack();
				}, 1500);
				return;
			}
			
			this.getSpotTickets();
			this.checkLoginStatus();
		},
		// 每次显示页面时检查登录状态
		onShow() {
			this.checkLoginStatus();
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.getSpotTickets(true);
		},
		methods: {
			// 检查登录状态
			checkLoginStatus() {
				try {
					// 从本地存储中获取token或用户信息
					const token = uni.getStorageSync('token');
					const userInfo = uni.getStorageSync('userInfo');
					
					// 如果有token或用户信息，则认为已登录
					this.isLogin = !!(token && userInfo);
					console.log('当前登录状态:', this.isLogin ? '已登录' : '未登录');
				} catch(e) {
					console.error('检查登录状态出错:', e);
					this.isLogin = false;
				}
			},
			
			// 获取景点门票列表
			getSpotTickets(isPullDown = false) {
				if (!isPullDown) {
					this.isLoading = true;
				}
				this.hasError = false;
				
				// 重置分页信息
				this.pagination.page = 1;
				this.tickets = []; // 清空现有数据
				
				// 获取所有门票列表，然后根据景点名称进行筛选
				const params = {
					page: this.pagination.page
					// 移除 spot_id 参数，获取所有门票
				};
				
				api.tickets.getTicketList(params)
					.then(res => {
						console.log(`所有门票列表数据:`, res);
						console.log(`当前景点名称: ${this.spotName}`);
						if (res.code === 200 && res.data) {
							// 保存门票数据
							if (res.data.tickets && Array.isArray(res.data.tickets)) {
								// 通过景点全称进行筛选
								this.tickets = res.data.tickets.filter(ticket => {
									if (!this.spotName) return false;
									
									// 检查门票相关字段是否包含当前景点名称
									const spotName = this.spotName.trim();
									
									// 检查多个可能的字段
									const fieldsToCheck = [
										ticket.spot_name,       // 景点名称
										ticket.venue,           // 场馆名称
										ticket.venue_name,      // 场馆名称
										ticket.description,     // 描述
										ticket.name,            // 门票名称
										ticket.title,           // 标题
										ticket.location,        // 位置
										ticket.address          // 地址
									];
									
									console.log(`检查门票[${ticket.name}]的相关字段:`, {
										spot_name: ticket.spot_name,
										venue: ticket.venue,
										venue_name: ticket.venue_name,
										description: ticket.description,
										name: ticket.name,
										title: ticket.title,
										location: ticket.location,
										address: ticket.address
									});
									
									// 检查是否有任何字段包含景点名称
									const isMatch = fieldsToCheck.some(field => {
										if (!field) return false;
										const fieldStr = String(field).trim();
										
										// 完全匹配
										if (fieldStr === spotName) return true;
										
										// 包含匹配
										if (fieldStr.includes(spotName)) return true;
										
										// 反向包含匹配（景点名称包含字段内容）
										if (spotName.includes(fieldStr) && fieldStr.length > 2) return true;
										
										return false;
									});
									
									if (isMatch) {
										console.log(`✓ 门票[${ticket.name}]匹配景点[${spotName}]`);
									}
									
									return isMatch;
								});
								
								console.log(`筛选结果: 找到 ${this.tickets.length} 张相关门票`);
								
								// 如果没有找到相关门票，显示提示信息
								if (this.tickets.length === 0) {
									console.log(`未找到景点[${this.spotName}]的相关门票`);
								}
							}
							
							// 更新分页信息
							if (res.data.pagination) {
								this.pagination = {
									page: res.data.pagination.page,
									totalPages: res.data.pagination.total_pages,
									hasMore: res.data.pagination.page < res.data.pagination.total_pages
								};
							}
							
							// 成功获取数据显示提示
							if (isPullDown) {
								uni.showToast({
									title: '刷新成功',
									icon: 'success'
								});
							}
						} else {
							// 获取失败，显示错误信息
							this.hasError = true;
							this.errorMsg = res.message || '获取门票数据失败';
							console.error('门票数据返回错误:', res);
							uni.showToast({
								title: this.errorMsg,
								icon: 'none'
							});
						}
					})
					.catch(err => {
						console.error('请求门票数据出错:', err);
						this.hasError = true;
						this.errorMsg = '网络请求失败，请检查网络连接';
						uni.showToast({
							title: this.errorMsg,
							icon: 'none'
						});
					})
					.finally(() => {
						this.isLoading = false;
						// 停止下拉刷新动画
						uni.stopPullDownRefresh();
				});
			},
			
			// 格式化价格，保留两位小数
			formatPrice(price) {
				return parseFloat(price).toFixed(2);
			},
			
			// 选择门票
			selectTicket(ticket) {
				if (!ticket || !ticket.id) {
					uni.showToast({
						title: '门票信息不完整',
						icon: 'none'
					});
					return;
				}
				
				if (ticket.status !== 1 || ticket.stock <= 0) {
					uni.showToast({
						title: '该门票暂无法预订',
						icon: 'none'
					});
					return;
				}
				
				// 检查登录状态
				if (!this.isLogin) {
					this.showLoginTips('预订门票需要先登录账号');
					return;
				}
				
				// 构建跳转参数
				const params = {
					id: ticket.id,
					name: encodeURIComponent(ticket.name),
					price: ticket.price,
					description: encodeURIComponent(ticket.description),
					stock: ticket.stock,
					dailyLimit: ticket.daily_limit,
					status: ticket.status
				};
				
				// 构建URL查询字符串
				const queryString = Object.entries(params)
					.map(([key, value]) => `${key}=${value}`)
					.join('&');
				
				// 跳转到门票详情/确认页
				uni.navigateTo({
					url: `/pages/index/booking/confirm?${queryString}`,
					success: () => {
						console.log('跳转到确认页面成功');
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.showToast({
							title: '页面跳转失败',
							icon: 'none'
						});
					}
				});
			},
			
			// 切换标签
			switchTab(index) {
				if (this.activeTab === index) return;
				this.activeTab = index;
				
				// 切换动画效果
				uni.vibrateShort({
					success: function () {
						console.log('切换标签触感反馈');
					}
				});
			},
			
			// 返回上一页
			goBack() {
				uni.navigateBack({
					delta: 1,
					success: () => {
						console.log('返回上一页');
					},
					fail: () => {
						// 如果没有上一页，则返回首页
						uni.switchTab({
							url: '/pages/index/index'
						});
					}
				});
			},
			
			// 跳转到我的门票页面
			goToMyTickets() {
				// 检查登录状态
				if (!this.isLogin) {
					this.showLoginTips('查看我的门票需要先登录账号');
					return;
				}
				
				uni.navigateTo({
					url: '/pages/user/tickets',
					success: () => {
						console.log('跳转到我的门票页面成功');
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.showToast({
							title: '页面跳转失败',
							icon: 'none'
						});
					}
				});
			},
			
			// 显示登录提示
			showLoginTips(message) {
				uni.showModal({
					title: '提示',
					content: message || '该功能需要登录后才能使用',
					confirmText: '去登录',
					cancelText: '暂不登录',
					success: (res) => {
						if (res.confirm) {
							// 跳转到登录页面
							uni.navigateTo({
								url: '/pages/login/login',
								success: () => {
									console.log('跳转到登录页面成功');
								},
								fail: (err) => {
									console.error('跳转失败:', err);
									uni.showToast({
										title: '无法跳转到登录页面',
										icon: 'none'
									});
								}
							});
						}
					}
				});
			}
		}
	}
</script>

<style lang="scss">
	.booking-container {
		min-height: 100vh;
		background-color: #F9FCFF;
		padding-bottom: 120rpx;
		position: relative;
	}
	
	.header {
		background: linear-gradient(135deg, #1E88E5 0%, #3498DB 50%, #5DADE2 100%);
		padding: 120rpx 40rpx 100rpx;
		position: relative;
		border-bottom-left-radius: 40rpx;
		border-bottom-right-radius: 40rpx;
		box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.15);
		
		// 返回按钮
		.back-btn {
			position: absolute;
			left: 30rpx;
			top: 90rpx;
			width: 64rpx;
			height: 64rpx;
			background: rgba(0, 0, 0, 0.15);
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: all 0.3s ease;
			z-index: 10;
			
			&:active {
				transform: scale(0.9);
				background: rgba(0, 0, 0, 0.25);
			}
			
			&::after {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				border-radius: 50%;
				border: 1px solid rgba(255, 255, 255, 0.2);
				box-sizing: border-box;
			}
		}
		
		// 我的门票按钮
		.my-tickets-btn {
			position: absolute;
			right: 30rpx;
			top: 90rpx;
			height: 64rpx;
			background: rgba(255, 255, 255, 0.2);
			border-radius: 32rpx;
			padding: 0 20rpx;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: all 0.3s ease;
			z-index: 10;
			backdrop-filter: blur(5px);
			-webkit-backdrop-filter: blur(5px);
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.2);
			border: 1px solid rgba(255, 255, 255, 0.3);
			
			&:active {
				transform: scale(0.95);
				background: rgba(255, 255, 255, 0.25);
			}
			
			uni-icons {
				margin-right: 8rpx;
				opacity: 0.95;
			}
			
			text {
				font-size: 26rpx;
				color: #fff;
				font-weight: 500;
				text-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.2);
			}
		}
		
		&::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			right: 0;
			height: 60rpx;
			background: linear-gradient(to top, rgba(255, 255, 255, 0.1), transparent);
			border-bottom-left-radius: 40rpx;
			border-bottom-right-radius: 40rpx;
		}
		
		// 装饰图案
		&::before {
			content: '';
			position: absolute;
			right: 40rpx;
			top: 80rpx;
			width: 120rpx;
			height: 120rpx;
			background-image: radial-gradient(circle, rgba(255,255,255,0.15) 1px, transparent 2px);
			background-size: 18rpx 18rpx;
			border-radius: 50%;
			opacity: 0.8;
		}
		
		.title-box {
			padding-left: 50rpx;
			padding-top: 20rpx;
			
			.title {
				font-size: 48rpx;
				color: #ffffff;
				font-weight: 600;
				margin-bottom: 12rpx;
				display: block;
				text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.2);
			}
			
			.subtitle {
				font-size: 28rpx;
				color: rgba(255, 255, 255, 0.9);
				font-weight: 400;
			}
		}
	}
	
	// 类别筛选标签
	.filter-tabs {
		display: flex;
		justify-content: space-between;
		padding: 0 30rpx;
		margin: -50rpx auto 30rpx;
		position: relative;
		z-index: 10;
		
		.tab-item {
			background: #fff;
			flex: 1;
			margin: 0 10rpx;
			padding: 20rpx 0;
			text-align: center;
			border-radius: 16rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			position: relative;
			transition: all 0.3s ease;
			
			&:first-child {
				margin-left: 0;
			}
			
			&:last-child {
				margin-right: 0;
			}
			
			text {
				font-size: 26rpx;
				color: #666;
				font-weight: 500;
				transition: all 0.3s ease;
			}
			
			&::after {
				content: '';
				position: absolute;
				bottom: 10rpx;
				left: 50%;
				transform: translateX(-50%);
				width: 0;
				height: 4rpx;
				background: linear-gradient(to right, #1E88E5, #3498DB);
				border-radius: 4rpx;
				transition: all 0.3s ease;
			}
			
			&.active {
				background: rgba(255, 255, 255, 0.95);
				box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.15);
				transform: translateY(-4rpx);
				
				text {
					color: #1E88E5;
					font-weight: 600;
				}
				
				&::after {
					width: 40rpx;
				}
			}
			
			&:active {
				transform: scale(0.95);
			}
		}
	}
	
	.loading-container, .error-container, .empty-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		margin-top: 120rpx;
		padding: 0 60rpx;
	}
	
	.loading-spinner {
		width: 60rpx;
		height: 60rpx;
		border: 4rpx solid rgba(30, 136, 229, 0.2);
		border-top-color: rgba(30, 136, 229, 0.8);
		border-radius: 50%;
		animation: spin 1.2s linear infinite;
	}
	
	.loading-text, .error-text, .empty-text {
		margin-top: 30rpx;
		font-size: 28rpx;
		color: #666;
		text-align: center;
	}
	
	.error-text {
		color: #F44336;
		margin-bottom: 20rpx;
	}
	
	.retry-btn {
		margin-top: 30rpx;
		background: linear-gradient(135deg, #1E88E5, #3498DB);
		color: #fff;
		font-size: 28rpx;
		padding: 16rpx 40rpx;
		border-radius: 40rpx;
		box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
	}
	
	.empty-container {
		image {
			width: 240rpx;
			height: 240rpx;
			opacity: 0.7;
		}
		
		.empty-tips {
			margin-top: 20rpx;
			font-size: 24rpx;
			color: #999;
		}
	}
	
	.ticket-list {
		margin: 30rpx 30rpx;
		position: relative;
		z-index: 10;
		
		.ticket-card {
			background: #ffffff;
			border-radius: 20rpx;
			box-shadow: 0 6rpx 20rpx rgba(0, 0, 0, 0.08);
			margin-bottom: 30rpx;
			overflow: hidden;
			position: relative;
			border: 1px solid rgba(30, 136, 229, 0.05);
			transition: all 0.3s ease;
			
			&:active {
				transform: translateY(4rpx);
				box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.06);
			}
			
			// 上边镂空
			&::before {
				content: '';
				position: absolute;
				left: -10rpx;
				top: 70%;
				width: 20rpx;
				height: 40rpx;
				background: #F9FCFF;
				border-radius: 0 20rpx 20rpx 0;
				z-index: 2;
			}
			
			// 下边镂空
			&::after {
				content: '';
				position: absolute;
				right: -10rpx;
				top: 70%;
				width: 20rpx;
				height: 40rpx;
				background: #F9FCFF;
				border-radius: 20rpx 0 0 20rpx;
				z-index: 2;
			}
			
			.ticket-header {
				padding: 30rpx;
				display: flex;
				justify-content: space-between;
				align-items: center;
				border-bottom: 1px dashed rgba(0, 0, 0, 0.1);
				
				.ticket-name {
					font-size: 36rpx;
					font-weight: 600;
					color: #333;
				}
				
				// 新增包装层，用于包含票种标签和状态
				.ticket-status-wrapper {
					display: flex;
					align-items: center;
					gap: 15rpx; // 设置元素之间的间距
				}
				
				// 票种标签 - 与状态并列
				.ticket-badge {
					background: linear-gradient(135deg, #FFA000, #FF8F00);
					color: #fff;
					font-size: 22rpx;
					font-weight: 600;
					padding: 6rpx 15rpx;
					border-radius: 20rpx;
					box-shadow: 0 2rpx 6rpx rgba(0, 0, 0, 0.15);
				}
				
				.ticket-status {
					font-size: 24rpx;
					padding: 6rpx 16rpx;
					border-radius: 20rpx;
					
					&.status-active {
						background-color: rgba(76, 175, 80, 0.15);
						color: #4CAF50;
					}
					
					&.status-inactive {
						background-color: rgba(244, 67, 54, 0.15);
						color: #F44336;
					}
				}
			}
			
			.ticket-content {
				padding: 30rpx;
				
				.ticket-desc {
					font-size: 28rpx;
					color: #666;
					line-height: 1.5;
					margin-bottom: 30rpx;
				}
				
				.ticket-meta {
					display: flex;
					align-items: center;
					flex-wrap: wrap;
					
					.price {
						margin-right: 40rpx;
						display: flex;
						align-items: flex-end;
						
						.currency {
							font-size: 26rpx;
							color: #FFA000;
							font-weight: 600;
							margin-right: 4rpx;
						}
						
						.amount {
							font-size: 42rpx;
							color: #FFA000;
							font-weight: 700;
							line-height: 1;
						}
						
						.free-text {
							font-size: 38rpx;
							color: #4CAF50;
							font-weight: 700;
							line-height: 1;
							background: linear-gradient(45deg, #4CAF50, #81C784);
							-webkit-background-clip: text;
							-webkit-text-fill-color: transparent;
							background-clip: text;
							position: relative;
							
							&::after {
								content: '';
								position: absolute;
								bottom: -2rpx;
								left: 0;
								right: 0;
								height: 2rpx;
								background: linear-gradient(45deg, #4CAF50, #81C784);
								border-radius: 1rpx;
								opacity: 0.6;
							}
						}
					}
					
					.stock, .limit {
						display: flex;
						align-items: center;
						font-size: 24rpx;
						color: #666;
						margin-right: 20rpx;
						
						text {
							margin-left: 6rpx;
						}
					}
				}
			}
			
			.ticket-button {
				background: linear-gradient(135deg, #1E88E5, #3498DB);
				color: #fff;
				text-align: center;
				padding: 24rpx 0;
				font-size: 30rpx;
				font-weight: 500;
				position: relative;
				transition: all 0.3s ease;
				display: flex;
				align-items: center;
				justify-content: center;
				
				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					width: 100%;
					height: 100%;
					background: linear-gradient(to bottom, rgba(255, 255, 255, 0.1), transparent);
				}
				
				uni-icons {
					margin-left: 8rpx;
					opacity: 0.9;
				}
				
				&:active {
					background: linear-gradient(135deg, #1565C0, #1976D2);
				}
				
				&.disabled {
					background: linear-gradient(135deg, #90A4AE, #78909C);
				}
			}
		}
	}
	
	// 底部装饰
	.bottom-decoration {
		position: fixed;
		bottom: 0;
		left: 0;
		width: 100%;
		height: 80rpx;
		overflow: hidden;
		pointer-events: none;
		
		.deco-pattern {
			position: absolute;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 30rpx;
			background-image: 
				radial-gradient(circle at center, #1E88E5 2px, transparent 2px),
				radial-gradient(circle at center, #1E88E5 2px, transparent 2px);
			background-size: 24rpx 24rpx;
			background-position: 0 0, 12rpx 12rpx;
			opacity: 0.15;
		}
		
		&::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: linear-gradient(to top, rgba(249, 252, 255, 1) 0%, rgba(249, 252, 255, 0.9) 50%, rgba(249, 252, 255, 0) 100%);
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
