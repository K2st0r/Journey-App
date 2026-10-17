<template>
	<view class="activities-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>
			
			<view class="title-box">
				<text class="title">我的活动</text>
				<text class="subtitle">全部活动报名记录</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载活动信息...</text>
		</view>
		
		<!-- 空状态 -->
		<view class="empty-container" v-else-if="registrations.length === 0">
			<uni-icons type="info" size="60" color="#ccc"></uni-icons>
			<text class="empty-text">暂无活动报名记录</text>
			<button class="action-btn" @tap="goToActivities">去参与活动</button>
		</view>
		
		<!-- 活动报名列表 -->
		<view class="activities-list" v-else>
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
			
			<!-- 活动卡片列表 -->
			<view class="activity-cards">
				<view class="activity-card" v-for="(item, index) in filteredRegistrations" :key="index" @tap="viewDetail(item)">
					<view class="activity-header" 
						  :class="{'status-cancelled': item.status === 0}">
						<view class="activity-name">{{ item.activityName }}</view>
						<view class="activity-status">{{ item.statusText }}</view>
					</view>
					
					<view class="activity-body">
						<view class="activity-info">
							<view class="info-item">
								<text class="label">报名编号</text>
								<text class="value">{{ item.bookingCode }}</text>
							</view>
							<view class="info-item">
								<text class="label">参与日期</text>
								<text class="value">{{ item.visitDate }}</text>
							</view>
							<view class="info-item">
								<text class="label">参与人数</text>
								<text class="value">{{ item.count }}人</text>
							</view>
							<view class="info-item">
								<text class="label">报名时间</text>
								<text class="value">{{ formatDate(item.createTime) }}</text>
							</view>
						</view>
						
						<view class="activity-actions">
							<view class="price">
								<text class="currency">¥</text>
								<text class="amount">{{ formatPrice(item.totalFee) }}</text>
							</view>
							
							<view class="action-btns">
								<button class="btn main-btn" @tap.stop="viewDetail(item)">查看详情</button>
								<button class="btn second-btn" v-if="item.status === 1" @tap.stop="cancelRegistration(item)">取消报名</button>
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
		
		<!-- 确认取消弹窗 -->
		<view class="modal-mask" v-if="showCancelModal" @tap="hideCancelModal"></view>
		<view class="modal-content" v-if="showCancelModal">
			<view class="modal-header">
				<text class="modal-title">取消报名确认</text>
			</view>
			<view class="modal-body">
				<text class="modal-text">确定要取消此活动报名吗？</text>
				<view class="hint-text">
					<text>提示：活动开始前24小时内不可取消报名</text>
				</view>
			</view>
			<view class="modal-footer">
				<button class="modal-btn cancel" @tap="hideCancelModal">再想想</button>
				<button class="modal-btn confirm" @tap="confirmCancel">确定取消</button>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	
	export default {
		data() {
			return {
				isLoading: true,
				registrations: [],
				currentTab: 'all',
				tabs: [
					{ label: '全部', value: 'all' },
					{ label: '已报名', value: 1 },
					{ label: '已取消', value: 0 }
				],
				showCancelModal: false,
				currentItem: null
			};
		},
		computed: {
			filteredRegistrations() {
				if (this.currentTab === 'all') {
					return this.registrations;
				} else {
					return this.registrations.filter(item => item.status === this.currentTab);
				}
			}
		},
		onLoad() {
			this.loadRegistrations();
		},
		onPullDownRefresh() {
			this.loadRegistrations();
		},
		onShow() {
			// 页面每次显示时刷新数据，以便从详情页返回时更新状态
			this.loadRegistrations();
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 切换标签
			switchTab(tab) {
				this.currentTab = tab;
			},
			
			// 加载活动报名列表
			async loadRegistrations() {
				this.isLoading = true;
				
				try {
					// 调用API获取活动报名列表
					const res = await api.activities.getRegistrationsList();
					if (res.code === 200 && res.data) {
						console.log('获取活动报名列表成功:', res.data);
						this.registrations = res.data.list || [];
					} else {
						throw new Error(res.message || '获取活动报名列表失败');
					}
				} catch (error) {
					console.error('加载活动报名列表失败:', error);
					uni.showToast({
						title: '加载失败，请重试',
						icon: 'none'
					});
					// 如果遇到错误，清空列表
					this.registrations = [];
				} finally {
					this.isLoading = false;
					uni.stopPullDownRefresh();
				}
			},
			
			// 格式化价格
			formatPrice(price) {
				return parseFloat(price || 0).toFixed(2);
			},
			
			// 格式化日期
			formatDate(dateStr) {
				if (!dateStr) return '';
				const date = new Date(dateStr);
				return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
			},
			
			// 查看报名详情
			viewDetail(item) {
				uni.navigateTo({
					url: `/pages/user/order-detail?id=${item.bookingCode}`
				});
			},
			
			// 前往活动列表页面
			goToActivities() {
				uni.switchTab({
					url: '/pages/culture/index'
				});
			},
			
			// 取消报名
			cancelRegistration(item) {
				this.currentItem = item;
				this.showCancelModal = true;
			},
			
			// 隐藏取消确认弹窗
			hideCancelModal() {
				this.showCancelModal = false;
				this.currentItem = null;
			},
			
			// 确认取消报名
			async confirmCancel() {
				if (!this.currentItem) {
					this.hideCancelModal();
					return;
				}
				
				uni.showLoading({
					title: '处理中...'
				});
				
				try {
					console.log('准备取消报名，参数:', this.currentItem.bookingCode);
					const res = await api.activities.cancelRegistration({
						bookingCode: this.currentItem.bookingCode
					});
					console.log('取消报名结果:', res);
					
					if (res.code === 200) {
						uni.showToast({
							title: '取消报名成功',
							icon: 'success'
						});
						
						// 重新加载列表，更新状态
						setTimeout(() => {
							this.loadRegistrations();
						}, 1500);
					} else {
						throw new Error(res.message || '取消报名失败');
					}
				} catch (error) {
					console.error('取消报名失败:', error);
					uni.showToast({
						title: error.message || '取消报名失败',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
					this.hideCancelModal();
				}
			}
		}
	}
</script>

<style lang="scss">
	.activities-container {
		min-height: 100vh;
		background-color: #F5F5F5;
		padding-bottom: 30px;
		
		/* 顶部标题栏 */
		.header {
			position: relative;
			padding: 20px;
			padding-top: var(--status-bar-height, 25px);
			background: linear-gradient(135deg, #1E88E5, #3498DB);
			height: 160px;
			color: #fff;
			box-shadow: 0 4px 10px rgba(30, 136, 229, 0.2);
			display: flex;
			flex-direction: column;
			justify-content: flex-end;
			width: 100%;
			box-sizing: border-box;
			overflow: hidden;
			z-index: 1;
			
			&::after {
				content: '';
				position: absolute;
				left: 0;
				right: 0;
				bottom: -20px;
				height: 40px;
				background: linear-gradient(135deg, #1E88E5, #3498DB);
				border-radius: 50% 50% 0 0 / 100% 100% 0 0;
				z-index: -1;
			}
			
			.back-btn {
				position: absolute;
				left: 15px;
				top: calc(var(--status-bar-height, 25px) + 10px);
				width: 40px;
				height: 40px;
				border-radius: 50%;
				background: rgba(255, 255, 255, 0.2);
				display: flex;
				align-items: center;
				justify-content: center;
				z-index: 2;
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.92);
					background: rgba(255, 255, 255, 0.3);
				}
			}
			
			.title-box {
				margin-top: 0;
				margin-bottom: 15px;
				padding: 0 50px;
				text-align: center;
				
				.title {
					font-size: 22px;
					font-weight: bold;
					margin-bottom: 12px;
					text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
					letter-spacing: 1px;
				}
				
				.subtitle {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					background-color: rgba(255, 255, 255, 0.15);
					padding: 4px 12px;
					border-radius: 15px;
					box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
					font-size: 14px;
					max-width: 85%;
					margin: 0 auto;
					z-index: 5;
					position: relative;
				}
			}
		}
		
		/* 加载状态 */
		.loading-container, .empty-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			height: 300px;
			
			.loading-spinner {
				width: 40px;
				height: 40px;
				border: 3px solid #f3f3f3;
				border-top: 3px solid #1E88E5;
				border-radius: 50%;
				animation: spin 1s linear infinite;
				margin-bottom: 15px;
			}
			
			.loading-text, .empty-text {
				font-size: 15px;
				color: #666;
				margin-bottom: 20px;
			}
			
			.action-btn {
				background-color: #1E88E5;
				color: #fff;
				width: 160px;
				height: 40px;
				line-height: 40px;
				border-radius: 20px;
				font-size: 14px;
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.96);
					background-color: #1976D2;
				}
			}
		}
		
		/* 活动列表 */
		.activities-list {
			padding: 0 15px;
			margin-top: -20px;
			position: relative;
			z-index: 2;
			
			/* 筛选标签 */
			.filter-tabs {
				display: flex;
				background-color: #fff;
				border-radius: 12px;
				overflow: hidden;
				margin-bottom: 15px;
				box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
				
				.tab-item {
					flex: 1;
					height: 45px;
					line-height: 45px;
					text-align: center;
					font-size: 15px;
					color: #666;
					position: relative;
					transition: all 0.3s ease;
					
					&.active {
						color: #1E88E5;
						font-weight: 500;
						background-color: rgba(30, 136, 229, 0.05);
						
						&::after {
							content: '';
							position: absolute;
							left: 50%;
							bottom: 0;
							width: 20px;
							height: 3px;
							background-color: #1E88E5;
							border-radius: 2px;
							transform: translateX(-50%);
						}
					}
				}
			}
			
			/* 活动卡片 */
			.activity-card {
				background-color: #fff;
				border-radius: 12px;
				overflow: hidden;
				margin-bottom: 15px;
				box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
				transform: translateY(0);
				transition: transform 0.3s ease, box-shadow 0.3s ease;
				
				&:active {
					transform: translateY(2px);
					box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
				}
				
				.activity-header {
					padding: 12px 15px;
					background-color: #1E88E5;
					color: #fff;
					display: flex;
					justify-content: space-between;
					align-items: center;
					
					&.status-cancelled {
						background-color: #999;
					}
					
					.activity-name {
						font-size: 16px;
						font-weight: 500;
					}
					
					.activity-status {
						font-size: 14px;
						background-color: rgba(255, 255, 255, 0.2);
						padding: 2px 8px;
						border-radius: 10px;
					}
				}
				
				.activity-body {
					padding: 15px;
					
					.activity-info {
						.info-item {
							display: flex;
							margin-bottom: 10px;
							
							.label {
								width: 70px;
								font-size: 14px;
								color: #666;
							}
							
							.value {
								flex: 1;
								font-size: 14px;
								color: #333;
							}
						}
					}
					
					.activity-actions {
						display: flex;
						justify-content: space-between;
						align-items: center;
						margin-top: 15px;
						border-top: 1px dashed #f0f0f0;
						padding-top: 15px;
						
						.price {
							.currency {
								font-size: 14px;
								color: #FFA000;
							}
							
							.amount {
								font-size: 18px;
								font-weight: bold;
								color: #FFA000;
							}
						}
						
						.action-btns {
							display: flex;
							
							.btn {
								padding: 0 15px;
								height: 32px;
								line-height: 32px;
								border-radius: 16px;
								font-size: 14px;
								margin-left: 10px;
								transition: all 0.3s ease;
								
								&:active {
									transform: scale(0.96);
								}
								
								&.main-btn {
									background-color: #1E88E5;
									color: #fff;
									
									&:active {
										background-color: #1976D2;
									}
								}
								
								&.second-btn {
									background-color: #fff;
									color: #1E88E5;
									border: 1px solid #1E88E5;
									
									&:active {
										background-color: rgba(30, 136, 229, 0.05);
									}
								}
							}
						}
					}
				}
			}
		}
		
		/* 底部装饰 */
		.bottom-decoration {
			height: 40px;
			overflow: hidden;
			
			.deco-pattern {
				height: 10px;
				background: repeating-linear-gradient(
					45deg,
					#1E88E5,
					#1E88E5 10px,
					#3498DB 10px,
					#3498DB 20px
				);
				opacity: 0.1;
				margin-top: 15px;
			}
		}
		
		/* 弹窗样式 */
		.modal-mask {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			z-index: 999;
			backdrop-filter: blur(3px);
			-webkit-backdrop-filter: blur(3px);
			animation: fade-in 0.3s ease;
			
			@keyframes fade-in {
				from {
					opacity: 0;
				}
				to {
					opacity: 1;
				}
			}
		}
		
		.modal-content {
			position: fixed;
			width: 80%;
			background-color: #fff;
			border-radius: 16px;
			top: 50%;
			left: 50%;
			transform: translate(-50%, -50%) scale(1);
			z-index: 1000;
			overflow: hidden;
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
			animation: pop-in 0.3s ease;
			
			@keyframes pop-in {
				from {
					transform: translate(-50%, -50%) scale(0.9);
					opacity: 0;
				}
				to {
					transform: translate(-50%, -50%) scale(1);
					opacity: 1;
				}
			}
			
			.modal-header {
				padding: 18px;
				text-align: center;
				border-bottom: 1px solid #f0f0f0;
				
				.modal-title {
					font-size: 18px;
					font-weight: bold;
					color: #333;
				}
			}
			
			.modal-body {
				padding: 24px;
				text-align: center;
				
				.modal-text {
					font-size: 16px;
					color: #333;
					margin-bottom: 12px;
				}
				
				.hint-text {
					font-size: 12px;
					color: #999;
					margin-top: 12px;
					padding: 8px 12px;
					background-color: rgba(255, 160, 0, 0.1);
					border-radius: 6px;
					border-left: 2px solid #FFA000;
				}
			}
			
			.modal-footer {
				display: flex;
				border-top: 1px solid #f0f0f0;
				
				.modal-btn {
					flex: 1;
					height: 50px;
					border-radius: 0;
					font-size: 16px;
					transition: all 0.3s ease;
					
					&.cancel {
						color: #666;
						background-color: #f8f8f8;
						
						&:active {
							background-color: #f0f0f0;
						}
					}
					
					&.confirm {
						color: #fff;
						background-color: #1E88E5;
						
						&:active {
							background-color: #1976D2;
						}
					}
				}
			}
		}
	}
	
	@keyframes spin {
		0% { transform: rotate(0deg); }
		100% { transform: rotate(360deg); }
	}
</style> 