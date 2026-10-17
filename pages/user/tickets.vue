<template>
	<view class="tickets-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>
			
			<view class="title-box">
				<text class="title">我的门票</text>
				<text class="subtitle">全部预约记录</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载门票信息...</text>
		</view>
		
		<!-- 空状态 -->
		<view class="empty-container" v-else-if="tickets.length === 0">
			<uni-icons type="info" size="60" color="#1E88E5"></uni-icons>
			<text class="empty-text">暂无门票记录</text>
			<button class="action-btn" @tap="goToBooking">去预订门票</button>
		</view>
		
		<!-- 门票列表 -->
		<view class="tickets-list" v-else>
			<!-- 筛选标签 -->
			<view class="filter-tabs">
				<view class="tab-item" 
					  v-for="(tab, index) in tabs" 
					  :key="index"
					  :class="{'active': currentTab === tab.value}"
					  @tap="switchTab(tab.value)">
					{{ tab.label }}
				</view>
			</view>
			
			<!-- 门票卡片列表 -->
			<view class="ticket-cards">
				<view class="ticket-card" v-for="(ticket, index) in filteredTickets" :key="index" @tap="viewTicketDetail(ticket)">
					<view class="ticket-header" 
						  :class="{
							 'status-used': ticket.status === 7, 
							 'status-expired': ticket.status === 4,
							 'status-cancelled': ticket.status === 3,
							 'status-refunding': ticket.status === 5,
							 'status-refunded': ticket.status === 6
							}"
					>
						<view class="ticket-name">{{ ticket.ticketName }}</view>
						<view class="ticket-status">{{ getStatusText(ticket.status) }}</view>
					</view>
					
					<view class="ticket-body">
						<view class="ticket-info">
							<view class="info-item">
								<text class="label">订单号</text>
								<text class="value">{{ ticket.orderNo }}</text>
							</view>
							<view class="info-item">
								<text class="label">参观日期</text>
								<text class="value">{{ ticket.visitDate }}</text>
							</view>
							<view class="info-item">
								<text class="label">购买数量</text>
								<text class="value">{{ ticket.quantity }}张</text>
							</view>
							<view class="info-item">
								<text class="label">下单时间</text>
								<text class="value">{{ formatDate(ticket.createTime) }}</text>
							</view>
						</view>
						
						<view class="ticket-actions">
							<view class="price">
								<text class="currency">¥</text>
								<text class="amount">{{ formatPrice(ticket.totalPrice) }}</text>
							</view>
							
							<view class="action-btns">
								<button class="btn main-btn" v-if="ticket.status === 0" @tap.stop="goToPay(ticket)">去支付</button>
								<button class="btn main-btn" v-else-if="ticket.status === 2" @tap.stop="viewQrCode(ticket)">查看二维码</button>
								<button class="btn second-btn" v-if="ticket.status === 0" @tap.stop="cancelOrder(ticket)">取消订单</button>
								<button class="btn second-btn" v-else-if="ticket.status === 2" @tap.stop="requestRefund(ticket)">申请退款</button>
							</view>
						</view>
					</view>
				</view>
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
				isLoading: true,
				tickets: [],
				currentTab: 'all',
				tabs: [
					{ label: '全部', value: 'all' },
					{ label: '待支付', value: 0 },
					{ label: '待使用', value: 2 },
					{ label: '已使用', value: 7 },
					{ label: '已取消', value: 3 },
					{ label: '退款中', value: 5 },
					{ label: '已退款', value: 6 }
				],
				fromSuccess: false, // 是否从支付成功页面进入
				fromBooking: false  // 是否从门票预订页面进入
			};
		},
		computed: {
			filteredTickets() {
				if (this.currentTab === 'all') {
					return this.tickets;
				} else {
					return this.tickets.filter(ticket => ticket.status === this.currentTab);
				}
			}
		},
		onLoad(options) {
			// 检查页面来源
			if (options && options.fromSuccess === 'true') {
				this.fromSuccess = true;
				console.log('从支付成功页面进入我的门票页面（通过 booking 页面）');
			}
			if (options && options.fromBooking === 'true') {
				this.fromBooking = true;
				console.log('从门票预订页面进入我的门票页面');
			}
			this.loadTickets();
		},
		onPullDownRefresh() {
			this.loadTickets();
		},
		// 处理系统返回按钮
		onBackPress() {
			// 简化返回逻辑，统一使用默认返回行为回到 booking 页面
			console.log('我的门票页面返回，回到门票预订页面');
			return false; // 使用默认返回行为
		},
		methods: {
			// 加载门票列表
			async loadTickets() {
				this.isLoading = true;
				
				try {
					// 调用API获取门票列表
					const res = await api.tickets.getTicketOrders();
					if (res.code === 200 && res.data) {
						console.log('获取门票订单列表成功:', res.data);
						this.tickets = res.data.list || [];
					} else {
						throw new Error(res.message || '获取门票列表失败');
					}
				} catch (error) {
					console.error('加载门票列表失败:', error);
					uni.showToast({
						title: '加载失败，请重试',
						icon: 'none'
					});
					// 如果遇到错误，清空票列表
					this.tickets = [];
				} finally {
					this.isLoading = false;
					uni.stopPullDownRefresh();
				}
			},
			
			// 切换标签
			switchTab(tab) {
				this.currentTab = tab;
			},
			
			// 获取状态文本
			getStatusText(status) {
				const statusMap = {
					0: '待支付',
					1: '支付中',
					2: '待使用',
					3: '已取消',
					4: '已过期',
					5: '退款中',
					6: '已退款',
					7: '已使用'
				};
				return statusMap[status] || '未知状态';
			},
			
			// 格式化价格
			formatPrice(price) {
				return parseFloat(price).toFixed(2);
			},
			
			// 格式化日期
			formatDate(dateStr) {
				const date = new Date(dateStr);
				return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
			},
			
			// 查看门票详情
			viewTicketDetail(ticket) {
				uni.navigateTo({
					url: `/pages/index/booking/success?orderNo=${ticket.orderNo}&status=${ticket.status}&fromTickets=true`
				});
			},
			
			// 去支付
			goToPay(ticket) {
				uni.navigateTo({
					url: `/pages/index/booking/payment?orderNo=${ticket.orderNo}&totalPrice=${ticket.totalPrice}&fromTickets=true`
				});
			},
			
			// 查看二维码
			viewQrCode(ticket) {
				uni.navigateTo({
					url: `/pages/index/booking/success?orderNo=${ticket.orderNo}&status=${ticket.status}&fromTickets=true`
				});
			},
			
			// 取消订单
			cancelOrder(ticket) {
				uni.showModal({
					title: '取消订单',
					content: '确定要取消此订单吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								const result = await api.tickets.cancelTicketOrder(ticket.orderNo);
								if (result.code === 200) {
									uni.showToast({
										title: '订单已取消',
										icon: 'success'
									});
									
									// 更新订单状态
									const index = this.tickets.findIndex(t => t.orderNo === ticket.orderNo);
									if (index !== -1) {
										this.tickets[index].status = 3; // 已取消状态
									}
								} else {
									throw new Error(result.message || '取消订单失败');
								}
							} catch (error) {
								console.error('取消订单失败:', error);
								uni.showToast({
									title: error.message || '取消订单失败，请重试',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 申请退款
			requestRefund(ticket) {
				uni.showModal({
					title: '申请退款',
					content: '确定要申请退款吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								// 调用退款API
								const result = await api.tickets.requestRefund(ticket.orderNo);
								if (result.code === 200) {
									uni.showToast({
										title: '退款申请已提交',
										icon: 'success'
									});
									
									// 刷新列表
									this.loadTickets();
								} else {
									throw new Error(result.message || '申请退款失败');
								}
							} catch (error) {
								console.error('申请退款失败:', error);
								uni.showToast({
									title: error.message || '申请退款失败，请重试',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 跳转到门票预订页面
			goToBooking() {
				uni.navigateTo({
					url: '/pages/index/booking/booking'
				});
			},
			
			// 返回上一页
			goBack() {
				// 简化返回逻辑，正常返回到门票预订页面
				console.log('点击返回按钮，返回到门票预订页面');
				uni.navigateBack({
					delta: 1,
					success: () => {
						console.log('成功返回到门票预订页面');
					},
					fail: () => {
						// 如果返回失败，直接跳转到预订页面
						console.log('返回失败，直接跳转到门票预订页面');
						uni.redirectTo({
							url: '/pages/index/booking/booking',
							fail: () => {
								// 如果跳转失败，则返回首页
								uni.switchTab({
									url: '/pages/index/index'
								});
							}
						});
					}
				});
			}
		}
	}
</script>

<style lang="scss">
	.tickets-container {
		min-height: 100vh;
		background-color: #F9FCFF;
		padding-bottom: 120rpx;
		position: relative;
	}
	
	.header {
		background: linear-gradient(135deg, #1E88E5 0%, #3498DB 50%, #5DADE2 100%);
		padding: 80rpx 40rpx 100rpx;
		position: relative;
		border-bottom-left-radius: 40rpx;
		border-bottom-right-radius: 40rpx;
		box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.15);
		
		.back-btn {
			position: absolute;
			left: 30rpx;
			top: 80rpx;
			width: 64rpx;
			height: 64rpx;
			background: rgba(255, 255, 255, 0.2);
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: all 0.3s ease;
			z-index: 10;
			backdrop-filter: blur(5px);
			-webkit-backdrop-filter: blur(5px);
			
			&:active {
				transform: scale(0.9);
				background: rgba(255, 255, 255, 0.3);
			}
		}
		
		.title-box {
			padding-left: 50rpx;
			margin-top: 60rpx;
			position: relative;
			z-index: 1;
			
			.title {
				font-size: 48rpx;
				color: #ffffff;
				font-weight: 600;
				margin-bottom: 16rpx;
				display: block;
				text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.2);
				position: relative;
				
				&::after {
					content: '';
					position: absolute;
					bottom: -8rpx;
					left: 0;
					width: 60rpx;
					height: 4rpx;
					background: rgba(255, 255, 255, 0.8);
					border-radius: 2rpx;
				}
			}
			
			.subtitle {
				font-size: 28rpx;
				color: rgba(255, 255, 255, 0.9);
				font-weight: 400;
				margin-top: 4rpx;
			}
		}
		
		&::before {
			content: '';
			position: absolute;
			top: 0;
			right: 40rpx;
			width: 200rpx;
			height: 200rpx;
			background-image: radial-gradient(circle, rgba(255,255,255,0.1) 2px, transparent 3px);
			background-size: 20rpx 20rpx;
			opacity: 0.5;
			border-radius: 50%;
		}
	}
	
	.loading-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		margin-top: 120rpx;
		
		.loading-spinner {
			width: 60rpx;
			height: 60rpx;
			border: 4rpx solid rgba(30, 136, 229, 0.1);
			border-top-color: #1E88E5;
			border-radius: 50%;
			animation: spin 1s linear infinite;
		}
		
		.loading-text {
			margin-top: 30rpx;
			font-size: 28rpx;
			color: #666;
		}
	}
	
	.empty-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		margin-top: 120rpx;
		
		.empty-text {
			margin: 30rpx 0;
			font-size: 30rpx;
			color: #666;
		}
		
		.action-btn {
			background: linear-gradient(135deg, #1E88E5, #3498DB);
			color: #fff;
			font-size: 28rpx;
			padding: 20rpx 60rpx;
			border-radius: 40rpx;
			box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
			border: none;
			
			&:active {
				transform: scale(0.98);
			}
		}
	}
	
	.filter-tabs {
		display: flex;
		padding: 20rpx;
		background: #fff;
		border-radius: 20rpx;
		margin: 20rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		overflow-x: auto;
		white-space: nowrap;
		scrollbar-width: none; /* Firefox */
		-ms-overflow-style: none; /* IE and Edge */
		
		/* 隐藏滚动条但保留滚动功能 */
		&::-webkit-scrollbar {
			display: none;
		}
		
		.tab-item {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			padding: 0 32rpx;
			height: 64rpx;
			font-size: 26rpx;
			color: #666;
			border-radius: 32rpx;
			transition: all 0.3s ease;
			flex-shrink: 0;
			margin-right: 20rpx;
			background: rgba(0, 0, 0, 0.02);
			
			&:last-child {
				margin-right: 0;
			}
			
			&.active {
				background: #1E88E5;
				color: #fff;
				box-shadow: 0 4rpx 8rpx rgba(30, 136, 229, 0.2);
			}
			
			&:active {
				transform: scale(0.95);
			}
		}
	}
	
	.ticket-cards {
		padding: 0 30rpx;
		
		.ticket-card {
			background: #fff;
			border-radius: 20rpx;
			margin-bottom: 30rpx;
			overflow: hidden;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			border: 1px solid rgba(30, 136, 229, 0.1);
			
			.ticket-header {
				padding: 30rpx;
				display: flex;
				justify-content: space-between;
				align-items: center;
				background: rgba(30, 136, 229, 0.05);
				border-bottom: 1px dashed rgba(0, 0, 0, 0.1);
				
				&.status-used {
					background: rgba(46, 204, 113, 0.05);
				}
				
				&.status-expired {
					background: rgba(189, 195, 199, 0.05);
				}
				
				&.status-cancelled {
					background: rgba(231, 76, 60, 0.05);
				}
				
				&.status-refunding {
					background: rgba(243, 156, 18, 0.05);
				}
				
				&.status-refunded {
					background: rgba(155, 89, 182, 0.05);
				}
				
				.ticket-name {
					font-size: 32rpx;
					font-weight: 600;
					color: #333;
				}
				
				.ticket-status {
					font-size: 24rpx;
					padding: 6rpx 16rpx;
					border-radius: 20rpx;
					background: rgba(255, 255, 255, 0.8);
				}
			}
			
			.ticket-body {
				padding: 30rpx;
				
				.ticket-info {
					.info-item {
						display: flex;
						justify-content: space-between;
						margin-bottom: 16rpx;
						
						.label {
							color: #666;
							font-size: 26rpx;
						}
						
						.value {
							color: #333;
							font-size: 26rpx;
							font-weight: 500;
						}
					}
				}
				
				.ticket-actions {
					margin-top: 30rpx;
					padding-top: 20rpx;
					border-top: 1px solid rgba(0, 0, 0, 0.05);
					display: flex;
					justify-content: space-between;
					align-items: center;
					
					.price {
						.currency {
							font-size: 24rpx;
							color: #FFA000;
						}
						
						.amount {
							font-size: 36rpx;
							color: #FFA000;
							font-weight: 600;
						}
					}
					
					.action-btns {
						display: flex;
						gap: 20rpx;
						
						.btn {
							font-size: 24rpx;
							padding: 12rpx 24rpx;
							border-radius: 30rpx;
							
							&.main-btn {
								background: linear-gradient(135deg, #1E88E5, #3498DB);
								color: #fff;
								border: none;
							}
							
							&.second-btn {
								background: #fff;
								color: #1E88E5;
								border: 1px solid #1E88E5;
							}
							
							&:active {
								transform: scale(0.95);
							}
						}
					}
				}
			}
		}
	}
	
	.bottom-decoration {
		position: fixed;
		bottom: 0;
		left: 0;
		width: 100%;
		height: 160rpx;
		overflow: hidden;
		pointer-events: none;
		z-index: 5;
		
		.deco-pattern {
			position: absolute;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 60rpx;
			background-image: 
				radial-gradient(circle at center, #1E88E5 2px, transparent 2px),
				radial-gradient(circle at center, #1E88E5 2px, transparent 2px);
			background-size: 24rpx 24rpx;
			background-position: 0 0, 12rpx 12rpx;
			opacity: 0.1;
			animation: patternMove 20s linear infinite;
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
		0% { transform: rotate(0deg); }
		100% { transform: rotate(360deg); }
	}
	
	@keyframes patternMove {
		0% { background-position: 0 0, 12rpx 12rpx; }
		100% { background-position: 24rpx 0, 36rpx 12rpx; }
	}
</style> 