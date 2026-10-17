<template>
	<view class="order-list-container" :style="{ paddingTop: (statusBarHeight + 88 + 80 + 20) + 'rpx' }">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">我的订单</text>
			<view class="placeholder" style="width: 60rpx;"></view>
		</view>
		
		<!-- 订单类型选项卡 -->
		<view class="order-tabs" :style="{ top: (statusBarHeight + 44) + 'px' }">
			<view 
				class="tab-item" 
				v-for="(tab, index) in tabs" 
				:key="index" 
				:class="{ active: currentTab === index }"
				@tap="switchTab(index)"
			>
				<text>{{ tab.name }}</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>
		
		<!-- 空数据提示 -->
		<view class="empty-container" v-else-if="orders.length === 0">
			<image src="/static/empty-order.png" mode="aspectFit"></image>
			<text>暂无订单数据</text>
			<button class="go-shopping-btn" @tap="goShopping">去购物</button>
		</view>
		
		<!-- 订单列表 -->
		<scroll-view 
			class="order-list" 
			scroll-y 
			v-else
			@scrolltolower="loadMore"
			refresher-enabled
			:refresher-triggered="refreshing"
			@refresherrefresh="onRefresh"
			:style="{ height: `calc(100vh - ${statusBarHeight}px - 88rpx - 80rpx - 20rpx)` }"
		>
			<view class="order-list-padding">
				<view 
					class="order-item" 
					v-for="(order, index) in orders" 
					:key="index"
					@tap="goToOrderDetail(order.orderNo || order.order_no || order.id)"
				>
					<view class="order-header">
						<text class="order-no">订单号：{{ order.orderNo || order.order_no }}</text>
						<text class="order-status" :class="'status-' + order.status">{{ getStatusText(order.status) }}</text>
					</view>
					
					<view class="order-goods">
						<view class="goods-item" v-for="(item, idx) in order.items" :key="idx">
							<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
							<view class="goods-info">
								<text class="goods-name">{{ item.name }}</text>
								<view class="goods-price-count">
									<text class="goods-price">¥{{ item.price }}</text>
									<text class="goods-count">x{{ item.quantity }}</text>
								</view>
							</view>
						</view>
					</view>
					
					<view class="order-footer">
						<view class="order-total">
							<text>共{{ getTotalCount(order.items) }}件商品 总计：</text>
							<text class="total-price">¥{{ (order.payAmount || order.pay_amount || 0).toFixed(2) }}</text>
						</view>
						
						<view class="order-actions">
							<button 
								class="btn btn-default"
								v-if="order.status === 0 || order.status === 'pending'"
								@tap.stop="cancelOrder(order)"
							>取消订单</button>
							<button 
								class="btn btn-primary"
								v-if="order.status === 0 || order.status === 'pending'"
								@tap.stop="payOrder(order)"
							>立即支付</button>
							<button 
								class="btn btn-default"
								v-if="order.status === 2 || order.status === 'shipped'"
								@tap.stop="confirmReceived(order)"
							>确认收货</button>
							<button 
								class="btn btn-default"
								v-if="order.status === 3 || order.status === 'completed'"
								@tap.stop="viewLogistics(order)"
							>查看物流</button>
						</view>
					</view>
				</view>
				
				<!-- 加载更多提示 -->
				<view class="load-more" v-if="orders.length > 0">
					<text v-if="hasMore">上拉加载更多</text>
					<text v-else>没有更多订单了</text>
				</view>
			</view>
		</scroll-view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	
	export default {
		data() {
			return {
				statusBarHeight: 0,
				isLoading: true,
				refreshing: false,
				orders: [],
				currentTab: 0,
				page: 1,
				pageSize: 10,
				hasMore: true,
				tabs: [
					{ name: '全部', status: null },
					{ name: '待付款', status: 0 },
					{ name: '待发货', status: 1 },
					{ name: '待收货', status: 2 },
					{ name: '已完成', status: 3 }
				],
				baseURL: 'https://api.zwolno.icu'
			}
		},
		onLoad() {
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 加载订单列表
			this.loadOrders();
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 切换选项卡
			switchTab(index) {
				if (this.currentTab === index) return;
				this.currentTab = index;
				this.page = 1;
				this.orders = [];
				this.hasMore = true;
				this.loadOrders();
			},
			
			// 加载订单列表
			async loadOrders() {
				if (!this.hasMore && this.page > 1) return;
				
				this.isLoading = true;
				
				try {
					const params = {
						page: this.page,
						pageSize: this.pageSize
					};
					
					// 添加状态过滤
					if (this.tabs[this.currentTab].status !== null) {
						params.status = this.tabs[this.currentTab].status;
					}
					
					// 调用API获取订单列表
					const response = await api.order.getOrders(params);
					console.log('订单列表响应:', response);
					
					if (response.code === 200 && response.data) {
						// 处理订单数据
						const newOrders = response.data.list || [];
						if (this.page === 1) {
							this.orders = newOrders;
						} else {
							this.orders = [...this.orders, ...newOrders];
						}
						
						// 更新分页信息
						this.hasMore = this.orders.length < response.data.total;
					} else {
						console.warn('获取订单列表失败:', response);
						uni.showToast({
							title: response.message || '获取订单列表失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('获取订单列表错误:', error);
					uni.showToast({
						title: '网络异常，请稍后重试',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
					this.refreshing = false;
				}
			},
			
			// 加载更多
			loadMore() {
				if (!this.hasMore) return;
				this.page++;
				this.loadOrders();
			},
			
			// 下拉刷新
			onRefresh() {
				this.refreshing = true;
				this.page = 1;
				this.hasMore = true;
				this.loadOrders();
			},
			
			// 获取订单状态文本
			getStatusText(status) {
				const statusMap = {
					0: '待付款',
					1: '待发货',
					2: '待收货',
					3: '已完成',
					4: '已取消',
					'pending': '待付款',
					'paid': '待发货',
					'shipped': '待收货',
					'completed': '已完成',
					'cancelled': '已取消'
				};
				return statusMap[status] || '未知状态';
			},
			
			// 获取商品总数量
			getTotalCount(items) {
				if (!items || !items.length) return 0;
				return items.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
			},
			
			// 获取图片完整URL
			getImageUrl(image) {
				if (!image) return '/static/default-product.png';
				if (image.startsWith('http')) return image;
				if (image.startsWith('/static')) return image;
				return `${this.baseURL}${image}`;
			},
			
			// 跳转到订单详情
			goToOrderDetail(orderIdentifier) {
				// 添加调试日志
				console.log('跳转到订单详情，参数:', orderIdentifier);
				
				// 确保参数不为空
				if (!orderIdentifier) {
					console.error('订单标识符为空');
					uni.showToast({
						title: '订单信息错误',
						icon: 'none'
					});
					return;
				}
				
				uni.navigateTo({
					url: `/pages/mall/order?id=${orderIdentifier}`
				});
			},
			
			// 去购物
			goShopping() {
				uni.switchTab({
					url: '/pages/mall/mall'
				});
			},
			
			// 取消订单
			cancelOrder(order) {
				uni.showModal({
					title: '提示',
					content: '确定要取消这个订单吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({ title: '处理中...' });
								
								const orderNo = order.orderNo || order.order_no || order.id;
								console.log('取消订单，订单号:', orderNo);
								const response = await api.order.cancelOrder(orderNo);
								
								uni.hideLoading();
								
								if (response.code === 200) {
									uni.showToast({
										title: '订单已取消',
										icon: 'success'
									});
									
									// 刷新订单列表
									this.onRefresh();
								} else {
									uni.showToast({
										title: response.message || '取消失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('取消订单失败:', error);
								uni.hideLoading();
								uni.showToast({
									title: '取消失败，请稍后重试',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 支付订单
			async payOrder(order) {
				try {
					uni.showLoading({ title: '正在支付...' });
					
					const orderNo = order.orderNo || order.order_no || order.id;
					console.log('支付订单，订单号:', orderNo);
					const response = await api.order.payOrder(orderNo, 'wechat');
					
					setTimeout(() => {
						uni.hideLoading();
						
						if (response.code === 200) {
							uni.showToast({
								title: '支付成功',
								icon: 'success'
							});
							
							// 刷新订单列表
							this.onRefresh();
						} else {
							uni.showToast({
								title: response.message || '支付失败',
								icon: 'none'
							});
						}
					}, 1500);
				} catch (error) {
					console.error('支付失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '支付失败，请稍后重试',
						icon: 'none'
					});
				}
			},
			
			// 确认收货
			confirmReceived(order) {
				uni.showModal({
					title: '提示',
					content: '确认已收到商品吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({ title: '处理中...' });
								
								const orderNo = order.orderNo || order.order_no || order.id;
								console.log('确认收货，订单号:', orderNo);
								const response = await api.order.updateOrderStatus(orderNo, 3);
								
								uni.hideLoading();
								
								if (response.code === 200) {
									uni.showToast({
										title: '确认收货成功',
										icon: 'success'
									});
									
									// 刷新订单列表
									this.onRefresh();
								} else {
									uni.showToast({
										title: response.message || '操作失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('确认收货失败:', error);
								uni.hideLoading();
								uni.showToast({
									title: '操作失败，请稍后重试',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 查看物流
			viewLogistics(order) {
				uni.showToast({
					title: '物流查询功能开发中',
					icon: 'none'
				});
			}
		}
	}
</script>

<style lang="scss">
.order-list-container {
	min-height: 100vh;
	background-color: #f5f6fa;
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

.order-tabs {
	position: fixed;
	left: 0;
	right: 0;
	height: 80rpx;
	background: #fff;
	display: flex;
	justify-content: space-around;
	align-items: center;
	border-bottom: 1rpx solid rgba(33, 150, 243, 0.1);
	z-index: 99;
	box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.03);
	overflow-x: auto;
	white-space: nowrap;
	
	&::-webkit-scrollbar {
		display: none;
	}
}

.tab-item {
	height: 100%;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 28rpx;
	color: #666;
	position: relative;
	padding: 0 20rpx;
	transition: all 0.3s ease;
	
	&.active {
		color: #2196F3;
		font-weight: 500;
		
		&:after {
			content: "";
			position: absolute;
			bottom: 0;
			left: 50%;
			transform: translateX(-50%);
			width: 40rpx;
			height: 4rpx;
			background: linear-gradient(90deg, #2196F3, #1976D2);
			border-radius: 2rpx;
		}
	}
	
	&:active {
		transform: scale(0.95);
	}
}

.loading-container {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	height: 60vh;
}

.loading-spinner {
	width: 60rpx;
	height: 60rpx;
	border: 6rpx solid rgba(33, 150, 243, 0.1);
	border-top: 6rpx solid #2196F3;
	border-radius: 50%;
	animation: spin 1s linear infinite;
}

.loading-text {
	margin-top: 20rpx;
	color: #666;
	font-size: 28rpx;
}

@keyframes spin {
	0% { transform: rotate(0deg); }
	100% { transform: rotate(360deg); }
}

.empty-container {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	padding-top: 100rpx;
	
	image {
		width: 240rpx;
		height: 240rpx;
		margin-bottom: 30rpx;
		opacity: 0.8;
		animation: float 3s ease-in-out infinite;
	}
	
	text {
		font-size: 28rpx;
		color: #999;
		margin-bottom: 40rpx;
		text-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.05);
	}
}

@keyframes float {
	0% {
		transform: translateY(0);
	}
	50% {
		transform: translateY(-10rpx);
	}
	100% {
		transform: translateY(0);
	}
}

.go-shopping-btn {
	width: 240rpx;
	height: 72rpx;
	line-height: 72rpx;
	background: linear-gradient(135deg, #2196F3, #1976D2);
	color: #fff;
	font-size: 28rpx;
	border-radius: 36rpx;
	box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
	transition: all 0.3s ease;
	
	&:active {
		transform: scale(0.95);
		box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.2);
	}
}

.order-item {
	margin: 20rpx;
	background-color: #fff;
	border-radius: 16rpx;
	box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);
	overflow: hidden;
	transition: all 0.3s ease;
	border: 1rpx solid rgba(33, 150, 243, 0.1);
	position: relative;
	
	&::after {
		content: '';
		position: absolute;
		top: 0;
		left: 0;
		width: 100%;
		height: 6rpx;
		background: linear-gradient(90deg, #2196F3, #1976D2);
		opacity: 0.7;
	}
	
	&:active {
		transform: scale(0.98);
		box-shadow: 0 2rpx 8rpx rgba(33, 150, 243, 0.1);
	}
}

.order-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	padding: 20rpx 30rpx;
	border-bottom: 1rpx solid rgba(33, 150, 243, 0.1);
}

.order-no {
	font-size: 24rpx;
	color: #666;
}

.order-status {
	font-size: 24rpx;
	font-weight: 500;
}

.status-0, .status-pending {
	color: #FF9800;
}

.status-1, .status-paid {
	color: #2196F3;
}

.status-2, .status-shipped {
	color: #4CAF50;
}

.status-3, .status-completed {
	color: #9E9E9E;
}

.status-4, .status-cancelled {
	color: #F44336;
}

.order-goods {
	padding: 20rpx 30rpx;
}

.goods-item {
	display: flex;
	margin-bottom: 20rpx;
	
	&:last-child {
		margin-bottom: 0;
	}
	
	image {
		width: 140rpx;
		height: 140rpx;
		border-radius: 12rpx;
		margin-right: 20rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
		object-fit: cover;
	}
}

.goods-info {
	flex: 1;
	display: flex;
	flex-direction: column;
	justify-content: space-between;
}

.goods-name {
	font-size: 28rpx;
	color: #333;
	margin-bottom: 10rpx;
	line-height: 1.4;
	display: -webkit-box;
	-webkit-box-orient: vertical;
	-webkit-line-clamp: 2;
	overflow: hidden;
	font-weight: 500;
}

.goods-price-count {
	display: flex;
	justify-content: space-between;
	align-items: center;
}

.goods-price {
	font-size: 28rpx;
	font-weight: bold;
	background: linear-gradient(90deg, #FF9800, #FF5722);
	-webkit-background-clip: text;
	-webkit-text-fill-color: transparent;
}

.goods-count {
	font-size: 24rpx;
	color: #999;
}

.order-footer {
	padding: 20rpx 30rpx;
	border-top: 1rpx solid rgba(33, 150, 243, 0.1);
	background-color: rgba(33, 150, 243, 0.02);
}

.order-total {
	display: flex;
	justify-content: flex-end;
	align-items: center;
	margin-bottom: 20rpx;
	font-size: 24rpx;
	color: #666;
}

.total-price {
	font-size: 30rpx;
	font-weight: bold;
	margin-left: 10rpx;
	background: linear-gradient(90deg, #FF9800, #FF5722);
	-webkit-background-clip: text;
	-webkit-text-fill-color: transparent;
}

.order-actions {
	display: flex;
	justify-content: flex-end;
	align-items: center;
}

.btn {
	height: 60rpx;
	line-height: 60rpx;
	padding: 0 30rpx;
	font-size: 24rpx;
	border-radius: 30rpx;
	margin-left: 20rpx;
	transition: all 0.3s ease;
	
	&:active {
		transform: scale(0.95);
	}
}

.btn-default {
	color: #666;
	background: #f5f5f5;
	border: 1rpx solid #ddd;
	
	&:active {
		background: #eee;
	}
}

.btn-primary {
	color: #fff;
	background: linear-gradient(135deg, #2196F3, #1976D2);
	border: none;
	box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
	
	&:active {
		box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.2);
	}
}

.load-more {
	text-align: center;
	padding: 30rpx 0;
	font-size: 24rpx;
	color: #999;
}

.order-list-padding {
	padding-top: 20rpx;
}
</style> 