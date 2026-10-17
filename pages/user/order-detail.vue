<template>
	<view class="order-detail-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>
			
			<view class="title-box">
				<text class="title">活动报名详情</text>
				<view class="booking-code">
					<text class="code-label">报名编号：</text>
					<text class="code-value">{{bookingCode}}</text>
				</view>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载报名信息...</text>
		</view>
		
		<!-- 数据加载错误 -->
		<view class="error-container" v-else-if="loadError">
			<uni-icons type="info" size="60" color="#ccc"></uni-icons>
			<text class="error-text">{{errorMessage}}</text>
			<button class="action-btn" @tap="reloadData">重新加载</button>
		</view>
		
		<!-- 报名详情内容 -->
		<view class="order-content" v-else>
			<!-- 状态卡片 -->
			<view class="status-card" :class="{'status-cancelled': orderDetail.status === 0}">
				<view class="status-icon">
					<uni-icons :type="orderDetail.status === 1 ? 'checkmarkempty' : 'closeempty'" size="28" :color="orderDetail.status === 1 ? '#1E88E5' : '#999'"></uni-icons>
				</view>
				<view class="status-info">
					<text class="status-text">{{orderDetail.statusText}}</text>
					<text class="status-desc" v-if="orderDetail.status === 1">请按时参加活动</text>
					<text class="status-desc" v-else>活动报名已取消</text>
				</view>
			</view>
			
			<!-- 活动信息 -->
			<view class="info-card">
				<view class="card-header">
					<text class="card-title">活动信息</text>
				</view>
				<view class="info-content">
					<view class="info-item">
						<text class="info-label">活动名称</text>
						<text class="info-value">{{orderDetail.activityName}}</text>
					</view>
					<view class="info-item">
						<text class="info-label">参与日期</text>
						<text class="info-value">{{orderDetail.visitDate}}</text>
					</view>
					<view class="info-item">
						<text class="info-label">参与人数</text>
						<text class="info-value">{{orderDetail.count}}人</text>
					</view>
					<view class="info-item">
						<text class="info-label">活动价格</text>
						<text class="info-value price">¥{{formatPrice(orderDetail.activityPrice)}}/人</text>
					</view>
				</view>
			</view>
			
			<!-- 报名人信息 -->
			<view class="info-card">
				<view class="card-header">
					<text class="card-title">报名人信息</text>
				</view>
				<view class="info-content">
					<view class="info-item">
						<text class="info-label">姓名</text>
						<text class="info-value">{{orderDetail.name}}</text>
					</view>
					<view class="info-item">
						<text class="info-label">手机号</text>
						<text class="info-value">{{orderDetail.phone}}</text>
					</view>
					<view class="info-item">
						<text class="info-label">身份证号</text>
						<text class="info-value">{{maskIdCard(orderDetail.idCard)}}</text>
					</view>
					<view class="info-item" v-if="orderDetail.email">
						<text class="info-label">邮箱</text>
						<text class="info-value">{{orderDetail.email}}</text>
					</view>
					<view class="info-item" v-if="orderDetail.remark">
						<text class="info-label">备注信息</text>
						<text class="info-value remark">{{orderDetail.remark === '0' || orderDetail.remark === 0 ? '无' : orderDetail.remark}}</text>
					</view>
				</view>
			</view>
			
			<!-- 订单信息 -->
			<view class="info-card">
				<view class="card-header">
					<text class="card-title">订单信息</text>
				</view>
				<view class="info-content">
					<view class="info-item">
						<text class="info-label">报名编号</text>
						<text class="info-value">{{orderDetail.bookingCode}}</text>
					</view>
					<view class="info-item">
						<text class="info-label">报名时间</text>
						<text class="info-value">{{formatDateTime(orderDetail.createTime)}}</text>
					</view>
					<view class="info-item" v-if="orderDetail.status === 0">
						<text class="info-label">取消时间</text>
						<text class="info-value">{{formatDateTime(orderDetail.updateTime)}}</text>
					</view>
					<view class="info-item total-fee">
						<text class="info-label">总费用</text>
						<text class="info-value price">¥{{formatPrice(orderDetail.totalFee)}}</text>
					</view>
				</view>
			</view>
			
			<!-- 操作按钮 -->
			<view class="action-buttons" v-if="orderDetail.status === 1">
				<button class="cancel-btn" @tap="showCancelConfirm">取消报名</button>
			</view>
		</view>
		
		<!-- 取消确认弹窗 -->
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
				loadError: false,
				errorMessage: '',
				bookingCode: '',
				orderDetail: {},
				showCancelModal: false
			};
		},
		onLoad(options) {
			if (options.id) {
				this.bookingCode = options.id;
				this.loadOrderDetail();
			} else {
				this.loadError = true;
				this.errorMessage = '报名信息不存在';
				this.isLoading = false;
			}
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 加载报名详情
			async loadOrderDetail() {
				this.isLoading = true;
				this.loadError = false;
				
				try {
					const res = await api.activities.getRegistrationDetail(this.bookingCode);
					console.log('获取报名详情:', res);
					
					if (res.code === 200 && res.data) {
						this.orderDetail = res.data;
					} else {
						throw new Error(res.message || '获取报名详情失败');
					}
				} catch (error) {
					console.error('加载报名详情失败:', error);
					this.loadError = true;
					this.errorMessage = '加载报名详情失败，请重试';
				} finally {
					this.isLoading = false;
				}
			},
			
			// 重新加载数据
			reloadData() {
				this.loadOrderDetail();
			},
			
			// 格式化价格
			formatPrice(price) {
				return parseFloat(price || 0).toFixed(2);
			},
			
			// 格式化日期时间
			formatDateTime(dateStr) {
				if (!dateStr) return '';
				
				const date = new Date(dateStr);
				return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
			},
			
			// 掩码身份证号
			maskIdCard(idCard) {
				if (!idCard) return '';
				return idCard.substring(0, 6) + '********' + idCard.substring(14);
			},
			
			// 显示取消确认弹窗
			showCancelConfirm() {
				this.showCancelModal = true;
			},
			
			// 隐藏取消确认弹窗
			hideCancelModal() {
				this.showCancelModal = false;
			},
			
			// 确认取消报名
			async confirmCancel() {
				uni.showLoading({
					title: '处理中...'
				});
				
				try {
					console.log('准备取消报名，参数:', this.bookingCode);
					const res = await api.activities.cancelRegistration({
						bookingCode: this.bookingCode
					});
					console.log('取消报名结果:', res);
					
					if (res.code === 200) {
						uni.showToast({
							title: '取消报名成功',
							icon: 'success'
						});
						
						// 重新加载详情，更新状态
						setTimeout(() => {
							this.loadOrderDetail();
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
	.order-detail-container {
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
				margin-bottom: 30px;
				padding: 0 50px;
				text-align: center;
				
				.title {
					font-size: 22px;
					font-weight: bold;
					margin-bottom: 12px;
					text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
					letter-spacing: 1px;
				}
				
				.booking-code {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					background-color: rgba(255, 255, 255, 0.15);
					padding: 4px 12px;
					border-radius: 15px;
					box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
					max-width: 85%;
					margin: 0 auto;
					z-index: 5;
					position: relative;
					
					.code-label {
						font-size: 13px;
						opacity: 0.8;
						margin-right: 4px;
						white-space: nowrap;
					}
					
					.code-value {
						font-size: 14px;
						font-weight: 500;
						letter-spacing: 1px;
						max-width: 160px;
						overflow: hidden;
						text-overflow: ellipsis;
						white-space: nowrap;
					}
				}
			}
		}
		
		/* 加载状态 */
		.loading-container, .error-container {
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
			
			.loading-text, .error-text {
				font-size: 15px;
				color: #666;
			}
			
			.action-btn {
				margin-top: 20px;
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
		
		/* 报名详情内容 */
		.order-content {
			margin-top: -40px;
			padding: 0 15px;
			position: relative;
			z-index: 2;
		}
		
		/* 状态卡片 */
		.status-card {
			background-color: #fff;
			border-radius: 12px;
			padding: 20px;
			display: flex;
			align-items: center;
			margin-bottom: 15px;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
			transform: translateY(0);
			transition: transform 0.3s ease, box-shadow 0.3s ease;
			
			&:active {
				transform: translateY(2px);
				box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
			}
			
			&.status-cancelled {
				background-color: #f8f8f8;
				
				.status-info {
					.status-text {
						color: #999;
					}
				}
			}
			
			.status-icon {
				width: 50px;
				height: 50px;
				border-radius: 25px;
				background-color: rgba(30, 136, 229, 0.1);
				display: flex;
				align-items: center;
				justify-content: center;
				margin-right: 15px;
			}
			
			.status-info {
				.status-text {
					font-size: 18px;
					font-weight: bold;
					color: #333;
					margin-bottom: 5px;
				}
				
				.status-desc {
					font-size: 14px;
					color: #666;
				}
			}
		}
		
		/* 信息卡片 */
		.info-card {
			background-color: #fff;
			border-radius: 12px;
			padding: 18px;
			margin-bottom: 15px;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
			transform: translateY(0);
			transition: transform 0.3s ease, box-shadow 0.3s ease;
			
			&:active {
				transform: translateY(2px);
				box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
			}
			
			.card-header {
				border-bottom: 1px solid #f0f0f0;
				padding-bottom: 12px;
				margin-bottom: 15px;
				
				.card-title {
					font-size: 16px;
					font-weight: bold;
					color: #333;
					position: relative;
					padding-left: 12px;
					
					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 2px;
						width: 3px;
						height: 16px;
						background-color: #1E88E5;
						border-radius: 3px;
					}
				}
			}
			
			.info-content {
				.info-item {
					display: flex;
					margin-bottom: 14px;
					
					&:last-child {
						margin-bottom: 0;
					}
					
					&.total-fee {
						border-top: 1px dashed #f0f0f0;
						padding-top: 14px;
						margin-top: 6px;
						
						.info-value {
							font-size: 18px;
							font-weight: bold;
						}
					}
					
					.info-label {
						width: 80px;
						color: #666;
						font-size: 14px;
					}
					
					.info-value {
						flex: 1;
						color: #333;
						font-size: 14px;
						
						&.price {
							color: #FFA000;
							font-weight: 500;
						}
						
						&.remark {
							word-break: break-all;
						}
					}
				}
			}
		}
		
		/* 操作按钮 */
		.action-buttons {
			padding: 15px 0;
			display: flex;
			justify-content: center;
			
			.cancel-btn {
				width: 60%;
				height: 45px;
				line-height: 45px;
				border-radius: 22.5px;
				font-size: 16px;
				color: #1E88E5;
				background-color: #fff;
				border: 1px solid #1E88E5;
				transition: all 0.3s ease;
				box-shadow: 0 2px 8px rgba(30, 136, 229, 0.1);
				
				&:active {
					transform: scale(0.96);
					background-color: rgba(30, 136, 229, 0.05);
				}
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